<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code','type','value','currency',
        'applies_to',
        'usage_limit','usage_limit_per_user',
        'min_order_amount','max_discount_amount',
        'starts_at','ends_at','status',
        'constraints','metadata',
    ];

    protected $casts = [
        'value'               => 'float',
        'min_order_amount'    => 'float',
        'max_discount_amount' => 'float',
        'starts_at'           => 'datetime',
        'ends_at'             => 'datetime',
        'constraints'         => 'array',
        'metadata'            => 'array',
    ];


    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }

    public function scopeUsableNow($q)
    {
        $now = now();
        return $q->active()
            ->where(function ($qq) use ($now) {
                $qq->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($qq) use ($now) {
                $qq->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }


    public function products()
    {
        return $this->belongsToMany(Product::class, 'coupon_products', 'coupon_id', 'product_id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'coupon_categories', 'coupon_id', 'category_id');
    }

    public function vendors()
    {
        return $this->belongsToMany(Vendor::class, 'coupon_vendors', 'coupon_id', 'vendor_id');
    }

    public function redemptions()
    {
        return $this->hasMany(CouponRedemption::class);
    }


    public function setCodeAttribute($value)
    {
        $this->attributes['code'] = $value ? mb_strtoupper($value) : $value;
    }
}
