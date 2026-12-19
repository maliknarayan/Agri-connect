<?php

namespace Tests\Feature\Admin;

use App\Enums\ListingStatus;
use App\Enums\VerificationStatus;
use App\Models\ProductCategory;
use App\Models\ProduceListing;
use Tests\Support\FoundationTestCase;

class AdminProduceModerationTest extends FoundationTestCase
{
    public function test_admin_lists_listings_with_status_search_category_filters_and_pagination(): void
    {
        $admin = $this->createAdmin();
        $farmer = $this->createFarmer(['name' => 'Ramesh Patil']);
        $profile = $farmer->farmerProfile;
        $vegetables = ProductCategory::query()->where('slug', 'vegetables')->firstOrFail();
        $fruits = ProductCategory::query()->where('slug', 'fruits')->firstOrFail();
        $dairy = ProductCategory::query()->where('slug', 'dairy-farm')->firstOrFail();

        $pending = $this->createProduceListing($profile, null, [
            'title' => 'Pending Tomatoes',
            'product_category_id' => $vegetables->id,
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $this->createProduceListing($profile, null, [
            'title' => 'Approved Bananas',
            'product_category_id' => $fruits->id,
            'status' => ListingStatus::Approved,
        ]);
        $this->createProduceListing($profile, null, [
            'title' => 'Rejected Milk',
            'product_category_id' => $dairy->id,
            'status' => ListingStatus::Rejected,
            'approved_at' => null,
            'rejected_at' => now(),
            'rejection_reason' => 'FSSAI licence number missing.',
        ]);

        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)->getJson('/api/admin/produce')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id)
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.0.rejection_reason', null)
            ->assertJsonPath('data.0.farmer_profile.user.name', 'Ramesh Patil');

        $this->withHeaders($headers)->getJson('/api/admin/produce?status=approved')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Approved Bananas');

        $this->withHeaders($headers)->getJson('/api/admin/produce?status=rejected')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Rejected Milk')
            ->assertJsonPath('data.0.rejection_reason', 'FSSAI licence number missing.');

        // An unrecognised status applies no status filter.
        $this->withHeaders($headers)->getJson('/api/admin/produce?status=anything')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);

        $this->withHeaders($headers)->getJson('/api/admin/produce?status=all&search=Banana')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Approved Bananas');

        $this->withHeaders($headers)->getJson('/api/admin/produce?status=all&search=Ramesh')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);

        $this->withHeaders($headers)->getJson('/api/admin/produce?status=all&search=Test Farm')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);

        $this->withHeaders($headers)->getJson('/api/admin/produce?status=all&category_id='.$fruits->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Approved Bananas');

        // Add three more listings so pagination can be exercised across two pages.
        foreach (['Extra Listing One', 'Extra Listing Two', 'Extra Listing Three'] as $title) {
            $this->createProduceListing($profile, null, [
                'title' => $title,
                'product_category_id' => $vegetables->id,
                'status' => ListingStatus::Pending,
                'approved_at' => null,
            ]);
        }

        // per_page is clamped to a minimum of 5 and a maximum of 50.
        $this->withHeaders($headers)->getJson('/api/admin/produce?status=all&per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 6)
            ->assertJsonPath('meta.last_page', 2);

        $this->withHeaders($headers)->getJson('/api/admin/produce?status=all&per_page=5&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 6);
    }

    public function test_admin_can_approve_a_pending_listing_and_it_becomes_public(): void
    {
        $admin = $this->createAdmin();
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'title' => 'Fresh Spinach',
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);

        $this->getJson('/api/produce')->assertOk()->assertJsonPath('meta.total', 0);

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/produce/{$listing->id}/approve")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Fresh Spinach is now approved and live on the marketplace.')
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.status_label', 'Approved')
            ->assertJsonPath('data.is_publicly_visible', true)
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.rejected_at', null);

        $listing->refresh();
        $this->assertSame(ListingStatus::Approved, $listing->status);
        $this->assertNotNull($listing->approved_at);
        $this->assertNull($listing->rejection_reason);
        $this->assertSame($admin->id, $listing->reviewed_by);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.produce_approved',
            'subject_id' => $listing->id,
        ]);

        $this->getJson('/api/produce')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Fresh Spinach');

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/produce/{$listing->id}/approve")
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors('status');
    }

    public function test_admin_can_approve_a_previously_rejected_listing_and_clear_review_fields(): void
    {
        $admin = $this->createAdmin();
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'status' => ListingStatus::Rejected,
            'approved_at' => null,
            'rejected_at' => now(),
            'rejection_reason' => 'Blurry photos.',
        ]);

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/produce/{$listing->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.rejected_at', null);

        $listing->refresh();
        $this->assertNull($listing->rejection_reason);
        $this->assertNull($listing->rejected_at);
        $this->assertNotNull($listing->approved_at);
        $this->assertSame($admin->id, $listing->reviewed_by);
    }

    public function test_approved_listing_stays_hidden_until_farmer_is_verified_and_stock_is_available(): void
    {
        $admin = $this->createAdmin();
        $pendingFarmer = $this->createFarmer([], [], VerificationStatus::Pending);
        $approvedFarmer = $this->createFarmer();

        $unverifiedListing = $this->createProduceListing($pendingFarmer->farmerProfile, null, [
            'title' => 'Unverified Farmer Produce',
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $outOfStockListing = $this->createProduceListing($approvedFarmer->farmerProfile, null, [
            'title' => 'Out of Stock Produce',
            'available_quantity' => 0,
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/produce/{$unverifiedListing->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.is_publicly_visible', false)
            ->assertJsonPath(
                'message',
                'Unverified Farmer Produce is approved. It will appear on the marketplace once the farmer is verified and stock is available.'
            );

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/produce/{$outOfStockListing->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.is_publicly_visible', false);

        $this->getJson('/api/produce')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson("/api/produce/{$unverifiedListing->id}")->assertNotFound();

        // Verify the farmer and restock: both listings go live immediately.
        $pendingFarmer->farmerProfile->update([
            'verification_status' => VerificationStatus::Approved,
            'verified_at' => now(),
        ]);
        $outOfStockListing->update(['available_quantity' => 10]);

        $this->getJson('/api/produce')->assertOk()->assertJsonPath('meta.total', 2);
    }

    public function test_admin_can_reject_pending_listings_and_take_down_approved_listings(): void
    {
        $admin = $this->createAdmin();
        $farmer = $this->createFarmer();
        $pending = $this->createProduceListing($farmer->farmerProfile, null, [
            'title' => 'Pending Okra',
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $approved = $this->createProduceListing($farmer->farmerProfile, null, ['title' => 'Approved Brinjal']);
        $headers = $this->authHeaders($admin);

        $reason = 'Photographs do not match the produce described.';

        $this->withHeaders($headers)
            ->putJson("/api/admin/produce/{$pending->id}/reject", ['reason' => $reason])
            ->assertOk()
            ->assertJsonPath('message', 'Produce listing rejected.')
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.status_label', 'Rejected')
            ->assertJsonPath('data.rejection_reason', $reason)
            ->assertJsonPath('data.approved_at', null)
            ->assertJsonPath('data.is_publicly_visible', false);

        $pending->refresh();
        $this->assertNotNull($pending->rejected_at);
        $this->assertNull($pending->approved_at);
        $this->assertSame($admin->id, $pending->reviewed_by);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.produce_rejected',
            'subject_id' => $pending->id,
        ]);

        $this->withHeaders($headers)
            ->putJson("/api/admin/produce/{$pending->id}/reject", ['reason' => $reason])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        // Taking down an approved listing hides it from the public marketplace.
        $this->getJson("/api/produce/{$approved->id}")->assertOk();

        $this->withHeaders($headers)
            ->putJson("/api/admin/produce/{$approved->id}/reject", ['reason' => 'Customer quality complaint under review.'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.approved_at', null)
            ->assertJsonPath('data.is_publicly_visible', false);

        $approved->refresh();
        $this->assertNull($approved->approved_at);
        $this->assertNotNull($approved->rejected_at);
        $this->getJson("/api/produce/{$approved->id}")->assertNotFound();
        $this->getJson('/api/produce')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_rejection_reason_is_required_and_bounded(): void
    {
        $admin = $this->createAdmin();
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)
            ->putJson("/api/admin/produce/{$listing->id}/reject", ['reason' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->withHeaders($headers)
            ->putJson("/api/admin/produce/{$listing->id}/reject", ['reason' => 'No'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->withHeaders($headers)
            ->putJson("/api/admin/produce/{$listing->id}/reject", ['reason' => str_repeat('a', 501)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->assertSame(ListingStatus::Pending, $listing->fresh()->status);
    }

    public function test_produce_moderation_endpoints_require_admin_permission(): void
    {
        $farmer = $this->createFarmer();
        $buyer = $this->createBuyer();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);

        $this->getJson('/api/admin/produce')->assertUnauthorized();

        foreach ([$farmer, $buyer] as $user) {
            $headers = $this->authHeaders($user);
            $this->withHeaders($headers)->getJson('/api/admin/produce')->assertForbidden();
            $this->withHeaders($headers)
                ->putJson("/api/admin/produce/{$listing->id}/approve")
                ->assertForbidden();
            $this->withHeaders($headers)
                ->putJson("/api/admin/produce/{$listing->id}/reject", ['reason' => 'Not allowed to reject.'])
                ->assertForbidden();
        }

        $this->assertSame(ListingStatus::Pending, $listing->fresh()->status);

        $this->withHeaders($this->authHeaders($this->createAdmin()))
            ->putJson('/api/admin/produce/999999/approve')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_dashboard_includes_produce_listing_counts(): void
    {
        $admin = $this->createAdmin();
        $farmer = $this->createFarmer();
        $profile = $farmer->farmerProfile;

        $this->createProduceListing($profile, null, [
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $this->createProduceListing($profile, null, ['title' => 'Approved Listing']);
        $this->createProduceListing($profile, null, [
            'title' => 'Rejected Listing',
            'status' => ListingStatus::Rejected,
            'approved_at' => null,
            'rejected_at' => now(),
            'rejection_reason' => 'Incomplete details.',
        ]);

        $this->withHeaders($this->authHeaders($admin))
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.pending_produce_listings', 1)
            ->assertJsonPath('data.stats.approved_produce_listings', 1)
            ->assertJsonPath('data.stats.rejected_produce_listings', 1)
            ->assertJsonPath('data.stats.total_produce_listings', 3);

        $this->assertSame(3, ProduceListing::query()->count());
    }
}
