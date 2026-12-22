<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'brand_id',
    'category_id',
    'name',
    'slug',
    'sku',
    'short_description',
    'description',
    'is_active',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeForCatalog(Builder $query): void
    {
        $query->active()
            ->whereHas('brand', fn (Builder $brandQuery) => $brandQuery->active())
            ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->active())
            ->whereHas('variants', fn (Builder $variantQuery) => $variantQuery->active());
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /**
     * Load approved rating average and count in the product query.
     *
     * Shop cards and related products use these aliases so the listing does
     * not fetch every review row (N+1) just to draw stars.
     */
    public function scopeWithApprovedReviewStats(Builder $query): void
    {
        $query
            ->withAvg(['reviews as approved_reviews_avg_rating' => fn (Builder $reviewQuery) => $reviewQuery->approved()], 'rating')
            ->withCount(['reviews as approved_reviews_count' => fn (Builder $reviewQuery) => $reviewQuery->approved()]);
    }

    public function approvedReviewsCount(): int
    {
        if (array_key_exists('approved_reviews_count', $this->attributes)) {
            return (int) $this->approved_reviews_count;
        }

        if ($this->relationLoaded('reviews')) {
            return $this->reviews->where('is_approved', true)->count();
        }

        return $this->reviews()->approved()->count();
    }

    public function approvedReviewsAverage(): float
    {
        if (array_key_exists('approved_reviews_avg_rating', $this->attributes)) {
            return round((float) ($this->approved_reviews_avg_rating ?? 0), 1);
        }

        if ($this->relationLoaded('reviews')) {
            $approved = $this->reviews->where('is_approved', true);

            return $approved->isEmpty() ? 0.0 : round((float) $approved->avg('rating'), 1);
        }

        return round((float) ($this->reviews()->approved()->avg('rating') ?? 0), 1);
    }
}
