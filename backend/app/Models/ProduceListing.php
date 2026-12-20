<?php

namespace App\Models;

use App\Enums\ListingStatus;
use App\Enums\ProduceUnit;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'farmer_profile_id',
    'farm_id',
    'product_category_id',
    'title',
    'description',
    'unit',
    'price_per_unit',
    'available_quantity',
    'status',
    'rejection_reason',
    'approved_at',
    'rejected_at',
    'reviewed_by',
])]
class ProduceListing extends Model
{
    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'unit' => ProduceUnit::class,
            'price_per_unit' => 'decimal:2',
            'available_quantity' => 'decimal:2',
            'status' => ListingStatus::class,
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<FarmerProfile, $this>
     */
    public function farmerProfile(): BelongsTo
    {
        return $this->belongsTo(FarmerProfile::class);
    }

    /**
     * @return BelongsTo<Farm, $this>
     */
    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasMany<ProduceListingImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProduceListingImage::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Listings that may appear in the public marketplace: approved, in stock,
     * owned by a verified farmer and filed under an active category.
     *
     * @param  Builder<ProduceListing>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('status', ListingStatus::Approved->value)
            ->where('available_quantity', '>', 0)
            ->whereHas('farmerProfile', fn (Builder $profile) => $profile
                ->where('verification_status', VerificationStatus::Approved->value))
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true));
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === ListingStatus::Approved
            && (float) $this->available_quantity > 0
            && $this->farmerProfile?->isApproved() === true
            && (bool) $this->category?->is_active;
    }
}
