<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'payment_method' => $this->payment_method?->value,
            'payment_method_label' => $this->payment_method?->label(),
            'payment_status' => $this->payment_status?->value,
            'payment_status_label' => $this->payment_status?->label(),
            'subtotal' => (float) $this->subtotal,
            'total_amount' => (float) $this->total_amount,
            'recipient_name' => $this->recipient_name,
            'contact_number' => $this->contact_number,
            'delivery_address' => $this->delivery_address,
            'delivery_location' => [
                'state_id' => $this->state_id,
                'state' => $this->relationLoaded('state') ? $this->state?->name : null,
                'district_id' => $this->district_id,
                'district' => $this->relationLoaded('district') ? $this->district?->name : null,
                'taluka_id' => $this->taluka_id,
                'taluka' => $this->relationLoaded('taluka') ? $this->taluka?->name : null,
                'village_id' => $this->village_id,
                'village' => $this->relationLoaded('village') ? $this->village?->name : null,
            ],
            'notes' => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'rejected_at' => $this->rejected_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'buyer' => new UserSummaryResource($this->whenLoaded('buyer')),
            'farmer_profile' => new FarmerProfileResource($this->whenLoaded('farmerProfile')),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'items_count' => $this->whenLoaded('items', fn () => $this->items->count()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
