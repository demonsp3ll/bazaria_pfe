<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Review extends Model
{
    use HasFactory;

    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'product_id',
        'user_id',
        'order_item_id',
        'rating',
        'title',
        'comment',
        'images',
        'is_verified_purchase',
        'status',
        'helpful_count',
    ];

    protected $casts = [
        'rating'               => 'integer',
        'images'               => 'array',
        'is_verified_purchase' => 'boolean',
        'helpful_count'        => 'integer',
    ];

    protected $touches = ['product'];


    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }


    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeOwnedBy($query, $userId)
    {
        return $query->where('user_id', $userId);
    }


    public function helpfulVoters()
{
    return $this->belongsToMany(User::class, 'review_helpful_votes')
                ->withTimestamps();
}

public function helpfulReviews()
{
    return $this->belongsToMany(Review::class, 'review_helpful_votes')
                ->withTimestamps();
}



    public function getImagesUrlsAttribute(): array
    {
        $imgs = $this->images ?? [];
        if (!is_array($imgs)) return [];

        return array_values(array_filter(array_map(function ($path) {
            if (!is_string($path) || $path === '') return null;
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }
            return Storage::disk('public')->url($path);
        }, $imgs)));
    }


    public function approve(): bool
    {
        return $this->update(['status' => self::STATUS_APPROVED]);
    }

    public function reject(): bool
    {
        return $this->update(['status' => self::STATUS_REJECTED]);
    }

    public function markPending(): bool
    {
        return $this->update(['status' => self::STATUS_PENDING]);
    }

    public function incrementHelpful(int $by = 1): bool
    {
        $this->helpful_count = max(0, (int) $this->helpful_count + $by);
        return $this->save();
    }


    public function canEdit(?User $user): bool
    {
        if (!$user) return false;
        if ((int)$this->user_id !== (int)$user->id) return false;
        return $this->created_at?->gt(now()->subDay()) ?? false;
    }
}
