<?php

namespace App\Models;

use App\Enums\ListingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'equipment_owner_profile_id',
    'equipment_category_id',
    'title',
    'description',
    'brand',
    'model',
    'price_per_day',
    'state_id',
    'district_id',
    'taluka_id',
    'village_id',
    'is_available',
    'status',
    'rejection_reason',
    'approved_at',
    'rejected_at',
    'reviewed_by',
])]
class EquipmentListing extends Model
{
    protected $attributes = [
        'status' => 'pending',
        'is_available' => true,
    ];

    protected function casts(): array
    {
        return [
            'price_per_day' => 'decimal:2',
            'is_available' => 'boolean',
            'status' => ListingStatus::class,
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<EquipmentOwnerProfile, $this>
     */
    public function equipmentOwnerProfile(): BelongsTo
    {
        return $this->belongsTo(EquipmentOwnerProfile::class);
    }

    /**
     * @return BelongsTo<EquipmentCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'equipment_category_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<State, $this>
     */
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    /**
     * @return BelongsTo<District, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * @return BelongsTo<Taluka, $this>
     */
    public function taluka(): BelongsTo
    {
        return $this->belongsTo(Taluka::class);
    }

    /**
     * @return BelongsTo<Village, $this>
     */
    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    /**
     * @return HasMany<EquipmentListingImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(EquipmentListingImage::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<EquipmentBooking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(EquipmentBooking::class);
    }

    /**
     * Listings that may appear in the public equipment rental catalog:
     * approved, marked available, owned by an active owner and filed under an
     * active category.
     *
     * @param  Builder<EquipmentListing>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('status', ListingStatus::Approved->value)
            ->where('is_available', true)
            ->whereHas('equipmentOwnerProfile.user', fn (Builder $user) => $user->where('is_active', true))
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true));
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === ListingStatus::Approved
            && (bool) $this->is_available
            && $this->equipmentOwnerProfile?->user?->is_active === true
            && (bool) $this->category?->is_active;
    }
}
