<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectFarmerRequest;
use App\Http\Resources\FarmerProfileResource;
use App\Models\FarmerProfile;
use App\Services\AdminService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminFarmerController extends Controller
{
    public function __construct(private readonly AdminService $admin)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $farmers = $this->admin->farmers([
            'status' => $request->query('status', 'pending'),
            'search' => $request->query('search', ''),
            'per_page' => $request->integer('per_page', 12),
        ]);

        return ApiResponse::paginated(
            FarmerProfileResource::collection($farmers),
            'Farmer registrations loaded.'
        );
    }

    public function pending(Request $request): JsonResponse
    {
        $request->merge(['status' => 'pending']);

        return $this->index($request);
    }

    public function approve(Request $request, FarmerProfile $farmer): JsonResponse
    {
        $profile = $this->admin->approveFarmer($request->user(), $farmer);
        $profile->load($this->relations());

        return ApiResponse::success(
            new FarmerProfileResource($profile),
            "{$profile->user->name} is now a verified farmer."
        );
    }

    public function reject(RejectFarmerRequest $request, FarmerProfile $farmer): JsonResponse
    {
        $profile = $this->admin->rejectFarmer(
            $request->user(),
            $farmer,
            $request->validated('reason')
        );
        $profile->load($this->relations());

        return ApiResponse::success(
            new FarmerProfileResource($profile),
            'Farmer registration rejected.'
        );
    }

    /**
     * @return array<int, string>
     */
    private function relations(): array
    {
        return [
            'user',
            'verifier',
            'state',
            'district',
            'taluka',
            'village',
            'farms.images',
            'farms.state',
            'farms.district',
            'farms.taluka',
            'farms.village',
        ];
    }
}
