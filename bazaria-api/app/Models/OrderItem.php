<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
class OrderItem extends Model
{
    protected $table = 'order_items';

    public const STATUS_PENDING    = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPED    = 'shipped';
    public const STATUS_DELIVERED  = 'delivered';
    public const STATUS_CANCELED   = 'canceled';

    public const RETURN_NONE       = 'none';
    public const RETURN_REQUESTED  = 'requested';
    public const RETURN_APPROVED   = 'approved';
    public const RETURN_RECEIVED   = 'received';
    public const RETURN_REFUNDED   = 'refunded';

    public const DISPUTE_NONE          = 'none';
    public const DISPUTE_OPEN          = 'open';
    public const DISPUTE_RESOLVED_BUYER  = 'resolved_buyer';
    public const DISPUTE_RESOLVED_SELLER = 'resolved_seller';
    public const DISPUTE_REFUNDED        = 'refunded';

    protected $fillable = [
        'order_id',
        'seller_order_id',
        'conversation_id',

        'product_id',
        'variant_id',
        'vendor_id',

        'product_name',
        'product_sku',
        'variant_sku',
        'product_attributes',

        'quantity',
        'unit_price',
        'total_price',

        'status',

        'return_status',
        'return_requested_at',
        'return_approved_at',
        'return_received_at',
        'return_refunded_at',
        'return_reason',

        'dispute_status',
        'dispute_reason',

        'canceled_reason',
        'canceled_at',
    ];

    protected $casts = [
        'product_attributes'   => 'array',
        'unit_price'           => 'decimal:2',
        'total_price'          => 'decimal:2',
        'return_requested_at'  => 'datetime',
        'return_approved_at'   => 'datetime',
        'return_received_at'   => 'datetime',
        'return_refunded_at'   => 'datetime',
        'canceled_at'          => 'datetime',
        'created_at'           => 'datetime',
        'updated_at'           => 'datetime',
    ];


    public function order(): BelongsTo        { return $this->belongsTo(Order::class); }
    public function sellerOrder(): BelongsTo  { return $this->belongsTo(SellerOrder::class, 'seller_order_id'); }
    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class, 'conversation_id'); }
    public function product(): BelongsTo      { return $this->belongsTo(Product::class, 'product_id'); }
    public function variant(): BelongsTo      { return $this->belongsTo(ProductVariant::class, 'variant_id'); }
    public function vendor(): BelongsTo       { return $this->belongsTo(User::class, 'vendor_id'); }
    public function scopeActive($q){ return $q->whereNotIn('status',['canceled','refunded']); }
      public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'order_item_id');
    }

}
