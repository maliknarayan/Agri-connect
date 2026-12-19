<?php

namespace Tests\Feature\Admin;

use App\Enums\ListingStatus;
use App\Models\EquipmentCategory;
use App\Models\EquipmentListing;
use Tests\Support\FoundationTestCase;

class AdminEquipmentModerationTest extends FoundationTestCase
{
    public function test_admin_lists_equipment_with_status_search_category_filters_and_pagination(): void
    {
        $admin = $this->createAdmin();
        $owner = $this->createEquipmentOwner(['name' => 'Mahesh Shinde', 'email' => 'mahesh@example.test']);
        $profile = $owner->equipmentOwnerProfile;
        $tractor = EquipmentCategory::query()->where('slug', 'tractor')->firstOrFail();
        $harvester = EquipmentCategory::query()->where('slug', 'harvester')->firstOrFail();
        $rotavator = EquipmentCategory::query()->where('slug', 'rotavator')->firstOrFail();

        $pending = $this->createEquipmentListing($profile, [
            'title' => 'Pending Tractor',
            'equipment_category_id' => $tractor->id,
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $this->createEquipmentListing($profile, [
            'title' => 'Approved Harvester',
            'equipment_category_id' => $harvester->id,
            'brand' => 'Kubota',
            'model' => 'DC-70',
            'status' => ListingStatus::Approved,
        ]);
        $this->createEquipmentListing($profile, [
            'title' => 'Rejected Rotavator',
            'equipment_category_id' => $rotavator->id,
            'status' => ListingStatus::Rejected,
            'approved_at' => null,
            'rejected_at' => now(),
            'rejection_reason' => 'Ownership papers missing.',
        ]);

        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)->getJson('/api/admin/equipment')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Equipment listings loaded.')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id)
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.0.rejection_reason', null)
            ->assertJsonPath('data.0.equipment_owner_profile.business_name', 'Test Farm Equipment')
            ->assertJsonPath('data.0.equipment_owner_profile.user.name', 'Mahesh Shinde');

        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=approved')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Approved Harvester');

        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=rejected')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Rejected Rotavator')
            ->assertJsonPath('data.0.rejection_reason', 'Ownership papers missing.');

        // An unrecognised status applies no status filter.
        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=anything')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);

        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=all&search=Harvester')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Approved Harvester');

        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=all&search=Kubota')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Approved Harvester');

        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=all&search=DC-70')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Approved Harvester');

        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=all&search=Rotavator')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Rejected Rotavator');

        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=all&search=Test+Farm+Equipment')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);

        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=all&search=Mahesh')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);

        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=all&search=mahesh@example.test')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);

        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=all&category_id='.$harvester->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Approved Harvester');

        // Add three more listings so pagination can be exercised across two pages.
        foreach (['Extra Equipment One', 'Extra Equipment Two', 'Extra Equipment Three'] as $title) {
            $this->createEquipmentListing($profile, [
                'title' => $title,
                'equipment_category_id' => $tractor->id,
                'status' => ListingStatus::Pending,
                'approved_at' => null,
            ]);
        }

        // per_page is clamped to a minimum of 5 and a maximum of 50.
        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=all&per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 6)
            ->assertJsonPath('meta.last_page', 2);

        $this->withHeaders($headers)->getJson('/api/admin/equipment?status=all&per_page=5&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 6);
    }

    public function test_admin_can_approve_pending_equipment_and_it_becomes_public(): void
    {
        $admin = $this->createAdmin();
        $owner = $this->createEquipmentOwner();
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Mahindra 575 DI Tractor',
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);

        $this->getJson('/api/equipment')->assertOk()->assertJsonPath('meta.total', 0);

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/equipment/{$listing->id}/approve")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Mahindra 575 DI Tractor is now approved and live on the equipment marketplace.')
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.status_label', 'Approved')
            ->assertJsonPath('data.is_publicly_visible', true)
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.rejected_at', null);

        $listing->refresh();
        $this->assertSame(ListingStatus::Approved, $listing->status);
        $this->assertNotNull($listing->approved_at);
        $this->assertNull($listing->rejection_reason);
        $this->assertNull($listing->rejected_at);
        $this->assertSame($admin->id, $listing->reviewed_by);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.equipment_approved',
            'subject_id' => $listing->id,
        ]);

        $this->getJson('/api/equipment')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Mahindra 575 DI Tractor');

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/equipment/{$listing->id}/approve")
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.status.0', 'This equipment listing is already approved.');
    }

    public function test_admin_can_approve_previously_rejected_equipment_and_clear_review_fields(): void
    {
        $admin = $this->createAdmin();
        $owner = $this->createEquipmentOwner();
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'status' => ListingStatus::Rejected,
            'approved_at' => null,
            'rejected_at' => now(),
            'rejection_reason' => 'Blurry photos.',
        ]);

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/equipment/{$listing->id}/approve")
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

    public function test_approved_equipment_stays_hidden_until_owner_is_active_and_equipment_is_available(): void
    {
        $admin = $this->createAdmin();
        $owner = $this->createEquipmentOwner();
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Kubota DC-70 Harvester',
            'is_available' => false,
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $owner->update(['is_active' => false, 'deactivated_at' => now()]);

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/equipment/{$listing->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.is_publicly_visible', false)
            ->assertJsonPath(
                'message',
                "Kubota DC-70 Harvester is approved. It will appear on the equipment rental page once the owner's account is active and the equipment is marked available."
            );

        $this->getJson('/api/equipment')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson("/api/equipment/{$listing->id}")->assertNotFound();

        // Activating the owner and making the equipment available makes it live immediately.
        $owner->update(['is_active' => true, 'deactivated_at' => null]);
        $listing->update(['is_available' => true]);

        $this->getJson('/api/equipment')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/equipment/{$listing->id}")->assertOk();
    }

    public function test_admin_can_reject_pending_equipment_and_take_down_approved_equipment(): void
    {
        $admin = $this->createAdmin();
        $owner = $this->createEquipmentOwner();
        $pending = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Pending Rotavator',
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $approved = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Approved Sprayer',
        ]);
        $headers = $this->authHeaders($admin);

        $reason = 'Photographs do not show the actual machine being offered.';

        $this->withHeaders($headers)
            ->putJson("/api/admin/equipment/{$pending->id}/reject", ['reason' => $reason])
            ->assertOk()
            ->assertJsonPath('message', 'Equipment listing rejected.')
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
            'action' => 'admin.equipment_rejected',
            'subject_id' => $pending->id,
        ]);

        $this->withHeaders($headers)
            ->putJson("/api/admin/equipment/{$pending->id}/reject", ['reason' => $reason])
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'This equipment listing is already rejected.');

        // Taking down an approved listing hides it from the public catalog.
        $this->getJson("/api/equipment/{$approved->id}")->assertOk();

        $this->withHeaders($headers)
            ->putJson("/api/admin/equipment/{$approved->id}/reject", [
                'reason' => 'Ownership dispute received from another operator.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.approved_at', null)
            ->assertJsonPath('data.is_publicly_visible', false)
            ->assertJsonPath('data.rejection_reason', 'Ownership dispute received from another operator.');

        $approved->refresh();
        $this->assertNull($approved->approved_at);
        $this->assertNotNull($approved->rejected_at);
        $this->getJson("/api/equipment/{$approved->id}")->assertNotFound();
        $this->getJson('/api/equipment')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_rejection_reason_is_required_and_bounded(): void
    {
        $admin = $this->createAdmin();
        $owner = $this->createEquipmentOwner();
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)
            ->putJson("/api/admin/equipment/{$listing->id}/reject", ['reason' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->withHeaders($headers)
            ->putJson("/api/admin/equipment/{$listing->id}/reject", ['reason' => 'No'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->withHeaders($headers)
            ->putJson("/api/admin/equipment/{$listing->id}/reject", ['reason' => str_repeat('a', 501)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->assertSame(ListingStatus::Pending, $listing->fresh()->status);
    }

    public function test_equipment_moderation_endpoints_require_admin_permission(): void
    {
        $owner = $this->createEquipmentOwner();
        $farmer = $this->createFarmer();
        $buyer = $this->createBuyer();
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);

        $this->getJson('/api/admin/equipment')->assertUnauthorized();

        foreach ([$owner, $farmer, $buyer] as $user) {
            $headers = $this->authHeaders($user);
            $this->withHeaders($headers)->getJson('/api/admin/equipment')->assertForbidden();
            $this->withHeaders($headers)
                ->putJson("/api/admin/equipment/{$listing->id}/approve")
                ->assertForbidden();
            $this->withHeaders($headers)
                ->putJson("/api/admin/equipment/{$listing->id}/reject", ['reason' => 'Not allowed to reject.'])
                ->assertForbidden();
        }

        $this->assertSame(ListingStatus::Pending, $listing->fresh()->status);

        $this->withHeaders($this->authHeaders($this->createAdmin()))
            ->putJson('/api/admin/equipment/999999/approve')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_dashboard_includes_equipment_listing_counts(): void
    {
        $admin = $this->createAdmin();
        $owner = $this->createEquipmentOwner();
        $profile = $owner->equipmentOwnerProfile;

        $this->createEquipmentListing($profile, [
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $this->createEquipmentListing($profile, ['title' => 'Approved Listing']);
        $this->createEquipmentListing($profile, [
            'title' => 'Rejected Listing',
            'status' => ListingStatus::Rejected,
            'approved_at' => null,
            'rejected_at' => now(),
            'rejection_reason' => 'Incomplete details.',
        ]);

        $this->withHeaders($this->authHeaders($admin))
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.stats.pending_equipment_listings', 1)
            ->assertJsonPath('data.stats.approved_equipment_listings', 1)
            ->assertJsonPath('data.stats.rejected_equipment_listings', 1)
            ->assertJsonPath('data.stats.total_equipment_listings', 3);

        $this->assertSame(3, EquipmentListing::query()->count());
    }
}
