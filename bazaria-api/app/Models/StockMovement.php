<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'variant_id','product_id','vendor_id',
        'delta','balance_after',
        'order_id','seller_order_id','order_item_id',
        'action','reason','caused_by',
    ];

    protected $casts = [
        'delta'          => 'integer',
        'balance_after'  => 'integer',
    ];
}
