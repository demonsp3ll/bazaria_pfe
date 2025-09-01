<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorStatementItem extends Model
{
    protected $fillable = [
        'statement_id','vendor_id','type',
        'seller_order_id','order_id','order_item_id',
        'amount','currency','occurred_at','meta',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'occurred_at' => 'datetime',
        'meta'        => 'array',
    ];

    public function statement(): BelongsTo { return $this->belongsTo(VendorStatement::class, 'statement_id'); }
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function orderItem(): BelongsTo { return $this->belongsTo(OrderItem::class); }
    public function sellerOrder(): BelongsTo { return $this->belongsTo(SellerOrder::class, 'seller_order_id'); }
}
