<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateBuyerProfileRequest;
use App\Http\Requests\Profile\UpdateEquipmentOwnerProfileRequest;
use App\Http\Requests\Profile\UpdateFarmerProfileRequest;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Services\ProfileService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly ProfileService $profiles
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(
            new UserResource($this->auth->loadProfile($request->user())),
            'Profile loaded.'
        );
    }

    public function updateAccount(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->profiles->updateAccount(
            $request->user(),
            $request->safe()->except(['avatar']),
            $request->file('avatar')
        );

        return ApiResponse::success(new UserResource($user), 'Account details updated.');
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $this->profiles->updatePassword(
            $request->user(),
            $request->validated('current_password'),
            $request->validated('password')
        );

        return ApiResponse::success(null, 'Password updated. Other devices have been signed out.');
    }

    public function updateFarmerProfile(UpdateFarmerProfileRequest $request): JsonResponse
    {
        $user = $this->profiles->updateFarmerProfile($request->user(), $request->validated());

        return ApiResponse::success(new UserResource($user), 'Farmer profile updated.');
    }

    public function updateBuyerProfile(UpdateBuyerProfileRequest $request): JsonResponse
    {
        $user = $this->profiles->updateBuyerProfile($request->user(), $request->validated());

        return ApiResponse::success(new UserResource($user), 'Buyer profile updated.');
    }

    public function updateEquipmentOwnerProfile(UpdateEquipmentOwnerProfileRequest $request): JsonResponse
    {
        $user = $this->profiles->updateEquipmentOwnerProfile($request->user(), $request->validated());

        return ApiResponse::success(new UserResource($user), 'Equipment owner profile updated.');
    }
}
