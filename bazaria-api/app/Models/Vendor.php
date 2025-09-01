<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Models\ShopView;
use App\Models\VendorSlugRedirect;
class Vendor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'shop_name',
        'shop_slug',
        'shop_description',
        'shop_logo',
        'shop_banner',
        'business_email',
        'business_phone',
        'business_address',
        'tax_id',

        'theme',
        'social_links',
        'shipping_policy',
        'return_policy',
        'seo_title',
        'seo_description',
        'is_vacation',
        'vacation_message',
    ];

    protected $casts = [
        'theme'            => 'array',
        'social_links'     => 'array',
        'is_vacation'      => 'boolean',
        'commission_rate'  => 'decimal:2',
        'approved_at'      => 'datetime',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
    ];

    protected $appends = [
        'logo_url',
        'banner_url',
        'public_url',
        'is_approved',
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function followers()
    {
        return $this->belongsToMany(User::class, 'vendor_follows')
            ->withTimestamps();
    }


    public function getLogoUrlAttribute(): ?string
    {
        return $this->shop_logo ? Storage::disk('public')->url($this->shop_logo) : null;
    }

    public function getBannerUrlAttribute(): ?string
    {
        return $this->shop_banner ? Storage::disk('public')->url($this->shop_banner) : null;
    }

    public function getPublicUrlAttribute(): string
    {
        return '/shop/' . $this->shop_slug;
    }

    public function getIsApprovedAttribute(): bool
    {
        return $this->status === 'approved';
    }


    public function scopeApproved($q)
    {
        return $q->where('status', 'approved');
    }

    public function scopeSearch($q, ?string $term)
    {
        if (!$term) return $q;
        $term = trim($term);
        return $q->where(function ($qq) use ($term) {
            $qq->where('shop_name', 'like', "%{$term}%")
               ->orWhere('shop_slug', 'like', "%{$term}%")
               ->orWhere('shop_description', 'like', "%{$term}%");
        });
    }

public function slugRedirects(){ return $this->hasMany(VendorSlugRedirect::class); }
public function shopViews(){ return $this->hasMany(ShopView::class); }

}
