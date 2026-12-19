<?php

namespace App\Models;

use App\Enums\EquipmentBookingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'equipment_listing_id',
    'renter_id',
    'start_date',
    'end_date',
    'days',
    'note',
    'status',
    'response_note',
    'responded_at',
    'completed_at',
    'cancelled_at',
])]
class EquipmentBooking extends Model
{
    protected $attributes = [
        'status' => 'requested',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'days' => 'integer',
            'status' => EquipmentBookingStatus::class,
            'responded_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<EquipmentListing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(EquipmentListing::class, 'equipment_listing_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function renter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'renter_id');
    }

    /**
     * Bookings whose dates are still held: awaiting an owner decision or
     * approved and not yet completed/cancelled.
     *
     * @param  Builder<EquipmentBooking>  $query
     */
    public function scopeBlocking(Builder $query): void
    {
        $query->whereIn('status', EquipmentBookingStatus::blockingValues());
    }

    /**
     * @param  Builder<EquipmentBooking>  $query
     */
    public function scopeOverlapping(Builder $query, string $startDate, string $endDate): void
    {
        $query->where('start_date', '<=', $endDate)
            ->where('end_date', '>=', $startDate);
    }
}
