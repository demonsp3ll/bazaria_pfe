<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class UserAddress extends Model
{
    protected $table = 'user_addresses';
    protected $fillable = [
        'user_id','label','full_name','phone','line1','line2','city',
        'region','postal_code','country_code','is_default'
    ];
    protected $casts = ['is_default'=>'boolean'];
    public function user(){ return $this->belongsTo(User::class); }
}
