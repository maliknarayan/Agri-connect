<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['equipment_listing_id', 'path', 'original_name', 'sort_order'])]
class EquipmentListingImage extends Model
{
    /**
     * @return BelongsTo<EquipmentListing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(EquipmentListing::class, 'equipment_listing_id');
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
