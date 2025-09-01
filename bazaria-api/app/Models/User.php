<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Vendor;
use App\Models\UserAddress;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
protected $fillable = [
    'first_name',
    'last_name',
    'email',
    'password',
    'phone',
    'avatar',
    'role',
    'status',
];


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
    public function vendor()
{
    return $this->hasOne(Vendor::class);
}
  public function sellerOrders()
    {
        return $this->hasMany(SellerOrder::class);
    }
      public function orders()
    {
        return $this->hasMany(Order::class);
    }

public function addresses(){ return $this->hasMany(UserAddress::class); }
public function followedVendors(){
    return $this->belongsToMany(Vendor::class, 'vendor_follows')->withTimestamps();
}



}
