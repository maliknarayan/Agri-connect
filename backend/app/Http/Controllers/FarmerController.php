<?php

namespace App\Http\Controllers;

use App\Http\Resources\FarmerProfileResource;
use App\Models\FarmerProfile;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FarmerController extends Controller
{
    /**
     * Public directory of approved farmers.
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = min(max((int) $request->integer('per_page', 9), 3), 24);

        $farmers = FarmerProfile::query()
            ->approved()
            ->with($this->relations())
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->whereHas('user', fn (Builder $userQuery) => $userQuery
                        ->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('farms', fn (Builder $farmQuery) => $farmQuery
                            ->where('farm_name', 'like', "%{$search}%"))
                        ->orWhere('primary_crops', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('state_id'), fn (Builder $query) => $query->where('state_id', $request->integer('state_id')))
            ->when($request->filled('district_id'), fn (Builder $query) => $query->where('district_id', $request->integer('district_id')))
            ->when($request->filled('taluka_id'), fn (Builder $query) => $query->where('taluka_id', $request->integer('taluka_id')))
            ->when($request->filled('village_id'), fn (Builder $query) => $query->where('village_id', $request->integer('village_id')))
            ->when($request->filled('farming_type'), fn (Builder $query) => $query->where('farming_type', (string) $request->query('farming_type')))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return ApiResponse::paginated(
            FarmerProfileResource::collection($farmers),
            'Approved farmers loaded.'
        );
    }

    public function show(string $farmer): JsonResponse
    {
        $profile = FarmerProfile::query()
            ->approved()
            ->with($this->relations())
            ->findOrFail((int) $farmer);

        return ApiResponse::success(new FarmerProfileResource($profile), 'Farmer profile loaded.');
    }

    /**
     * @return array<int, string>
     */
    private function relations(): array
    {
        return [
            'user',
            'state',
            'district',
            'taluka',
            'village',
            'farms' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('farm_name'),
            'farms.images',
            'farms.state',
            'farms.district',
            'farms.taluka',
            'farms.village',
        ];
    }
}
