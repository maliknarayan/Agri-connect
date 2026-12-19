<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentBookingStatus;
use App\Http\Requests\Equipment\ApproveEquipmentBookingRequest;
use App\Http\Requests\Equipment\RejectEquipmentBookingRequest;
use App\Http\Resources\EquipmentBookingResource;
use App\Models\EquipmentBooking;
use App\Models\EquipmentOwnerProfile;
use App\Models\User;
use App\Services\EquipmentBookingService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EquipmentOwnerBookingController extends Controller
{
    public function __construct(private readonly EquipmentBookingService $bookings)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $profile = $this->profileFor($request->user());
        $status = (string) $request->query('status', '');

        $bookings = EquipmentBooking::query()
            ->whereHas('listing', fn (Builder $listing) => $listing
                ->where('equipment_owner_profile_id', $profile->id))
            ->with($this->bookings->bookingRelations())
            ->when(
                in_array($status, array_column(EquipmentBookingStatus::cases(), 'value'), true),
                fn (Builder $query) => $query->where('status', $status)
            )
            ->latest()
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(
            EquipmentBookingResource::collection($bookings),
            'Equipment booking requests loaded.'
        );
    }

    public function approve(ApproveEquipmentBookingRequest $request, string $booking): JsonResponse
    {
        $record = $this->findOwnedBooking($request->user(), $booking);
        $updated = $this->bookings->approve(
            $request->user(),
            $record,
            $request->validated('response_note')
        );

        return ApiResponse::success(new EquipmentBookingResource($updated), 'Booking request approved.');
    }

    public function reject(RejectEquipmentBookingRequest $request, string $booking): JsonResponse
    {
        $record = $this->findOwnedBooking($request->user(), $booking);
        $updated = $this->bookings->reject(
            $request->user(),
            $record,
            $request->validated('response_note')
        );

        return ApiResponse::success(new EquipmentBookingResource($updated), 'Booking request rejected.');
    }

    public function complete(Request $request, string $booking): JsonResponse
    {
        $record = $this->findOwnedBooking($request->user(), $booking);
        $updated = $this->bookings->complete($request->user(), $record);

        return ApiResponse::success(new EquipmentBookingResource($updated), 'Booking marked as completed.');
    }

    private function profileFor(User $user): EquipmentOwnerProfile
    {
        $profile = $user->equipmentOwnerProfile;

        if (! $profile) {
            abort(404, 'Equipment owner profile not found.');
        }

        return $profile;
    }

    private function findOwnedBooking(User $user, string $bookingId): EquipmentBooking
    {
        return EquipmentBooking::query()
            ->whereHas('listing', fn (Builder $listing) => $listing
                ->where('equipment_owner_profile_id', $this->profileFor($user)->id))
            ->with($this->bookings->bookingRelations())
            ->findOrFail((int) $bookingId);
    }
}
