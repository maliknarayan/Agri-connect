<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\EquipmentBooking
 */
class EquipmentBookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'equipment_listing_id' => $this->equipment_listing_id,
            'start_date' => $this->start_date?->format('Y-m-d'),
            'end_date' => $this->end_date?->format('Y-m-d'),
            'days' => (int) $this->days,
            'note' => $this->note,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'response_note' => $this->response_note,
            'responded_at' => $this->responded_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'listing' => new EquipmentListingResource($this->whenLoaded('listing')),
            'renter' => $this->whenLoaded('renter', fn () => new UserSummaryResource($this->renter)),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
