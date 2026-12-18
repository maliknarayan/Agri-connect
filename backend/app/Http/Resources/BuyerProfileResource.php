<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\BuyerProfile
 */
class BuyerProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'address' => $this->address,
            'buyer_type' => $this->buyer_type?->value,
            'buyer_type_label' => $this->buyer_type?->label(),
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
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
