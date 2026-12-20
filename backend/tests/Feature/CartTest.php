<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Role;
use Tests\Support\FoundationTestCase;

class CartTest extends FoundationTestCase
{
    public function test_buyer_can_add_update_and_remove_cart_items_with_live_totals(): void
    {
        $farmer = $this->createFarmer(['name' => 'Ramesh Patil']);
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'title' => 'Organic Bananas',
            'price_per_unit' => 40,
            'available_quantity' => 100,
        ]);
        $buyer = $this->createBuyer();
        $headers = $this->authHeaders($buyer);

        $this->withHeaders($headers)->getJson('/api/buyer/cart')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Cart loaded.')
            ->assertJsonCount(0, 'data.items')
            ->assertJsonPath('data.summary.line_count', 0)
            ->assertJsonPath('data.summary.total_quantity', 0)
            ->assertJsonPath('data.summary.subtotal', 0)
            ->assertJsonPath('data.summary.farmer_count', 0)
            ->assertJsonPath('data.summary.has_unavailable_items', false);

        $added = $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $listing->id,
            'quantity' => 10,
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Added to cart.')
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.quantity', 10)
            ->assertJsonPath('data.items.0.line_total', 400)
            ->assertJsonPath('data.items.0.is_available', true)
            ->assertJsonPath('data.items.0.availability_message', null)
            ->assertJsonPath('data.items.0.listing.id', $listing->id)
            ->assertJsonPath('data.items.0.listing.title', 'Organic Bananas')
            ->assertJsonPath('data.items.0.listing.farmer_profile.user.name', 'Ramesh Patil')
            ->assertJsonPath('data.summary.line_count', 1)
            ->assertJsonPath('data.summary.total_quantity', 10)
            ->assertJsonPath('data.summary.subtotal', 400)
            ->assertJsonPath('data.summary.farmer_count', 1)
            ->assertJsonPath('data.summary.has_unavailable_items', false);

        $itemId = $added->json('data.items.0.id');

        // Adding the same listing again merges quantities.
        $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $listing->id,
            'quantity' => 5,
        ])
            ->assertCreated()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $itemId)
            ->assertJsonPath('data.items.0.quantity', 15)
            ->assertJsonPath('data.items.0.line_total', 600)
            ->assertJsonPath('data.summary.subtotal', 600);

        $this->withHeaders($headers)->putJson("/api/buyer/cart/items/{$itemId}", ['quantity' => 12.5])
            ->assertOk()
            ->assertJsonPath('message', 'Cart updated.')
            ->assertJsonPath('data.items.0.quantity', 12.5)
            ->assertJsonPath('data.items.0.line_total', 500)
            ->assertJsonPath('data.summary.total_quantity', 12.5)
            ->assertJsonPath('data.summary.subtotal', 500);

        $this->assertDatabaseHas('cart_items', [
            'id' => $itemId,
            'user_id' => $buyer->id,
            'produce_listing_id' => $listing->id,
        ]);

        $this->withHeaders($headers)->deleteJson("/api/buyer/cart/items/{$itemId}")
            ->assertOk()
            ->assertJsonPath('message', 'Item removed from cart.')
            ->assertJsonCount(0, 'data.items')
            ->assertJsonPath('data.summary.subtotal', 0);

        // Clear empties every item in one request.
        $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $listing->id,
            'quantity' => 2,
        ])->assertCreated();

        $this->withHeaders($headers)->deleteJson('/api/buyer/cart')
            ->assertOk()
            ->assertJsonPath('message', 'Cart cleared.')
            ->assertJsonCount(0, 'data.items');

        $this->assertSame(0, CartItem::query()->where('user_id', $buyer->id)->count());
    }

    public function test_cart_add_validates_stock_availability_and_own_produce(): void
    {
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'title' => 'Fresh Tomatoes',
            'price_per_unit' => 40,
            'available_quantity' => 100,
        ]);
        $pendingListing = $this->createProduceListing($farmer->farmerProfile, null, [
            'title' => 'Pending Squash',
            'status' => \App\Enums\ListingStatus::Pending,
        ]);
        $buyer = $this->createBuyer();
        $headers = $this->authHeaders($buyer);

        $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['produce_listing_id', 'quantity']);

        $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $listing->id,
            'quantity' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $listing->id,
            'quantity' => 101,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $pendingListing->id,
            'quantity' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['produce_listing_id']);

        $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => 999999,
            'quantity' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['produce_listing_id']);

        // Adding to an existing line is also capped by available stock.
        $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $listing->id,
            'quantity' => 60,
        ])->assertCreated();

        $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $listing->id,
            'quantity' => 50,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $buyer->id,
            'produce_listing_id' => $listing->id,
            'quantity' => 60,
        ]);

        // A multi-role farmer + buyer cannot order their own produce.
        $multiRole = $this->createFarmer();
        $buyerRole = Role::query()->where('name', 'buyer')->firstOrFail();
        $multiRole->roles()->attach($buyerRole);
        $multiRole->buyerProfile()->create([
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
            'buyer_type' => 'household',
        ]);
        $ownListing = $this->createProduceListing($multiRole->farmerProfile);

        $this->withHeaders($this->authHeaders($multiRole))->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $ownListing->id,
            'quantity' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['produce_listing_id']);
    }

    public function test_cart_routes_require_buyer_role_and_scope_items_to_the_owner(): void
    {
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, ['available_quantity' => 50]);
        $buyer = $this->createBuyer();
        $otherBuyer = $this->createBuyer([], ['address' => 'Kothrud, Pune']);

        $this->getJson('/api/buyer/cart')->assertUnauthorized();

        $farmerHeaders = $this->authHeaders($farmer);
        $this->withHeaders($farmerHeaders)->getJson('/api/buyer/cart')->assertForbidden();

        $owner = $this->createEquipmentOwner();
        $this->withHeaders($this->authHeaders($owner))->getJson('/api/buyer/cart')->assertForbidden();

        $buyerHeaders = $this->authHeaders($buyer);
        $itemId = $this->withHeaders($buyerHeaders)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $listing->id,
            'quantity' => 4,
        ])->assertCreated()->json('data.items.0.id');

        // Another buyer does not see or mutate the first buyer's cart.
        $otherHeaders = $this->authHeaders($otherBuyer);
        $this->withHeaders($otherHeaders)->getJson('/api/buyer/cart')
            ->assertOk()
            ->assertJsonCount(0, 'data.items');

        $this->withHeaders($otherHeaders)->putJson("/api/buyer/cart/items/{$itemId}", ['quantity' => 1])
            ->assertNotFound();
        $this->withHeaders($otherHeaders)->deleteJson("/api/buyer/cart/items/{$itemId}")
            ->assertNotFound();

        $this->assertDatabaseHas('cart_items', ['id' => $itemId, 'quantity' => 4]);
    }

    public function test_cart_flags_unavailable_items_when_stock_drops_below_quantity(): void
    {
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'title' => 'Farm Fresh Mangoes',
            'price_per_unit' => 40,
            'available_quantity' => 20,
        ]);
        $buyer = $this->createBuyer();
        $headers = $this->authHeaders($buyer);

        $itemId = $this->withHeaders($headers)->postJson('/api/buyer/cart/items', [
            'produce_listing_id' => $listing->id,
            'quantity' => 10,
        ])->assertCreated()->json('data.items.0.id');

        $listing->update(['available_quantity' => 4]);

        $this->withHeaders($headers)->getJson('/api/buyer/cart')
            ->assertOk()
            ->assertJsonPath('data.items.0.is_available', false)
            ->assertJsonPath('data.summary.line_count', 1)
            ->assertJsonPath('data.summary.available_line_count', 0)
            ->assertJsonPath('data.summary.subtotal', 0)
            ->assertJsonPath('data.summary.has_unavailable_items', true);

        $message = $this->withHeaders($headers)->getJson('/api/buyer/cart')->json('data.items.0.availability_message');
        $this->assertStringContainsString('Only 4', $message);

        // Updating within the new stock marks the line available again.
        $this->withHeaders($headers)->putJson("/api/buyer/cart/items/{$itemId}", ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('data.items.0.is_available', true)
            ->assertJsonPath('data.summary.subtotal', 120)
            ->assertJsonPath('data.summary.has_unavailable_items', false);

        // A listing that leaves the marketplace is flagged accordingly.
        $listing->update(['status' => \App\Enums\ListingStatus::Pending]);
        $this->withHeaders($headers)->getJson('/api/buyer/cart')
            ->assertOk()
            ->assertJsonPath('data.items.0.is_available', false)
            ->assertJsonPath('data.summary.has_unavailable_items', true);
    }
}
