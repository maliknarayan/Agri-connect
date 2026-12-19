<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\EquipmentListing
 */
class EquipmentListingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $canSeeReview = $viewer && (
            $viewer->hasRole('super_admin')
            || $this->equipmentOwnerProfile?->user_id === $viewer->id
        );

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'brand' => $this->brand,
            'model' => $this->model,
            'price_per_day' => (float) $this->price_per_day,
            'is_available' => (bool) $this->is_available,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'is_publicly_visible' => $this->isPubliclyVisible(),
            'location' => [
                'state_id' => $this->state_id,
                'state' => $this->relationLoaded('state') ? $this->state?->name : null,
                'district_id' => $this->district_id,
                'district' => $this->relationLoaded('district') ? $this->district?->name : null,
                'taluka_id' => $this->taluka_id,
                'taluka' => $this->relationLoaded('taluka') ? $this->taluka?->name : null,
                'village_id' => $this->village_id,
                'village' => $this->relationLoaded('village') ? $this->village?->name : null,
            ],
            'rejection_reason' => $this->when($canSeeReview, fn () => $this->rejection_reason),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'rejected_at' => $this->when($canSeeReview, fn () => $this->rejected_at?->toIso8601String()),
            'category' => new EquipmentCategoryResource($this->whenLoaded('category')),
            'equipment_owner_profile' => new EquipmentOwnerProfileResource($this->whenLoaded('equipmentOwnerProfile')),
            'images' => EquipmentListingImageResource::collection($this->whenLoaded('images')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
