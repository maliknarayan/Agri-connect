<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Permission;
use App\Models\ProduceListing;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\FoundationTestCase;

class OrderTest extends FoundationTestCase
{
    /**
     * Send the next request as the given user. authHeaders() clears any cached
     * Sanctum user from a previous request in the same test.
     */
    private function asUser(User $user): self
    {
        return $this->withHeaders($this->authHeaders($user));
    }

    /**
     * Add a listing to the buyer cart and complete checkout, returning the
     * first order created by the request.
     *
     * @param  array<string, mixed>  $checkoutOverrides
     */
    private function placeOrder(
        User $buyer,
        ProduceListing $listing,
        float $quantity,
        array $checkoutOverrides = []
    ): Order {
        $headers = $this->authHeaders($buyer);

        $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $listing->id,
            'quantity' => $quantity,
        ])->assertCreated();

        $orderId = $this->withHeaders($headers)
            ->postJson('/api/buyer/orders', $this->checkoutPayload($checkoutOverrides))
            ->assertCreated()
            ->json('data.orders.0.id');

        return Order::query()->findOrFail($orderId);
    }

    public function test_checkout_splits_cart_per_farmer_reserves_stock_and_clears_the_cart(): void
    {
        $ramesh = $this->createFarmer(['name' => 'Ramesh Patil']);
        $sunita = $this->createFarmer(['name' => 'Sunita Jadhav']);
        $bananas = $this->createProduceListing($ramesh->farmerProfile, null, [
            'title' => 'Organic Bananas',
            'unit' => 'kg',
            'price_per_unit' => 45,
            'available_quantity' => 250,
        ]);
        $mangoes = $this->createProduceListing($ramesh->farmerProfile, null, [
            'title' => 'Alphonso Mangoes',
            'unit' => 'dozen',
            'price_per_unit' => 650,
            'available_quantity' => 80,
        ]);
        $tomatoes = $this->createProduceListing($sunita->farmerProfile, null, [
            'title' => 'Nashik Tomatoes',
            'unit' => 'kg',
            'price_per_unit' => 30,
            'available_quantity' => 50,
        ]);
        $buyer = $this->createBuyer(['name' => 'Priya Sharma']);

        foreach ([[$bananas, 6], [$mangoes, 2], [$tomatoes, 10]] as [$listing, $quantity]) {
            $this->asUser($buyer)->postJson('/api/buyer/cart/items', [
                'produce_listing_id' => $listing->id,
                'quantity' => $quantity,
            ])->assertCreated();
        }

        $this->asUser($buyer)->postJson('/api/buyer/orders', [
            'recipient_name' => '  Priya Sharma  ',
            'contact_number' => '+91 98234 56789',
            'delivery_address' => '  Flat 402, Green Meadows, Baner, Pune  ',
            'payment_method' => 'pay_on_pickup',
            'notes' => '  Please pack the bananas in a jute bag.  ',
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', '2 orders placed — one per farmer — and sent for confirmation.')
            ->assertJsonPath('data.order_count', 2)
            ->assertJsonCount(2, 'data.orders')
            ->assertJsonPath('data.orders.0.status', 'pending')
            ->assertJsonPath('data.orders.0.status_label', 'Awaiting farmer')
            ->assertJsonPath('data.orders.0.payment_method', 'pay_on_pickup')
            ->assertJsonPath('data.orders.0.payment_method_label', 'Pay on pickup')
            ->assertJsonPath('data.orders.0.payment_status', 'pending')
            ->assertJsonPath('data.orders.0.payment_status_label', 'Payment pending')
            ->assertJsonPath('data.orders.0.recipient_name', 'Priya Sharma')
            ->assertJsonPath('data.orders.0.contact_number', '9823456789')
            ->assertJsonPath('data.orders.0.delivery_address', 'Flat 402, Green Meadows, Baner, Pune')
            ->assertJsonPath('data.orders.0.notes', 'Please pack the bananas in a jute bag.')
            ->assertJsonPath('data.orders.0.delivery_location.state', 'Maharashtra')
            ->assertJsonPath('data.orders.0.delivery_location.district', 'Pune')
            ->assertJsonPath('data.orders.0.delivery_location.taluka', 'Haveli')
            ->assertJsonPath('data.orders.0.buyer.name', 'Priya Sharma')
            ->assertJsonPath('data.orders.0.farmer_profile.user.name', 'Ramesh Patil')
            ->assertJsonPath('data.orders.0.subtotal', 1570)
            ->assertJsonPath('data.orders.0.total_amount', 1570)
            ->assertJsonPath('data.orders.0.items_count', 2)
            ->assertJsonPath('data.orders.0.items.0.title', 'Organic Bananas')
            ->assertJsonPath('data.orders.0.items.0.unit', 'kg')
            ->assertJsonPath('data.orders.0.items.0.unit_price', 45)
            ->assertJsonPath('data.orders.0.items.0.quantity', 6)
            ->assertJsonPath('data.orders.0.items.0.line_total', 270)
            ->assertJsonPath('data.orders.0.items.1.title', 'Alphonso Mangoes')
            ->assertJsonPath('data.orders.0.items.1.unit', 'dozen')
            ->assertJsonPath('data.orders.0.items.1.line_total', 1300)
            ->assertJsonPath('data.orders.0.confirmed_at', null)
            ->assertJsonPath('data.orders.0.delivered_at', null)
            ->assertJsonPath('data.orders.1.status', 'pending')
            ->assertJsonPath('data.orders.1.farmer_profile.user.name', 'Sunita Jadhav')
            ->assertJsonPath('data.orders.1.subtotal', 300)
            ->assertJsonPath('data.orders.1.total_amount', 300)
            ->assertJsonPath('data.orders.1.items_count', 1)
            ->assertJsonPath('data.orders.1.items.0.title', 'Nashik Tomatoes');

        $orders = Order::query()->with('items')->orderBy('id')->get();
        $this->assertCount(2, $orders);
        $this->assertNotSame($orders[0]->order_number, $orders[1]->order_number);
        $this->assertStringStartsWith('AC-'.now()->format('Ymd').'-', $orders[0]->order_number);
        $this->assertNotNull($orders[0]->placed_at);
        $this->assertSame($buyer->id, $orders[0]->buyer_id);
        $this->assertSame($ramesh->farmerProfile->id, $orders[0]->farmer_profile_id);
        $this->assertSame($sunita->farmerProfile->id, $orders[1]->farmer_profile_id);

        // Reserved stock was deducted from each listing.
        $this->assertEquals(244, (float) $bananas->fresh()->available_quantity);
        $this->assertEquals(78, (float) $mangoes->fresh()->available_quantity);
        $this->assertEquals(40, (float) $tomatoes->fresh()->available_quantity);

        // The cart is emptied after checkout and audit logs were written.
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $buyer->id,
            'action' => 'order.placed',
            'subject_id' => $orders[0]->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $buyer->id,
            'action' => 'order.placed',
            'subject_id' => $orders[1]->id,
        ]);

        // Order items keep a snapshot of the listing at checkout time.
        $bananas->update(['title' => 'Renamed Bananas', 'price_per_unit' => 99]);
        $this->asUser($buyer)->getJson("/api/buyer/orders/{$orders[0]->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Order loaded.')
            ->assertJsonPath('data.id', $orders[0]->id)
            ->assertJsonPath('data.items.0.title', 'Organic Bananas')
            ->assertJsonPath('data.items.0.unit_price', 45)
            ->assertJsonPath('data.total_amount', 1570);

        // A single-farmer cart produces one order with a singular message.
        $this->asUser($buyer)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $bananas->id,
            'quantity' => 2,
        ])->assertCreated();

        $this->asUser($buyer)->postJson('/api/buyer/orders', $this->checkoutPayload([
            'payment_method' => 'cash_on_delivery',
            'notes' => '',
        ]))
            ->assertCreated()
            ->assertJsonPath('message', 'Order placed and sent to the farmer for confirmation.')
            ->assertJsonPath('data.order_count', 1)
            ->assertJsonPath('data.orders.0.payment_method', 'cash_on_delivery')
            ->assertJsonPath('data.orders.0.payment_method_label', 'Cash on delivery')
            ->assertJsonPath('data.orders.0.notes', null)
            ->assertJsonPath('data.orders.0.total_amount', 198);
    }

    public function test_checkout_validates_payload_empty_cart_and_stock_changes(): void
    {
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'title' => 'Fresh Tomatoes',
            'price_per_unit' => 40,
            'available_quantity' => 20,
        ]);
        $buyer = $this->createBuyer();

        // Empty cart.
        $this->asUser($buyer)->postJson('/api/buyer/orders', $this->checkoutPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart']);

        $itemId = $this->asUser($buyer)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $listing->id,
            'quantity' => 10,
        ])->assertCreated()->json('data.items.0.id');

        // Missing checkout fields.
        $this->asUser($buyer)->postJson('/api/buyer/orders', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'recipient_name',
                'contact_number',
                'delivery_address',
                'payment_method',
                'state_id',
                'district_id',
                'taluka_id',
                'village_id',
            ]);

        // Invalid values and a mismatched location hierarchy.
        $this->asUser($buyer)->postJson('/api/buyer/orders', $this->checkoutPayload([
            'recipient_name' => 'A',
            'contact_number' => '12345',
            'delivery_address' => 'x',
            'payment_method' => 'upi',
            'notes' => str_repeat('a', 501),
            'village_id' => $this->nashik['village_id'],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'recipient_name',
                'contact_number',
                'delivery_address',
                'payment_method',
                'notes',
                'village_id',
            ]);

        // Stock dropped below the cart quantity after it was added.
        $listing->update(['available_quantity' => 4]);

        $response = $this->asUser($buyer)->postJson('/api/buyer/orders', $this->checkoutPayload([
            'notes' => null,
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(["items.{$listing->id}"]);

        $errors = $response->json('errors');
        $this->assertStringContainsString('Only 4', $errors["items.{$listing->id}"][0]);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertEquals(4, (float) $listing->fresh()->available_quantity);
        $this->assertDatabaseHas('cart_items', ['id' => $itemId, 'quantity' => 10]);

        // A listing that leaves the marketplace cannot be ordered.
        $listing->update(['available_quantity' => 20, 'status' => 'pending']);

        $this->asUser($buyer)->postJson('/api/buyer/orders', $this->checkoutPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(["items.{$listing->id}"]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);

        // Removing the stale line leaves an empty cart again.
        $this->asUser($buyer)->deleteJson("/api/buyer/cart/items/{$itemId}")->assertOk();

        $this->asUser($buyer)->postJson('/api/buyer/orders', $this->checkoutPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart']);
    }

    public function test_buyer_orders_are_scoped_to_the_buyer_and_filterable_by_status(): void
    {
        $farmer = $this->createFarmer(['name' => 'Ramesh Patil']);
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'available_quantity' => 100,
        ]);
        $priya = $this->createBuyer(['name' => 'Priya Sharma']);
        $another = $this->createBuyer(['name' => 'Neha Kulkarni', 'email' => 'neha@example.test'], [
            'address' => 'Kothrud, Pune',
        ]);

        $first = $this->placeOrder($priya, $listing, 2);
        $second = $this->placeOrder($priya, $listing, 3);
        $otherOrder = $this->placeOrder($another, $listing, 1);

        // Move the second order through the farmer workflow.
        $this->asUser($farmer)->putJson("/api/farmer/orders/{$second->id}/confirm")->assertOk();

        $this->asUser($priya)->getJson('/api/buyer/orders')
            ->assertOk()
            ->assertJsonPath('message', 'Your orders loaded.')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.1.id', $first->id)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 10);

        $this->asUser($priya)->getJson('/api/buyer/orders?status=confirmed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.0.status', 'confirmed');

        $this->asUser($priya)->getJson('/api/buyer/orders?status=delivered')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        // Unknown status filter values are ignored rather than erroring.
        $this->asUser($priya)->getJson('/api/buyer/orders?status=bogus')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->asUser($priya)->getJson('/api/buyer/orders?per_page=5')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 5);

        // Own detail works, another buyer's order is hidden as a 404.
        $this->asUser($priya)->getJson("/api/buyer/orders/{$first->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $first->id)
            ->assertJsonPath('data.items.0.title', 'Fresh Tomatoes');

        $this->asUser($priya)->getJson("/api/buyer/orders/{$otherOrder->id}")
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'The requested resource was not found.');

        $this->asUser($priya)->putJson("/api/buyer/orders/{$otherOrder->id}/cancel")
            ->assertNotFound();

        $this->assertDatabaseHas('orders', ['id' => $otherOrder->id, 'status' => 'pending']);
    }

    public function test_buyer_can_cancel_pending_or_confirmed_orders_and_stock_is_restored(): void
    {
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'available_quantity' => 100,
        ]);
        $buyer = $this->createBuyer();

        // Pending order is cancelled and stock returns.
        $pending = $this->placeOrder($buyer, $listing, 4);
        $this->assertEquals(96, (float) $listing->fresh()->available_quantity);

        $this->asUser($buyer)->putJson("/api/buyer/orders/{$pending->id}/cancel")
            ->assertOk()
            ->assertJsonPath('message', 'Order cancelled and the reserved stock was returned to the farmer.')
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.status_label', 'Cancelled')
            ->assertJsonPath('data.cancelled_at', fn ($value) => is_string($value) && $value !== '');

        $this->assertEquals(100, (float) $listing->fresh()->available_quantity);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $buyer->id,
            'action' => 'order.cancelled',
            'subject_id' => $pending->id,
        ]);

        $this->asUser($buyer)->putJson("/api/buyer/orders/{$pending->id}/cancel")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        // Confirmed order can still be cancelled before delivery.
        $confirmed = $this->placeOrder($buyer, $listing, 5);
        $this->asUser($farmer)->putJson("/api/farmer/orders/{$confirmed->id}/confirm")->assertOk();
        $this->assertEquals(95, (float) $listing->fresh()->available_quantity);

        $this->asUser($buyer)->putJson("/api/buyer/orders/{$confirmed->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertEquals(100, (float) $listing->fresh()->available_quantity);

        // The farmer cannot confirm or reject an order the buyer already cancelled.
        $this->asUser($farmer)->putJson("/api/farmer/orders/{$confirmed->id}/confirm")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
        $this->asUser($farmer)->putJson("/api/farmer/orders/{$confirmed->id}/reject", [
            'reason' => 'Trying to reject a cancelled order.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        // Delivered orders cannot be cancelled.
        $delivered = $this->placeOrder($buyer, $listing, 3);
        $this->asUser($farmer)->putJson("/api/farmer/orders/{$delivered->id}/confirm")->assertOk();
        $this->asUser($farmer)->putJson("/api/farmer/orders/{$delivered->id}/deliver")->assertOk();
        $this->assertEquals(97, (float) $listing->fresh()->available_quantity);

        $response = $this->asUser($buyer)->putJson("/api/buyer/orders/{$delivered->id}/cancel");
        $response->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->assertSame('Delivered orders cannot be cancelled.', $response->json('errors.status.0'));
        $this->assertEquals(97, (float) $listing->fresh()->available_quantity);

        // Rejected orders cannot be cancelled or restocked twice.
        $rejected = $this->placeOrder($buyer, $listing, 2);
        $this->asUser($farmer)->putJson("/api/farmer/orders/{$rejected->id}/reject", [
            'reason' => 'Produce is out of season now.',
        ])->assertOk();
        $this->assertEquals(97, (float) $listing->fresh()->available_quantity);

        $response = $this->asUser($buyer)->putJson("/api/buyer/orders/{$rejected->id}/cancel");
        $response->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->assertSame('Rejected orders cannot be cancelled.', $response->json('errors.status.0'));
        $this->assertEquals(97, (float) $listing->fresh()->available_quantity);
    }

    public function test_farmer_confirms_and_delivers_an_order(): void
    {
        $farmer = $this->createFarmer(['name' => 'Ramesh Patil']);
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'title' => 'Organic Bananas',
            'price_per_unit' => 45,
            'available_quantity' => 100,
        ]);
        $buyer = $this->createBuyer(['name' => 'Priya Sharma']);

        $first = $this->placeOrder($buyer, $listing, 3);
        $second = $this->placeOrder($buyer, $listing, 4);
        $this->assertEquals(93, (float) $listing->fresh()->available_quantity);

        $this->asUser($farmer)->getJson('/api/farmer/orders')
            ->assertOk()
            ->assertJsonPath('message', 'Incoming orders loaded.')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.0.buyer.name', 'Priya Sharma')
            ->assertJsonPath('data.0.delivery_location.district', 'Pune')
            ->assertJsonPath('data.0.items.0.title', 'Organic Bananas')
            ->assertJsonPath('meta.total', 2);

        $this->asUser($farmer)->getJson('/api/farmer/orders?status=pending')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->asUser($farmer)->getJson("/api/farmer/orders/{$first->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Order loaded.')
            ->assertJsonPath('data.id', $first->id)
            ->assertJsonPath('data.recipient_name', 'Buyer Customer');

        $this->asUser($farmer)->putJson("/api/farmer/orders/{$first->id}/confirm")
            ->assertOk()
            ->assertJsonPath('message', 'Order confirmed.')
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.status_label', 'Confirmed')
            ->assertJsonPath('data.confirmed_at', fn ($value) => is_string($value) && $value !== '');

        $this->asUser($farmer)->getJson('/api/farmer/orders?status=confirmed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $first->id);

        // Confirming twice is rejected and the state is unchanged.
        $response = $this->asUser($farmer)->putJson("/api/farmer/orders/{$first->id}/confirm");
        $response->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->assertSame('This order has already been confirmed.', $response->json('errors.status.0'));

        // A confirmed order can no longer be rejected.
        $this->asUser($farmer)->putJson("/api/farmer/orders/{$first->id}/reject", [
            'reason' => 'Changed my mind about the order.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        // Delivering before confirmation is not allowed.
        $response = $this->asUser($farmer)->putJson("/api/farmer/orders/{$second->id}/deliver");
        $response->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->assertSame('Confirm the order before marking it as delivered.', $response->json('errors.status.0'));

        $this->asUser($farmer)->putJson("/api/farmer/orders/{$first->id}/deliver")
            ->assertOk()
            ->assertJsonPath('message', 'Order marked as delivered and payment recorded.')
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.status_label', 'Delivered')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.payment_status_label', 'Paid')
            ->assertJsonPath('data.delivered_at', fn ($value) => is_string($value) && $value !== '');

        // Stock stays reserved once the goods are delivered.
        $this->assertEquals(93, (float) $listing->fresh()->available_quantity);

        $response = $this->asUser($farmer)->putJson("/api/farmer/orders/{$first->id}/deliver");
        $response->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->assertSame('This order has already been delivered.', $response->json('errors.status.0'));

        $this->asUser($buyer)->getJson("/api/buyer/orders/{$first->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.confirmed_at', fn ($value) => is_string($value) && $value !== '');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $farmer->id,
            'action' => 'order.confirmed',
            'subject_id' => $first->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $farmer->id,
            'action' => 'order.delivered',
            'subject_id' => $first->id,
        ]);
    }

    public function test_farmer_reject_requires_a_reason_restores_stock_and_respects_transitions(): void
    {
        $farmer = $this->createFarmer(['name' => 'Ramesh Patil']);
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'title' => 'Organic Bananas',
            'available_quantity' => 100,
        ]);
        $buyer = $this->createBuyer(['name' => 'Priya Sharma']);

        $order = $this->placeOrder($buyer, $listing, 7);
        $this->assertEquals(93, (float) $listing->fresh()->available_quantity);

        $this->asUser($farmer)->putJson("/api/farmer/orders/{$order->id}/reject", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->asUser($farmer)->putJson("/api/farmer/orders/{$order->id}/reject", [
            'reason' => '   ',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->asUser($farmer)->putJson("/api/farmer/orders/{$order->id}/reject", [
            'reason' => 'nope',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->assertEquals(93, (float) $listing->fresh()->available_quantity);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);

        $this->asUser($farmer)->putJson("/api/farmer/orders/{$order->id}/reject", [
            'reason' => '  Stock damaged in transit.  ',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Order rejected and the reserved stock was returned to your listing.')
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.status_label', 'Rejected')
            ->assertJsonPath('data.rejection_reason', 'Stock damaged in transit.')
            ->assertJsonPath('data.rejected_at', fn ($value) => is_string($value) && $value !== '');

        // Stock is returned exactly once.
        $this->assertEquals(100, (float) $listing->fresh()->available_quantity);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $farmer->id,
            'action' => 'order.rejected',
            'subject_id' => $order->id,
        ]);

        $response = $this->asUser($farmer)->putJson("/api/farmer/orders/{$order->id}/reject", [
            'reason' => 'Rejecting a second time.',
        ]);
        $response->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->assertSame('This order was already rejected.', $response->json('errors.status.0'));

        $response = $this->asUser($farmer)->putJson("/api/farmer/orders/{$order->id}/confirm");
        $response->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->assertSame('This order was already rejected.', $response->json('errors.status.0'));

        $response = $this->asUser($farmer)->putJson("/api/farmer/orders/{$order->id}/deliver");
        $response->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->assertSame('A rejected order cannot be marked as delivered.', $response->json('errors.status.0'));

        $this->assertEquals(100, (float) $listing->fresh()->available_quantity);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'rejected',
            'total_amount' => 280,
        ]);
    }

    public function test_farmer_order_actions_are_scoped_and_role_protected(): void
    {
        $ramesh = $this->createFarmer(['name' => 'Ramesh Patil']);
        $sunita = $this->createFarmer(['name' => 'Sunita Jadhav']);
        $listing = $this->createProduceListing($ramesh->farmerProfile, null, [
            'available_quantity' => 50,
        ]);
        $buyer = $this->createBuyer();
        $owner = $this->createEquipmentOwner();
        $order = $this->placeOrder($buyer, $listing, 5);

        $this->asUser($sunita)->getJson('/api/farmer/orders')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->asUser($sunita)->getJson("/api/farmer/orders/{$order->id}")->assertNotFound();
        $this->asUser($sunita)->putJson("/api/farmer/orders/{$order->id}/confirm")->assertNotFound();
        $this->asUser($sunita)->putJson("/api/farmer/orders/{$order->id}/reject", [
            'reason' => 'This is not my order to reject.',
        ])->assertNotFound();
        $this->asUser($sunita)->putJson("/api/farmer/orders/{$order->id}/deliver")->assertNotFound();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
        $this->assertEquals(45, (float) $listing->fresh()->available_quantity);

        // Unauthenticated and wrong-role access is blocked.
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/farmer/orders')->assertUnauthorized();
        $this->getJson('/api/buyer/orders')->assertUnauthorized();
        $this->postJson('/api/buyer/orders', $this->checkoutPayload())->assertUnauthorized();

        $this->asUser($buyer)->getJson('/api/farmer/orders')->assertForbidden();
        $this->asUser($owner)->getJson('/api/farmer/orders')->assertForbidden();
        $this->asUser($ramesh)->getJson('/api/buyer/orders')->assertForbidden();
        $this->asUser($owner)->getJson('/api/buyer/orders')->assertForbidden();
    }

    public function test_admin_can_list_filter_search_and_view_orders_and_dashboard_counts_them(): void
    {
        $ramesh = $this->createFarmer(['name' => 'Ramesh Patil']);
        $sunita = $this->createFarmer(['name' => 'Sunita Jadhav']);
        $bananas = $this->createProduceListing($ramesh->farmerProfile, null, [
            'title' => 'Organic Bananas',
            'price_per_unit' => 45,
            'available_quantity' => 200,
        ]);
        $tomatoes = $this->createProduceListing($sunita->farmerProfile, null, [
            'title' => 'Fresh Tomatoes',
            'price_per_unit' => 40,
            'available_quantity' => 200,
        ]);
        $priya = $this->createBuyer(['name' => 'Priya Sharma']);
        $neha = $this->createBuyer(['name' => 'Neha Kulkarni', 'email' => 'neha@example.test'], [
            'address' => 'Kothrud, Pune',
        ]);

        $pending = $this->placeOrder($priya, $bananas, 2); // 90
        $confirmed = $this->placeOrder($neha, $tomatoes, 5); // 200
        $delivered = $this->placeOrder($priya, $tomatoes, 3); // 120
        $cancelled = $this->placeOrder($neha, $bananas, 1); // 45

        $this->asUser($sunita)->putJson("/api/farmer/orders/{$confirmed->id}/confirm")->assertOk();
        $this->asUser($sunita)->putJson("/api/farmer/orders/{$delivered->id}/confirm")->assertOk();
        $this->asUser($sunita)->putJson("/api/farmer/orders/{$delivered->id}/deliver")->assertOk();
        $this->asUser($neha)->putJson("/api/buyer/orders/{$cancelled->id}/cancel")->assertOk();

        $admin = $this->createAdmin();

        $this->asUser($admin)->getJson('/api/admin/orders')
            ->assertOk()
            ->assertJsonPath('message', 'Orders loaded.')
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.0.id', $cancelled->id)
            ->assertJsonPath('data.0.status', 'cancelled')
            ->assertJsonPath('data.0.buyer.name', 'Neha Kulkarni')
            ->assertJsonPath('data.0.farmer_profile.user.name', 'Ramesh Patil')
            ->assertJsonPath('data.1.id', $delivered->id)
            ->assertJsonPath('data.1.status', 'delivered')
            ->assertJsonPath('data.1.buyer.name', 'Priya Sharma')
            ->assertJsonPath('data.1.buyer.email', $priya->email)
            ->assertJsonPath('data.1.farmer_profile.user.name', 'Sunita Jadhav')
            ->assertJsonPath('data.1.items_count', 1)
            ->assertJsonPath('data.1.items.0.title', 'Fresh Tomatoes')
            ->assertJsonPath('data.1.delivery_location.district', 'Pune')
            ->assertJsonPath('data.2.id', $confirmed->id)
            ->assertJsonPath('data.3.id', $pending->id);

        $this->asUser($admin)->getJson('/api/admin/orders?status=confirmed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $confirmed->id);

        $this->asUser($admin)->getJson('/api/admin/orders?status=delivered')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $delivered->id);

        $this->asUser($admin)->getJson('/api/admin/orders?status=bogus')
            ->assertOk()
            ->assertJsonCount(4, 'data');

        $this->asUser($admin)->getJson('/api/admin/orders?search='.urlencode($pending->order_number))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id);

        $this->asUser($admin)->getJson('/api/admin/orders?search=Neha')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->asUser($admin)->getJson('/api/admin/orders?search=Ramesh')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->asUser($admin)->getJson('/api/admin/orders?search=nobody-matches')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);

        $this->asUser($admin)->getJson('/api/admin/orders?per_page=5')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 5);

        $this->asUser($admin)->getJson("/api/admin/orders/{$delivered->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Order loaded.')
            ->assertJsonPath('data.id', $delivered->id)
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.farmer_profile.user.name', 'Sunita Jadhav')
            ->assertJsonPath('data.items.0.line_total', 120)
            ->assertJsonPath('data.delivery_address', 'Flat 402, Green Meadows, Baner, Pune');

        $this->asUser($admin)->getJson('/api/admin/orders/999999')->assertNotFound();

        $this->asUser($admin)->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.total_orders', 4)
            ->assertJsonPath('data.stats.pending_orders', 1)
            ->assertJsonPath('data.stats.confirmed_orders', 1)
            ->assertJsonPath('data.stats.delivered_orders', 1)
            ->assertJsonPath('data.stats.rejected_orders', 0)
            ->assertJsonPath('data.stats.cancelled_orders', 1)
            ->assertJsonPath('data.stats.total_order_value', 410);

        // Non-admin roles cannot access order oversight.
        foreach ([$priya, $ramesh, $sunita, $this->createEquipmentOwner()] as $user) {
            $this->asUser($user)->getJson('/api/admin/orders')->assertForbidden();
            $this->asUser($user)->getJson("/api/admin/orders/{$delivered->id}")->assertForbidden();
        }
    }

    public function test_order_endpoints_require_their_permissions_not_only_role_names(): void
    {
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, ['available_quantity' => 20]);
        $buyer = $this->createBuyer();
        $order = $this->placeOrder($buyer, $listing, 2);

        // Buyer without orders.place is blocked from cart and checkout.
        Role::query()->where('name', 'buyer')->firstOrFail()->permissions()->detach();

        $this->asUser($buyer)->getJson('/api/buyer/cart')
            ->assertForbidden()
            ->assertJsonPath('message', 'You do not have permission to perform this action.');
        $this->asUser($buyer)->postJson('/api/buyer/orders', $this->checkoutPayload())
            ->assertForbidden();
        $this->asUser($buyer)->getJson('/api/buyer/orders')->assertForbidden();
        $this->asUser($buyer)->getJson("/api/buyer/orders/{$order->id}")->assertForbidden();

        // Farmer without orders.fulfill is blocked from incoming orders.
        Role::query()->where('name', 'farmer')->firstOrFail()->permissions()
            ->where('slug', 'orders.fulfill')->detach();

        $this->asUser($farmer)->getJson('/api/farmer/orders')->assertForbidden();
        $this->asUser($farmer)->putJson("/api/farmer/orders/{$order->id}/confirm")->assertForbidden();
        $this->asUser($farmer)->putJson("/api/farmer/orders/{$order->id}/deliver")->assertForbidden();
        // Other farmer permissions are untouched.
        $this->asUser($farmer)->getJson('/api/farms')->assertOk();

        // A custom role granted only orders.view can read orders but nothing else.
        $viewerRole = Role::query()->create([
            'name' => 'order_auditor',
            'display_name' => 'Order Auditor',
            'description' => 'Read-only order oversight role.',
        ]);
        $viewerRole->permissions()->attach(
            Permission::query()->where('slug', 'orders.view')->firstOrFail()->id
        );
        $auditor = $this->userWithRole('order_auditor', [
            'name' => 'Order Auditor',
            'email' => 'auditor@example.test',
            'mobile_number' => '9000000011',
        ]);

        $this->asUser($auditor)->getJson('/api/admin/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->asUser($auditor)->getJson("/api/admin/orders/{$order->id}")->assertOk();
        $this->asUser($auditor)->getJson('/api/admin/dashboard')
            ->assertForbidden()
            ->assertJsonPath('message', 'You do not have permission to perform this action.');

        // A role without orders.view cannot read orders either.
        Role::query()->create([
            'name' => 'no_order_access',
            'display_name' => 'No Order Access',
            'description' => 'Role without order permissions.',
        ]);
        $outsider = $this->userWithRole('no_order_access', [
            'name' => 'No Order Access',
            'email' => 'outsider@example.test',
            'mobile_number' => '9000000012',
        ]);

        $this->asUser($outsider)->getJson('/api/admin/orders')->assertForbidden();
        $this->asUser($outsider)->getJson("/api/admin/orders/{$order->id}")->assertForbidden();

        // No order was mutated by the blocked attempts.
        $this->assertSame('pending', DB::table('orders')->where('id', $order->id)->value('status'));
        $this->assertEquals(18, (float) $listing->fresh()->available_quantity);
    }
}
