<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;


class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id','image_path','alt_text','sort_order','is_primary','media_type',
    ];

    protected $appends = ['image_url'];

    public function product() { return $this->belongsTo(Product::class); }

    public function getImageUrlAttribute()
    {
        return asset('storage/'.$this->image_path);
    }
}
