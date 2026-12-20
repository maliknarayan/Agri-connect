<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\CartItem
 */
class CartItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $listing = $this->listing;
        $price = (float) ($listing?->price_per_unit ?? 0);
        $quantity = (float) $this->quantity;

        $isAvailable = $listing !== null && $listing->isPubliclyVisible()
            && $listing->farmerProfile?->user_id !== $this->user_id
            && $quantity <= (float) $listing->available_quantity;

        $message = null;
        if (! $isAvailable) {
            if ($listing && $listing->farmerProfile?->user_id === $this->user_id) {
                $message = 'You cannot order your own produce.';
            } elseif (! $listing || ! $listing->isPubliclyVisible()) {
                $message = 'This listing is no longer available in the marketplace.';
            } else {
                $message = 'Only '.(float) $listing->available_quantity.' '.($listing->unit?->value ?? '').' remains in stock. Please lower the quantity.';
            }
        }

        return [
            'id' => $this->id,
            'produce_listing_id' => $this->produce_listing_id,
            'quantity' => $quantity,
            'line_total' => round($price * $quantity, 2),
            'is_available' => $isAvailable,
            'availability_message' => $message,
            'listing' => new ProduceListingResource($this->whenLoaded('listing')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
