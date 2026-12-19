<?php

namespace App\Http\Controllers;

use App\Http\Requests\Equipment\StoreEquipmentBookingRequest;
use App\Http\Resources\EquipmentBookingResource;
use App\Models\EquipmentBooking;
use App\Services\EquipmentBookingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FarmerRentalController extends Controller
{
    public function __construct(private readonly EquipmentBookingService $bookings)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $bookings = EquipmentBooking::query()
            ->where('renter_id', $request->user()->id)
            ->with($this->bookings->bookingRelations())
            ->latest()
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(
            EquipmentBookingResource::collection($bookings),
            'Your rental requests loaded.'
        );
    }

    public function store(StoreEquipmentBookingRequest $request): JsonResponse
    {
        $booking = $this->bookings->request($request->user(), $request->validated());

        return ApiResponse::success(
            new EquipmentBookingResource($booking),
            'Rental request sent to the equipment owner.',
            201
        );
    }

    public function cancel(Request $request, string $rental): JsonResponse
    {
        $booking = EquipmentBooking::query()
            ->where('renter_id', $request->user()->id)
            ->findOrFail((int) $rental);

        $booking = $this->bookings->loadBooking($booking);
        $updated = $this->bookings->cancel($request->user(), $booking);

        return ApiResponse::success(new EquipmentBookingResource($updated), 'Rental request cancelled.');
    }
}
