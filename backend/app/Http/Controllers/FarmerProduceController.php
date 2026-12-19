<?php

namespace App\Http\Controllers;

use App\Enums\ListingStatus;
use App\Http\Requests\Produce\StoreProduceListingRequest;
use App\Http\Requests\Produce\UpdateProduceListingRequest;
use App\Http\Resources\ProduceListingResource;
use App\Models\FarmerProfile;
use App\Models\ProduceListing;
use App\Models\User;
use App\Services\ProduceListingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FarmerProduceController extends Controller
{
    public function __construct(private readonly ProduceListingService $listings)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $profile = $this->profileFor($request->user());

        $listings = $profile->produceListings()
            ->with($this->listings->relations())
            ->latest()
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(ProduceListingResource::collection($listings), 'Your produce listings loaded.');
    }

    public function store(StoreProduceListingRequest $request): JsonResponse
    {
        $listing = $this->listings->create($this->profileFor($request->user()), $request->validated());

        return ApiResponse::success(
            new ProduceListingResource($listing),
            'Produce listing submitted for review.',
            201
        );
    }

    public function update(UpdateProduceListingRequest $request, string $produce): JsonResponse
    {
        $listing = $this->findOwnedListing($request->user(), $produce);
        $wasRejected = $listing->status === ListingStatus::Rejected;
        $updated = $this->listings->update($listing, $request->validated());

        return ApiResponse::success(
            new ProduceListingResource($updated),
            $wasRejected
                ? 'Produce listing updated and resubmitted for review.'
                : 'Produce listing updated successfully.'
        );
    }

    public function destroy(Request $request, string $produce): JsonResponse
    {
        $listing = $this->findOwnedListing($request->user(), $produce);
        $this->listings->delete($listing);

        return ApiResponse::success(null, 'Produce listing removed successfully.');
    }

    private function profileFor(User $user): FarmerProfile
    {
        $profile = $user->farmerProfile;

        if (! $profile) {
            abort(404, 'Farmer profile not found.');
        }

        return $profile;
    }

    private function findOwnedListing(User $user, string $produceId): ProduceListing
    {
        return $this->profileFor($user)
            ->produceListings()
            ->findOrFail((int) $produceId);
    }
}
