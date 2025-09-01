<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Product;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id','name','sku','price','stock_quantity','attributes','attributes_hash','image','is_active','sort_order',
    ];

    protected $casts = [
        'attributes' => 'array',
        'price'      => 'decimal:2',
        'is_active'  => 'boolean',
    ];

    public function product() { return $this->belongsTo(Product::class); }

    public function scopeActive($q) { return $q->where('is_active', true); }
}
