<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'mobile_number' => $this->mobile_number,
            'avatar_url' => $this->avatarUrl(),
            'is_active' => (bool) $this->is_active,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'deactivated_at' => $this->deactivated_at?->toIso8601String(),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->map(fn ($role) => [
                'name' => $role->name,
                'display_name' => $role->display_name,
            ])->values()->all()),
            'permissions' => $this->whenLoaded('roles', fn () => $this->permissionSlugs()),
            'farmer_profile' => $this->whenLoaded(
                'farmerProfile',
                fn () => $this->farmerProfile ? new FarmerProfileResource($this->farmerProfile) : null
            ),
            'buyer_profile' => $this->whenLoaded(
                'buyerProfile',
                fn () => $this->buyerProfile ? new BuyerProfileResource($this->buyerProfile) : null
            ),
            'equipment_owner_profile' => $this->whenLoaded(
                'equipmentOwnerProfile',
                fn () => $this->equipmentOwnerProfile ? new EquipmentOwnerProfileResource($this->equipmentOwnerProfile) : null
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
