<?php

namespace App\Http\Controllers;

use App\Enums\ListingStatus;
use App\Http\Requests\Equipment\StoreEquipmentListingRequest;
use App\Http\Requests\Equipment\UpdateEquipmentListingRequest;
use App\Http\Resources\EquipmentListingResource;
use App\Models\EquipmentListing;
use App\Models\EquipmentOwnerProfile;
use App\Models\User;
use App\Services\EquipmentListingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EquipmentOwnerListingController extends Controller
{
    public function __construct(private readonly EquipmentListingService $listings)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $profile = $this->profileFor($request->user());

        $listings = $profile->listings()
            ->with($this->listings->relations())
            ->latest()
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(
            EquipmentListingResource::collection($listings),
            'Your equipment listings loaded.'
        );
    }

    public function store(StoreEquipmentListingRequest $request): JsonResponse
    {
        $listing = $this->listings->create($this->profileFor($request->user()), $request->validated());

        return ApiResponse::success(
            new EquipmentListingResource($listing),
            'Equipment listing submitted for review.',
            201
        );
    }

    public function update(UpdateEquipmentListingRequest $request, string $equipment): JsonResponse
    {
        $listing = $this->findOwnedListing($request->user(), $equipment);
        $wasRejected = $listing->status === ListingStatus::Rejected;
        $updated = $this->listings->update($listing, $request->validated());

        return ApiResponse::success(
            new EquipmentListingResource($updated),
            $wasRejected
                ? 'Equipment listing updated and resubmitted for review.'
                : 'Equipment listing updated successfully.'
        );
    }

    public function destroy(Request $request, string $equipment): JsonResponse
    {
        $listing = $this->findOwnedListing($request->user(), $equipment);
        $this->listings->delete($listing);

        return ApiResponse::success(null, 'Equipment listing removed successfully.');
    }

    private function profileFor(User $user): EquipmentOwnerProfile
    {
        $profile = $user->equipmentOwnerProfile;

        if (! $profile) {
            abort(404, 'Equipment owner profile not found.');
        }

        return $profile;
    }

    private function findOwnedListing(User $user, string $equipmentId): EquipmentListing
    {
        return $this->profileFor($user)
            ->listings()
            ->with($this->listings->relations())
            ->findOrFail((int) $equipmentId);
    }
}
