<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddToCartRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Services\CartService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $carts)
    {
    }

    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(
            new CartResource($this->carts->payload($request->user())),
            'Cart loaded.'
        );
    }

    public function store(AddToCartRequest $request): JsonResponse
    {
        $this->carts->add($request->user(), $request->validated());

        return ApiResponse::success(
            new CartResource($this->carts->payload($request->user())),
            'Added to cart.',
            201
        );
    }

    public function update(UpdateCartItemRequest $request, int $item): JsonResponse
    {
        $this->carts->update($request->user(), $item, $request->validated());

        return ApiResponse::success(
            new CartResource($this->carts->payload($request->user())),
            'Cart updated.'
        );
    }

    public function destroy(Request $request, int $item): JsonResponse
    {
        $this->carts->remove($request->user(), $item);

        return ApiResponse::success(
            new CartResource($this->carts->payload($request->user())),
            'Item removed from cart.'
        );
    }

    public function clear(Request $request): JsonResponse
    {
        $this->carts->clear($request->user());

        return ApiResponse::success(
            new CartResource($this->carts->payload($request->user())),
            'Cart cleared.'
        );
    }
}
