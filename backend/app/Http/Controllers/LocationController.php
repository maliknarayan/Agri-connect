<?php

namespace App\Http\Controllers;

use App\Http\Resources\DistrictResource;
use App\Http\Resources\StateResource;
use App\Http\Resources\TalukaResource;
use App\Http\Resources\VillageResource;
use App\Models\District;
use App\Models\State;
use App\Models\Taluka;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    public function states(): JsonResponse
    {
        $states = State::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return ApiResponse::success(StateResource::collection($states), 'States loaded.');
    }

    public function districts(State $state): JsonResponse
    {
        return ApiResponse::success(
            DistrictResource::collection($state->districts()->orderBy('name')->get()),
            'Districts loaded.'
        );
    }

    public function talukas(District $district): JsonResponse
    {
        return ApiResponse::success(
            TalukaResource::collection($district->talukas()->orderBy('name')->get()),
            'Talukas loaded.'
        );
    }

    public function villages(Taluka $taluka): JsonResponse
    {
        return ApiResponse::success(
            VillageResource::collection($taluka->villages()->orderBy('name')->get()),
            'Villages loaded.'
        );
    }
}
