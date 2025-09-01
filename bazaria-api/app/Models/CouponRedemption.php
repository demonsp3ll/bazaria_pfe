<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CouponRedemption extends Model
{
    use HasFactory;

    protected $fillable = [
        'coupon_id','order_id','user_id',
        'code','discount_amount','currency','breakdown',
    ];

    protected $casts = [
        'discount_amount' => 'float',
        'breakdown'       => 'array',
    ];

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
