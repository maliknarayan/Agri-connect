<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\AdminService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly AdminService $admin)
    {
    }

    public function index(): JsonResponse
    {
        $data = $this->admin->dashboard();

        return ApiResponse::success([
            'stats' => $data['stats'],
            'monthly_registrations' => $data['monthly_registrations'],
            'recent_registrations' => UserResource::collection($data['recent_registrations']),
        ], 'Admin dashboard loaded.');
    }
}
