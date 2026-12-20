<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\ProduceListing;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private readonly ActivityLogService $activityLog)
    {
    }

    /**
     * Place one order per farmer from the buyer's server-side cart, reserving
     * stock atomically and snapshotting listing details on each order item.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, Order>
     */
    public function checkout(User $buyer, array $data): Collection
    {
        return DB::transaction(function () use ($buyer, $data) {
            $cartItems = CartItem::query()
                ->where('user_id', $buyer->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => ['Your cart is empty. Add produce to your cart before placing an order.'],
                ]);
            }

            $listingIds = $cartItems->pluck('produce_listing_id')->unique()->values();

            $listings = ProduceListing::query()
                ->whereIn('id', $listingIds)
                ->with(['farmerProfile', 'category', 'images'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $errors = [];
            foreach ($cartItems as $item) {
                $listing = $listings->get($item->produce_listing_id);
                $quantity = round((float) $item->quantity, 2);

                if (! $listing || ! $listing->isPubliclyVisible()) {
                    $errors["items.{$item->produce_listing_id}"] = [
                        'A produce listing in your cart is no longer available. Please remove it and try again.',
                    ];

                    continue;
                }

                if ($listing->farmerProfile?->user_id === $buyer->id) {
                    $errors["items.{$item->produce_listing_id}"] = [
                        "You cannot order your own produce ({$listing->title}).",
                    ];

                    continue;
                }

                if ($quantity <= 0) {
                    $errors["items.{$item->produce_listing_id}"] = [
                        "The quantity for {$listing->title} must be greater than zero.",
                    ];

                    continue;
                }

                $available = round((float) $listing->available_quantity, 2);
                if ($quantity > $available) {
                    $errors["items.{$item->produce_listing_id}"] = [
                        'Only '.$this->formatQuantity($available).' '.($listing->unit?->value ?? '')." of {$listing->title} is available. Please update your cart.",
                    ];
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $grouped = $cartItems->groupBy(
                fn (CartItem $item) => $listings->get($item->produce_listing_id)->farmer_profile_id
            );

            $orders = collect();

            foreach ($grouped as $farmerProfileId => $items) {
                $subtotal = 0.0;
                $orderItems = [];

                foreach ($items as $item) {
                    $listing = $listings->get($item->produce_listing_id);
                    $quantity = round((float) $item->quantity, 2);
                    $unitPrice = round((float) $listing->price_per_unit, 2);
                    $lineTotal = round($quantity * $unitPrice, 2);
                    $subtotal += $lineTotal;

                    $orderItems[] = [
                        'produce_listing_id' => $listing->id,
                        'title' => $listing->title,
                        'unit' => $listing->unit?->value,
                        'unit_price' => $unitPrice,
                        'quantity' => $quantity,
                        'line_total' => $lineTotal,
                        'image_path' => $listing->images->first()?->path,
                    ];

                    $listing->available_quantity = round((float) $listing->available_quantity - $quantity, 2);
                    $listing->save();
                }

                $subtotal = round($subtotal, 2);

                $order = Order::query()->create([
                    'order_number' => $this->generateOrderNumber(),
                    'buyer_id' => $buyer->id,
                    'farmer_profile_id' => $farmerProfileId,
                    'status' => OrderStatus::Pending,
                    'payment_method' => $data['payment_method'],
                    'payment_status' => PaymentStatus::Pending,
                    'subtotal' => $subtotal,
                    'total_amount' => $subtotal,
                    'recipient_name' => $data['recipient_name'],
                    'contact_number' => $data['contact_number'],
                    'delivery_address' => $data['delivery_address'],
                    'state_id' => $data['state_id'],
                    'district_id' => $data['district_id'],
                    'taluka_id' => $data['taluka_id'],
                    'village_id' => $data['village_id'],
                    'notes' => $data['notes'] ?? null,
                    'placed_at' => now(),
                ]);

                $order->items()->createMany($orderItems);

                $this->activityLog->log(
                    $buyer,
                    'order.placed',
                    "Placed order {$order->order_number} for ₹".number_format($subtotal, 2).'.',
                    $order,
                    [
                        'order_number' => $order->order_number,
                        'farmer_profile_id' => $farmerProfileId,
                        'total_amount' => $subtotal,
                    ]
                );

                $orders->push($order);
            }

            CartItem::query()->where('user_id', $buyer->id)->delete();

            return $orders->map(fn (Order $order) => $this->loadOrder($order->refresh()));
        });
    }

    public function confirm(User $farmer, Order $order): Order
    {
        return DB::transaction(function () use ($farmer, $order) {
            if ($order->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => [$this->inactiveMessage($order->status)],
                ]);
            }

            $order->update([
                'status' => OrderStatus::Confirmed,
                'confirmed_at' => now(),
            ]);

            $this->activityLog->log(
                $farmer,
                'order.confirmed',
                "Confirmed order {$order->order_number} from ".($order->buyer?->name ?? 'a buyer').'.',
                $order
            );

            return $this->loadOrder($order->refresh());
        });
    }

    public function reject(User $farmer, Order $order, string $reason): Order
    {
        return DB::transaction(function () use ($farmer, $order, $reason) {
            if ($order->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => [$this->inactiveMessage($order->status)],
                ]);
            }

            $order->loadMissing('items');
            $this->restoreStock($order);

            $order->update([
                'status' => OrderStatus::Rejected,
                'rejection_reason' => $reason,
                'rejected_at' => now(),
            ]);

            $this->activityLog->log(
                $farmer,
                'order.rejected',
                "Rejected order {$order->order_number} from ".($order->buyer?->name ?? 'a buyer').'.',
                $order,
                ['reason' => $reason]
            );

            return $this->loadOrder($order->refresh());
        });
    }

    public function deliver(User $farmer, Order $order): Order
    {
        return DB::transaction(function () use ($farmer, $order) {
            if ($order->status !== OrderStatus::Confirmed) {
                $message = match ($order->status) {
                    OrderStatus::Pending => 'Confirm the order before marking it as delivered.',
                    OrderStatus::Delivered => 'This order has already been delivered.',
                    OrderStatus::Rejected => 'A rejected order cannot be marked as delivered.',
                    OrderStatus::Cancelled => 'A cancelled order cannot be marked as delivered.',
                    default => 'Only confirmed orders can be marked as delivered.',
                };

                throw ValidationException::withMessages(['status' => [$message]]);
            }

            $order->update([
                'status' => OrderStatus::Delivered,
                'delivered_at' => now(),
                'payment_status' => PaymentStatus::Paid,
            ]);

            $this->activityLog->log(
                $farmer,
                'order.delivered',
                "Marked order {$order->order_number} as delivered and payment collected.",
                $order
            );

            return $this->loadOrder($order->refresh());
        });
    }

    public function cancel(User $buyer, Order $order): Order
    {
        return DB::transaction(function () use ($buyer, $order) {
            if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Confirmed], true)) {
                $message = match ($order->status) {
                    OrderStatus::Delivered => 'Delivered orders cannot be cancelled.',
                    OrderStatus::Rejected => 'Rejected orders cannot be cancelled.',
                    OrderStatus::Cancelled => 'This order is already cancelled.',
                    default => 'Only orders awaiting the farmer or confirmed can be cancelled.',
                };

                throw ValidationException::withMessages(['status' => [$message]]);
            }

            $order->loadMissing('items');
            $this->restoreStock($order);

            $order->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            $this->activityLog->log(
                $buyer,
                'order.cancelled',
                "Cancelled order {$order->order_number}.",
                $order
            );

            return $this->loadOrder($order->refresh());
        });
    }

    public function loadOrder(Order $order): Order
    {
        return $order->load($this->relations());
    }

    /**
     * @return array<int, string>
     */
    public function relations(): array
    {
        return [
            'buyer',
            'farmerProfile.user',
            'farmerProfile.state',
            'farmerProfile.district',
            'farmerProfile.taluka',
            'farmerProfile.village',
            'state',
            'district',
            'taluka',
            'village',
            'items',
        ];
    }

    /**
     * Return reserved quantities to the produce listings. Listings deleted
     * after the order was placed are skipped because the item keeps only a
     * snapshot of the produce.
     */
    private function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            if (! $item->produce_listing_id) {
                continue;
            }

            $listing = ProduceListing::query()->lockForUpdate()->find($item->produce_listing_id);

            if ($listing) {
                $listing->available_quantity = round(
                    (float) $listing->available_quantity + (float) $item->quantity,
                    2
                );
                $listing->save();
            }
        }
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'AC-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }

    private function inactiveMessage(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Confirmed => 'This order has already been confirmed.',
            OrderStatus::Delivered => 'This order has already been delivered.',
            OrderStatus::Rejected => 'This order was already rejected.',
            OrderStatus::Cancelled => 'This order was cancelled by the buyer.',
            default => 'Only orders awaiting confirmation can be updated.',
        };
    }

    private function formatQuantity(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
