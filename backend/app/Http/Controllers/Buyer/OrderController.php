<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CheckoutRequest;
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
        $status = (string) $request->query('status', '');
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 50);

        $orders = Order::query()
            ->where('buyer_id', $request->user()->id)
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
            'Your orders loaded.'
        );
    }

    public function store(CheckoutRequest $request): JsonResponse
    {
        $orders = $this->orders->checkout($request->user(), $request->validated());

        $message = $orders->count() === 1
            ? 'Order placed and sent to the farmer for confirmation.'
            : $orders->count().' orders placed — one per farmer — and sent for confirmation.';

        return ApiResponse::success([
            'orders' => OrderResource::collection($orders),
            'order_count' => $orders->count(),
        ], $message, 201);
    }

    public function show(Request $request, int $order): JsonResponse
    {
        $found = Order::query()
            ->where('buyer_id', $request->user()->id)
            ->findOrFail($order);

        $found = $this->orders->loadOrder($found);

        return ApiResponse::success(new OrderResource($found), 'Order loaded.');
    }

    public function cancel(Request $request, int $order): JsonResponse
    {
        $found = Order::query()
            ->where('buyer_id', $request->user()->id)
            ->findOrFail($order);

        $found = $this->orders->loadOrder($found);
        $updated = $this->orders->cancel($request->user(), $found);

        return ApiResponse::success(
            new OrderResource($updated),
            'Order cancelled and the reserved stock was returned to the farmer.'
        );
    }
}
