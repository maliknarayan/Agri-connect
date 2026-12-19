<?php

namespace App\Models;

use App\Enums\IrrigationType;
use App\Enums\LandUnit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'farmer_profile_id',
    'farm_name',
    'total_land_area',
    'land_unit',
    'irrigation_type',
    'state_id',
    'district_id',
    'taluka_id',
    'village_id',
    'address',
    'is_primary',
])]
class Farm extends Model
{
    protected function casts(): array
    {
        return [
            'total_land_area' => 'decimal:2',
            'land_unit' => LandUnit::class,
            'irrigation_type' => IrrigationType::class,
            'is_primary' => 'boolean',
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
     * @return HasMany<FarmImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(FarmImage::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ProduceListing, $this>
     */
    public function produceListings(): HasMany
    {
        return $this->hasMany(ProduceListing::class);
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
}
