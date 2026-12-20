<?php

namespace App\Http\Controllers\Farmer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\RejectOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->farmerProfile()->firstOrFail();
        $status = (string) $request->query('status', '');
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 50);

        $orders = Order::query()
            ->where('farmer_profile_id', $profile->id)
            ->with($this->orders->relations())
            ->when(
                in_array($status, array_column(OrderStatus::cases(), 'value'), true),
                fn (Builder $query) => $query->where('status', $status)
            )
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return ApiResponse::paginated(
            OrderResource::collection($orders),
            'Incoming orders loaded.'
        );
    }

    public function show(Request $request, int $order): JsonResponse
    {
        $found = $this->findOwnOrder($request, $order);
        $found = $this->orders->loadOrder($found);

        return ApiResponse::success(new OrderResource($found), 'Order loaded.');
    }

    public function confirm(Request $request, int $order): JsonResponse
    {
        $found = $this->orders->loadOrder($this->findOwnOrder($request, $order));
        $updated = $this->orders->confirm($request->user(), $found);

        return ApiResponse::success(new OrderResource($updated), 'Order confirmed.');
    }

    public function reject(RejectOrderRequest $request, int $order): JsonResponse
    {
        $found = $this->orders->loadOrder($this->findOwnOrder($request, $order));
        $updated = $this->orders->reject(
            $request->user(),
            $found,
            $request->validated('reason')
        );

        return ApiResponse::success(
            new OrderResource($updated),
            'Order rejected and the reserved stock was returned to your listing.'
        );
    }

    public function deliver(Request $request, int $order): JsonResponse
    {
        $found = $this->orders->loadOrder($this->findOwnOrder($request, $order));
        $updated = $this->orders->deliver($request->user(), $found);

        return ApiResponse::success(
            new OrderResource($updated),
            'Order marked as delivered and payment recorded.'
        );
    }

    private function findOwnOrder(Request $request, int $order): Order
    {
        $profile = $request->user()->farmerProfile()->firstOrFail();

        return Order::query()
            ->where('farmer_profile_id', $profile->id)
            ->findOrFail($order);
    }
}
