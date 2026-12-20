<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\AdminService;
use App\Services\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    public function __construct(
        private readonly AdminService $admin,
        private readonly OrderService $orders
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $orders = $this->admin->orders([
            'status' => $request->query('status', ''),
            'search' => $request->query('search', ''),
            'per_page' => $request->integer('per_page', 12),
        ]);

        return ApiResponse::paginated(
            OrderResource::collection($orders),
            'Orders loaded.'
        );
    }

    public function show(int $order): JsonResponse
    {
        $found = $this->orders->loadOrder(Order::query()->findOrFail($order));

        return ApiResponse::success(new OrderResource($found), 'Order loaded.');
    }
}
