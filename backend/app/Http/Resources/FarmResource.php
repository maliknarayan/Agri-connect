<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Farm
 */
class FarmResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $location = [
            'state_id' => $this->state_id,
            'state' => $this->relationLoaded('state') ? $this->state?->name : null,
            'district_id' => $this->district_id,
            'district' => $this->relationLoaded('district') ? $this->district?->name : null,
            'taluka_id' => $this->taluka_id,
            'taluka' => $this->relationLoaded('taluka') ? $this->taluka?->name : null,
            'village_id' => $this->village_id,
            'village' => $this->relationLoaded('village') ? $this->village?->name : null,
        ];

        return [
            'id' => $this->id,
            'farm_name' => $this->farm_name,
            'total_land_area' => (float) $this->total_land_area,
            'land_unit' => $this->land_unit?->value,
            'land_unit_label' => $this->land_unit?->label(),
            'irrigation_type' => $this->irrigation_type?->value,
            'irrigation_type_label' => $this->irrigation_type?->label(),
            'address' => $this->address,
            'is_primary' => (bool) $this->is_primary,
            'location' => $location,
            'images' => FarmImageResource::collection($this->whenLoaded('images')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
