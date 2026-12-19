<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['produce_listing_id', 'path', 'original_name', 'sort_order'])]
class ProduceListingImage extends Model
{
    /**
     * @return BelongsTo<ProduceListing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(ProduceListing::class, 'produce_listing_id');
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
