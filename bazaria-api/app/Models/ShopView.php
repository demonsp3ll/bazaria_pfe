<?php


namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ShopView extends Model
{
    public $timestamps = false;
    protected $table = 'shop_views';
    protected $fillable = ['vendor_id','user_id','ip_hash','ua_hash','created_at'];
    protected $casts = ['created_at'=>'datetime'];
    public function vendor(){ return $this->belongsTo(Vendor::class); }
    public function user(){ return $this->belongsTo(User::class); }
}
