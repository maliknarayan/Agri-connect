<?php

namespace App\Models;

use App\Enums\ProduceUnit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'order_id',
    'produce_listing_id',
    'title',
    'unit',
    'unit_price',
    'quantity',
    'line_total',
    'image_path',
])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return [
            'unit' => ProduceUnit::class,
            'unit_price' => 'decimal:2',
            'quantity' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<ProduceListing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(ProduceListing::class, 'produce_listing_id');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }
}
