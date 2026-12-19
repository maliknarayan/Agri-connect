<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectProduceListingRequest;
use App\Http\Resources\ProduceListingResource;
use App\Models\ProduceListing;
use App\Services\AdminService;
use App\Services\ProduceListingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminProduceController extends Controller
{
    public function __construct(
        private readonly AdminService $admin,
        private readonly ProduceListingService $listings
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $listings = $this->admin->produceListings([
            'status' => $request->query('status', 'pending'),
            'search' => $request->query('search', ''),
            'category_id' => $request->integer('category_id', 0),
            'per_page' => $request->integer('per_page', 12),
        ]);

        return ApiResponse::paginated(
            ProduceListingResource::collection($listings),
            'Produce listings loaded.'
        );
    }

    public function approve(Request $request, string $produce): JsonResponse
    {
        $listing = $this->admin->approveProduceListing(
            $request->user(),
            ProduceListing::query()->findOrFail((int) $produce)
        );
        $listing = $this->listings->loadListing($listing);

        $message = $listing->isPubliclyVisible()
            ? "{$listing->title} is now approved and live on the marketplace."
            : "{$listing->title} is approved. It will appear on the marketplace once the farmer is verified and stock is available.";

        return ApiResponse::success(new ProduceListingResource($listing), $message);
    }

    public function reject(RejectProduceListingRequest $request, string $produce): JsonResponse
    {
        $listing = $this->admin->rejectProduceListing(
            $request->user(),
            ProduceListing::query()->findOrFail((int) $produce),
            $request->validated('reason')
        );
        $listing = $this->listings->loadListing($listing);

        return ApiResponse::success(
            new ProduceListingResource($listing),
            'Produce listing rejected.'
        );
    }
}
