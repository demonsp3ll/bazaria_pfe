<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RefundRequest extends Model
{
    protected $table = 'refund_requests';

    protected $fillable = [
        'order_id',
        'order_item_id',
        'vendor_id',
        'buyer_id',
        'amount',
        'currency',
        'status',
        'reason',
        'processed_by',
        'processed_at',
        'decision_note',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'processed_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }


    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }



}
