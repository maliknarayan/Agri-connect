<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ProduceListing
 */
class ProduceListingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $canSeeReview = $viewer && (
            $viewer->hasRole('super_admin')
            || $this->farmerProfile?->user_id === $viewer->id
        );

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'unit' => $this->unit?->value,
            'unit_label' => $this->unit?->label(),
            'price_per_unit' => (float) $this->price_per_unit,
            'available_quantity' => (float) $this->available_quantity,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'is_publicly_visible' => $this->isPubliclyVisible(),
            'rejection_reason' => $this->when($canSeeReview, fn () => $this->rejection_reason),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'rejected_at' => $this->when($canSeeReview, fn () => $this->rejected_at?->toIso8601String()),
            'category' => new ProductCategoryResource($this->whenLoaded('category')),
            'farm' => new FarmResource($this->whenLoaded('farm')),
            'farmer_profile' => new FarmerProfileResource($this->whenLoaded('farmerProfile')),
            'images' => ProduceListingImageResource::collection($this->whenLoaded('images')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
