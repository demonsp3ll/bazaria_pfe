<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $fillable = [
        'cart_id','product_id','variant_id','vendor_id',
        'product_name','product_sku','variant_sku','product_attributes',
        'quantity','unit_price','total_price',
    ];

    protected $casts = [
        'product_attributes' => 'array',
        'unit_price'         => 'decimal:2',
        'total_price'        => 'decimal:2',
    ];

    public function cart()    { return $this->belongsTo(Cart::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function variant() { return $this->belongsTo(ProductVariant::class, 'variant_id'); }
    public function vendor()  { return $this->belongsTo(Vendor::class); }
}
