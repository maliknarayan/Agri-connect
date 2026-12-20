<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'produce_listing_id' => $this->produce_listing_id,
            'title' => $this->title,
            'unit' => $this->unit?->value,
            'unit_label' => $this->unit?->label(),
            'unit_price' => (float) $this->unit_price,
            'quantity' => (float) $this->quantity,
            'line_total' => (float) $this->line_total,
            'image_url' => $this->imageUrl(),
        ];
    }
}
