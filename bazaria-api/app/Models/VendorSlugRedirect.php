<?php


namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class VendorSlugRedirect extends Model
{
    protected $table = 'vendor_slug_redirects';
    protected $fillable = ['vendor_id','old_slug'];
    public function vendor(){ return $this->belongsTo(Vendor::class); }
}
