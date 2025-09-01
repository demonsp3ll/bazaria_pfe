<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class VendorFollow extends Model
{
    protected $table = 'vendor_follows';
    protected $guarded = [];
    public function vendor(){ return $this->belongsTo(Vendor::class); }
    public function user(){ return $this->belongsTo(User::class); }
}
