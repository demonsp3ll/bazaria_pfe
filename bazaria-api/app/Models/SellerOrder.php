<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SellerOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id','vendor_id','seller_order_number',
        'status','shipping_tracking_number','shipped_at','delivered_at',
        'canceled_at','canceled_reason',
    ];

    protected $casts = [
        'subtotal'        => 'decimal:2',
        'tax_amount'      => 'decimal:2',
        'shipping_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount'    => 'decimal:2',
        'shipped_at'      => 'datetime',
        'delivered_at'    => 'datetime',
        'canceled_at'     => 'datetime',
    ];


    public function order()  { return $this->belongsTo(Order::class); }
    public function vendor() { return $this->belongsTo(Vendor::class); }
    public function items()  { return $this->hasMany(OrderItem::class); }


    public function scopePending($q)    { return $q->where('status', 'pending'); }
    public function scopeProcessing($q) { return $q->where('status', 'processing'); }
    public function scopeShipped($q)    { return $q->where('status', 'shipped'); }
    public function scopeDelivered($q)  { return $q->where('status', 'delivered'); }


    protected static function booted(): void
    {
        static::creating(function (self $so) {
            if (empty($so->seller_order_number)) {
                $so->seller_order_number = self::generateSellerOrderNumber($so->vendor_id);
            }
            $so->status = $so->status ?: 'pending';
        });
    }

    public static function generateSellerOrderNumber(?int $vendorId = null): string
    {
        $prefix = 'SO-' . now()->format('Ymd') . ($vendorId ? ('-V' . $vendorId . '-') : '-');
        do { $candidate = $prefix . strtoupper(str()->random(6)); }
        while (self::where('seller_order_number', $candidate)->exists());
        return $candidate;
    }

    public function syncStatusFromItems(): void
    {
        $items = $this->items()->pluck('status');

        if ($items->isEmpty()) {
            $this->status = 'pending';
        } elseif ($items->every(fn($s) => $s === OrderItem::STATUS_CANCELED)) {
            $this->status = 'canceled';
        } elseif ($items->every(fn($s) => in_array($s, [OrderItem::STATUS_DELIVERED, OrderItem::STATUS_CANCELED], true))) {
            $this->status = 'delivered';
        } elseif ($items->contains(OrderItem::STATUS_SHIPPED) || $items->contains(OrderItem::STATUS_DELIVERED)) {
            $this->status = 'shipped';
        } elseif ($items->contains(OrderItem::STATUS_PROCESSING)) {
            $this->status = 'processing';
        } else {
            $this->status = 'pending';
        }

        $this->save();
    }

    public function recalcTotals(): void
    {
        $subtotal = (float) $this->items()->sum('total_price');
        $this->subtotal = $subtotal;
        $this->total_amount = $subtotal;
        $this->save();
    }
}
