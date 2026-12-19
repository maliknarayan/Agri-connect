<?php

namespace App\Services;

use App\Enums\EquipmentBookingStatus;
use App\Models\EquipmentBooking;
use App\Models\EquipmentListing;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EquipmentBookingService
{
    public function __construct(private readonly ActivityLogService $activityLog)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function request(User $renter, array $data): EquipmentBooking
    {
        return DB::transaction(function () use ($renter, $data) {
            $listing = EquipmentListing::query()
                ->with($this->listingRelations())
                ->findOrFail((int) $data['equipment_listing_id']);

            if (! $listing->isPubliclyVisible()) {
                throw ValidationException::withMessages([
                    'equipment_listing_id' => ['This equipment is not currently available for booking.'],
                ]);
            }

            if ($listing->equipmentOwnerProfile?->user_id === $renter->id) {
                throw ValidationException::withMessages([
                    'equipment_listing_id' => ['You cannot request a rental for your own equipment.'],
                ]);
            }

            $this->ensureDatesFree($listing, $data['start_date'], $data['end_date']);

            $start = CarbonImmutable::createFromFormat('Y-m-d', $data['start_date'])->startOfDay();
            $end = CarbonImmutable::createFromFormat('Y-m-d', $data['end_date'])->startOfDay();
            $days = (int) $start->diffInDays($end) + 1;

            $booking = EquipmentBooking::query()->create([
                'equipment_listing_id' => $listing->id,
                'renter_id' => $renter->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'days' => $days,
                'note' => $data['note'] ?? null,
                'status' => EquipmentBookingStatus::Requested,
            ]);

            $this->activityLog->log(
                $renter,
                'rental.requested',
                "Rental request for \"{$listing->title}\" from {$start->format('d M Y')} to {$end->format('d M Y')}.",
                $booking,
                ['equipment_listing_id' => $listing->id]
            );

            return $this->loadBooking($booking->refresh());
        });
    }

    public function approve(User $owner, EquipmentBooking $booking, ?string $responseNote = null): EquipmentBooking
    {
        return DB::transaction(function () use ($owner, $booking, $responseNote) {
            if ($booking->status !== EquipmentBookingStatus::Requested) {
                throw ValidationException::withMessages([
                    'status' => [$this->inactiveMessage($booking->status)],
                ]);
            }

            $listing = $booking->listing;
            $this->ensureDatesFree(
                $listing,
                $booking->start_date->format('Y-m-d'),
                $booking->end_date->format('Y-m-d'),
                $booking->id
            );

            $booking->update([
                'status' => EquipmentBookingStatus::Approved,
                'response_note' => $responseNote,
                'responded_at' => now(),
            ]);

            $renterName = $booking->renter?->name ?? 'a farmer';
            $this->activityLog->log(
                $owner,
                'rental.approved',
                "Approved rental request for \"{$listing->title}\" from {$renterName}.",
                $booking,
                $responseNote ? ['response_note' => $responseNote] : []
            );

            return $this->loadBooking($booking->refresh());
        });
    }

    public function reject(User $owner, EquipmentBooking $booking, string $responseNote): EquipmentBooking
    {
        return DB::transaction(function () use ($owner, $booking, $responseNote) {
            if ($booking->status !== EquipmentBookingStatus::Requested) {
                throw ValidationException::withMessages([
                    'status' => [$this->inactiveMessage($booking->status)],
                ]);
            }

            $booking->update([
                'status' => EquipmentBookingStatus::Rejected,
                'response_note' => $responseNote,
                'responded_at' => now(),
            ]);

            $listing = $booking->listing;
            $renterName = $booking->renter?->name ?? 'a farmer';
            $this->activityLog->log(
                $owner,
                'rental.rejected',
                "Rejected rental request for \"{$listing->title}\" from {$renterName}.",
                $booking,
                ['response_note' => $responseNote]
            );

            return $this->loadBooking($booking->refresh());
        });
    }

    public function complete(User $owner, EquipmentBooking $booking): EquipmentBooking
    {
        return DB::transaction(function () use ($owner, $booking) {
            if ($booking->status !== EquipmentBookingStatus::Approved) {
                $message = match ($booking->status) {
                    EquipmentBookingStatus::Completed => 'This booking has already been completed.',
                    EquipmentBookingStatus::Requested => 'Only approved bookings can be marked as completed.',
                    EquipmentBookingStatus::Rejected => 'A rejected booking request cannot be completed.',
                    EquipmentBookingStatus::Cancelled => 'A cancelled booking request cannot be completed.',
                    default => 'Only approved bookings can be marked as completed.',
                };

                throw ValidationException::withMessages(['status' => [$message]]);
            }

            $booking->update([
                'status' => EquipmentBookingStatus::Completed,
                'completed_at' => now(),
            ]);

            $listing = $booking->listing;
            $renterName = $booking->renter?->name ?? 'a farmer';
            $this->activityLog->log(
                $owner,
                'rental.completed',
                "Marked rental of \"{$listing->title}\" for {$renterName} as completed.",
                $booking
            );

            return $this->loadBooking($booking->refresh());
        });
    }

    public function cancel(User $renter, EquipmentBooking $booking): EquipmentBooking
    {
        return DB::transaction(function () use ($renter, $booking) {
            if (! in_array($booking->status, [EquipmentBookingStatus::Requested, EquipmentBookingStatus::Approved], true)) {
                $message = match ($booking->status) {
                    EquipmentBookingStatus::Completed => 'Completed bookings cannot be cancelled.',
                    EquipmentBookingStatus::Rejected => 'Rejected booking requests cannot be cancelled.',
                    EquipmentBookingStatus::Cancelled => 'This booking request is already cancelled.',
                    default => 'Only pending or approved bookings can be cancelled.',
                };

                throw ValidationException::withMessages(['status' => [$message]]);
            }

            $booking->update([
                'status' => EquipmentBookingStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            $listing = $booking->listing;
            $this->activityLog->log(
                $renter,
                'rental.cancelled',
                "Cancelled rental request for \"{$listing->title}\".",
                $booking
            );

            return $this->loadBooking($booking->refresh());
        });
    }

    public function loadBooking(EquipmentBooking $booking): EquipmentBooking
    {
        return $booking->load($this->bookingRelations());
    }

    /**
     * @return array<int, string>
     */
    public function bookingRelations(): array
    {
        return [
            'renter',
            'listing.category',
            'listing.images',
            'listing.state',
            'listing.district',
            'listing.taluka',
            'listing.village',
            'listing.equipmentOwnerProfile.user',
            'listing.equipmentOwnerProfile.state',
            'listing.equipmentOwnerProfile.district',
            'listing.equipmentOwnerProfile.taluka',
            'listing.equipmentOwnerProfile.village',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function listingRelations(): array
    {
        return [
            'category',
            'images',
            'state',
            'district',
            'taluka',
            'village',
            'equipmentOwnerProfile.user',
            'equipmentOwnerProfile.state',
            'equipmentOwnerProfile.district',
            'equipmentOwnerProfile.taluka',
            'equipmentOwnerProfile.village',
        ];
    }

    private function ensureDatesFree(
        EquipmentListing $listing,
        string $startDate,
        string $endDate,
        ?int $exceptBookingId = null
    ): void {
        $conflict = EquipmentBooking::query()
            ->where('equipment_listing_id', $listing->id)
            ->blocking()
            ->overlapping($startDate, $endDate)
            ->when($exceptBookingId, fn ($query) => $query->where('id', '!=', $exceptBookingId))
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'start_date' => ['These dates overlap with another booking for this equipment. Please choose different dates.'],
            ]);
        }
    }

    private function inactiveMessage(EquipmentBookingStatus $status): string
    {
        return match ($status) {
            EquipmentBookingStatus::Approved => 'This booking request has already been approved.',
            EquipmentBookingStatus::Rejected => 'This booking request was already rejected.',
            EquipmentBookingStatus::Completed => 'This booking request has already been completed.',
            EquipmentBookingStatus::Cancelled => 'This booking request was cancelled by the farmer.',
            default => 'Only pending booking requests can be updated.',
        };
    }
}
