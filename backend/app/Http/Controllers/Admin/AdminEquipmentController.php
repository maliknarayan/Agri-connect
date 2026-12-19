<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectEquipmentListingRequest;
use App\Http\Resources\EquipmentListingResource;
use App\Models\EquipmentListing;
use App\Services\AdminService;
use App\Services\EquipmentListingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminEquipmentController extends Controller
{
    public function __construct(
        private readonly AdminService $admin,
        private readonly EquipmentListingService $listings
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $listings = $this->admin->equipmentListings([
            'status' => $request->query('status', 'pending'),
            'search' => $request->query('search', ''),
            'category_id' => $request->integer('category_id', 0),
            'per_page' => $request->integer('per_page', 12),
        ]);

        return ApiResponse::paginated(
            EquipmentListingResource::collection($listings),
            'Equipment listings loaded.'
        );
    }

    public function approve(Request $request, string $equipment): JsonResponse
    {
        $listing = $this->admin->approveEquipmentListing(
            $request->user(),
            EquipmentListing::query()->findOrFail((int) $equipment)
        );
        $listing = $this->listings->loadListing($listing);

        $message = $listing->isPubliclyVisible()
            ? "{$listing->title} is now approved and live on the equipment marketplace."
            : "{$listing->title} is approved. It will appear on the equipment rental page once the owner's account is active and the equipment is marked available.";

        return ApiResponse::success(new EquipmentListingResource($listing), $message);
    }

    public function reject(RejectEquipmentListingRequest $request, string $equipment): JsonResponse
    {
        $listing = $this->admin->rejectEquipmentListing(
            $request->user(),
            EquipmentListing::query()->findOrFail((int) $equipment),
            $request->validated('reason')
        );
        $listing = $this->listings->loadListing($listing);

        return ApiResponse::success(
            new EquipmentListingResource($listing),
            'Equipment listing rejected.'
        );
    }
}
