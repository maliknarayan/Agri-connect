<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Http\Resources\RoleResource;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function __construct(private readonly AdminService $admin)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $users = $this->admin->users([
            'search' => $request->query('search', ''),
            'role' => $request->query('role', ''),
            'status' => $request->query('status', ''),
            'per_page' => $request->integer('per_page', 15),
        ]);

        return ApiResponse::paginated(
            UserResource::collection($users),
            'Users loaded.'
        );
    }

    public function roles(): JsonResponse
    {
        return ApiResponse::success(
            RoleResource::collection(Role::query()->orderBy('display_name')->get()),
            'Roles loaded.'
        );
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): JsonResponse
    {
        $updated = $this->admin->setUserStatus(
            $request->user(),
            $user,
            $request->boolean('is_active')
        );

        $updated->load(['farmerProfile', 'buyerProfile']);

        return ApiResponse::success(
            new UserResource($updated),
            $updated->is_active ? 'User account activated.' : 'User account deactivated and signed out.'
        );
    }
}
