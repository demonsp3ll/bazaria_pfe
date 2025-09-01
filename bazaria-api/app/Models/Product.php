<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Vendor;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'vendor_id',
        'category_id',
        'name',
        'slug',
        'short_description',
        'description',
        'specifications',
        'weight',
        'dimensions',
        'status',
        'published_at',
        'is_featured',
        'views_count',
        'avg_rating',
        'reviews_count',
        'spec_template_id',
        'spec_template_version',
    ];

    protected $casts = [
        'specifications' => 'array',
        'dimensions'     => 'array',
        'is_featured'    => 'boolean',
        'weight'         => 'decimal:3',
        'avg_rating'     => 'decimal:2',
        'views_count'    => 'integer',
        'reviews_count'  => 'integer',
        'published_at'   => 'datetime',
    ];


    public function vendor()   { return $this->belongsTo(Vendor::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function variants() { return $this->hasMany(ProductVariant::class); }
    public function items()    { return $this->hasMany(OrderItem::class); }
    public function tags()     { return $this->belongsToMany(Tag::class, 'product_tag', 'product_id', 'tag_id'); }

    public function views()    { return $this->hasMany(ProductView::class); }

    protected $appends = ['total_stock'];

    public function getTotalStockAttribute()
    {

        if (array_key_exists('total_stock', $this->attributes)) {
            return (int) $this->attributes['total_stock'];
        }


        return (int) ProductVariant::withoutGlobalScopes()
            ->where('product_id', $this->id)
            ->whereNull('deleted_at')
            ->sum('stock_quantity');
    }

    /**
     * Compute status from variants (optionally gate by published_at).
     */
    public function recomputeStatus(): self
    {
        if (is_null($this->published_at)) {
            $this->status = 'inactive';
        } else {
            $this->status = ($this->total_stock > 0) ? 'active' : 'out_of_stock';
        }
        $this->save();
        return $this;
    }




    public function images()
{
    return $this->hasMany(ProductImage::class)
        ->orderByDesc('is_primary')
        ->orderBy('sort_order')
        ->orderBy('id');
}


public function primaryImage()
{
    return $this->hasOne(ProductImage::class)
        ->where('media_type', 'image')
        ->ofMany('is_primary', 'max');
}

public function reviews()
{
    return $this->hasMany(\App\Models\Review::class)->where('status', 'approved');
}


}
