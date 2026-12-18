<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\FarmerProfile
 */
class FarmerProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $canSeeReview = $viewer && (
            $viewer->id === $this->user_id || $viewer->hasRole('super_admin')
        );

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'address' => $this->address,
            'farming_type' => $this->farming_type?->value,
            'farming_type_label' => $this->farming_type?->label(),
            'primary_crops' => $this->primary_crops ?? [],
            'verification_status' => $this->verification_status?->value,
            'verification_status_label' => ucfirst($this->verification_status?->value ?? ''),
            'rejection_reason' => $this->when($canSeeReview, fn () => $this->rejection_reason),
            'verified_at' => $this->verified_at?->toIso8601String(),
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
            'user' => $this->whenLoaded('user', fn () => new UserSummaryResource($this->user)),
            'farms' => FarmResource::collection($this->whenLoaded('farms')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
