<?php

namespace App\Http\Controllers;

use App\Http\Requests\Farm\StoreFarmRequest;
use App\Http\Requests\Farm\UpdateFarmRequest;
use App\Http\Resources\FarmResource;
use App\Models\Farm;
use App\Models\FarmerProfile;
use App\Models\User;
use App\Services\FarmService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FarmController extends Controller
{
    public function __construct(private readonly FarmService $farms)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $profile = $this->profileFor($request->user());

        $farms = $profile->farms()
            ->with(['images', 'state', 'district', 'taluka', 'village'])
            ->orderByDesc('is_primary')
            ->orderBy('farm_name')
            ->get();

        return ApiResponse::success(FarmResource::collection($farms), 'Farms loaded.');
    }

    public function store(StoreFarmRequest $request): JsonResponse
    {
        $farm = $this->farms->create($this->profileFor($request->user()), $request->validated());

        return ApiResponse::success(new FarmResource($farm), 'Farm added successfully.', 201);
    }

    public function show(Request $request, string $farm): JsonResponse
    {
        $record = $this->findOwnedFarm($request->user(), $farm);

        return ApiResponse::success(
            new FarmResource($this->farms->loadFarm($record)),
            'Farm loaded.'
        );
    }

    public function update(UpdateFarmRequest $request, string $farm): JsonResponse
    {
        $record = $this->findOwnedFarm($request->user(), $farm);
        $updated = $this->farms->update($record, $request->validated());

        return ApiResponse::success(new FarmResource($updated), 'Farm updated successfully.');
    }

    public function destroy(Request $request, string $farm): JsonResponse
    {
        $record = $this->findOwnedFarm($request->user(), $farm);
        $this->farms->delete($record);

        return ApiResponse::success(null, 'Farm removed successfully.');
    }

    private function profileFor(User $user): FarmerProfile
    {
        $profile = $user->farmerProfile;

        if (! $profile) {
            abort(404, 'Farmer profile not found.');
        }

        return $profile;
    }

    private function findOwnedFarm(User $user, string $farmId): Farm
    {
        return $this->profileFor($user)
            ->farms()
            ->findOrFail((int) $farmId);
    }
}
