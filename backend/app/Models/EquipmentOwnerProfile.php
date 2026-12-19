<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable([
    'user_id',
    'business_name',
    'description',
    'contact_number',
    'state_id',
    'district_id',
    'taluka_id',
    'village_id',
])]
class EquipmentOwnerProfile extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
     * @return HasMany<EquipmentListing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(EquipmentListing::class);
    }

    /**
     * @return HasManyThrough<EquipmentBooking, EquipmentListing, $this>
     */
    public function bookings(): HasManyThrough
    {
        return $this->hasManyThrough(
            EquipmentBooking::class,
            EquipmentListing::class,
            'equipment_owner_profile_id',
            'equipment_listing_id'
        );
    }
}
