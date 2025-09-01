<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id','order_number',
        'subtotal','tax_amount','shipping_amount','discount_amount','total_amount','currency',
        'billing_address','shipping_address','notes',
        'status','payment_status','paid_at',
        'canceled_at','canceled_reason','return_window_days','dispute_status',
    ];

    protected $casts = [
        'billing_address'    => 'array',
        'shipping_address'   => 'array',
        'subtotal'           => 'decimal:2',
        'tax_amount'         => 'decimal:2',
        'shipping_amount'    => 'decimal:2',
        'discount_amount'    => 'decimal:2',
        'total_amount'       => 'decimal:2',
        'paid_at'            => 'datetime',
        'canceled_at'        => 'datetime',
        'return_window_days' => 'integer',
    ];


    public function user()         { return $this->belongsTo(User::class); }
    public function items()        { return $this->hasMany(OrderItem::class); }
    public function sellerOrders() { return $this->hasMany(SellerOrder::class); }
    public function payment()      { return $this->hasOne(Payment::class); }


    public function scopePaid($q) { return $q->where('payment_status', 'paid'); }


    protected static function booted(): void
    {
        static::creating(function (self $order) {
            if (empty($order->order_number)) $order->order_number = self::generateOrderNumber();
            $order->currency = $order->currency ?: 'MAD';
            $order->status   = $order->status ?: 'pending';
        });
    }

    public static function generateOrderNumber(): string
    {
        $prefix = 'ORD-' . now()->format('Ymd') . '-';
        do { $candidate = $prefix . strtoupper(str()->random(6)); }
        while (self::where('order_number', $candidate)->exists());
        return $candidate;
    }

    public function recalcTotals(): void
    {
        $subtotal = (float) $this->items()->sum('total_price');
        $this->subtotal = $subtotal;
        $this->total_amount = round(
            $subtotal + (float) $this->tax_amount + (float) $this->shipping_amount - (float) $this->discount_amount,
            2
        );
        $this->save();
    }

    public function syncStatusFromSellerOrders(): void
    {
        $this->loadMissing('sellerOrders:id,order_id,status');
        $counts = $this->sellerOrders->groupBy('status')->map->count();

        if ($counts->sum() === ($counts['canceled'] ?? 0)) {
            $this->status = 'canceled';
        } elseif ($counts->sum() === ($counts['delivered'] ?? 0)) {
            $this->status = 'delivered';
        } elseif (($counts['shipped'] ?? 0) > 0) {
            $this->status = 'shipped';
        } elseif (($counts['processing'] ?? 0) > 0) {
            $this->status = 'processing';
        } elseif (($counts['confirmed'] ?? 0) > 0) {
            $this->status = 'confirmed';
        } else {
            $this->status = 'pending';
        }
        $this->save();
    }

    public function activeItems(){ return $this->items()->active(); }

}
