<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $table = 'conversations';

    protected $fillable = [
        'buyer_id',
        'vendor_id',
        'product_id',
        'order_id',
        'order_item_id',
        'subject',
        'type',
        'status',
        'assigned_admin_id',
        'escalated',
        'escalated_at',
        'last_message_at',
    ];

    protected $casts = [
        'escalated'       => 'boolean',
        'escalated_at'    => 'datetime',
        'last_message_at' => 'datetime',
        'created_at'      => 'datetime',
        'updated_at'      => 'datetime',
    ];


    public function buyer(): BelongsTo   { return $this->belongsTo(User::class, 'buyer_id'); }
    public function vendor(): BelongsTo  { return $this->belongsTo(User::class, 'vendor_id'); }
    public function order(): BelongsTo   { return $this->belongsTo(Order::class, 'order_id'); }
    public function orderItem(): BelongsTo { return $this->belongsTo(OrderItem::class, 'order_item_id'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class, 'product_id'); }

    public function messages(): HasMany  { return $this->hasMany(Message::class, 'conversation_id'); }
}
