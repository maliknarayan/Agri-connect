<?php

namespace Tests\Feature\Admin;

use App\Enums\VerificationStatus;
use App\Models\ActivityLog;
use App\Models\FarmerProfile;
use App\Models\User;
use Tests\Support\FoundationTestCase;

class AdminManagementTest extends FoundationTestCase
{
    public function test_dashboard_returns_platform_statistics_and_monthly_registrations(): void
    {
        $admin = $this->createAdmin();
        $this->createFarmer();
        $this->createFarmer([], [], VerificationStatus::Pending);
        $this->createFarmer([], [], VerificationStatus::Rejected);
        $this->createBuyer();
        $this->userWithRole('equipment_owner');
        $this->userWithRole('buyer', ['is_active' => false, 'deactivated_at' => now()]);

        $response = $this->withHeaders($this->authHeaders($admin))
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.stats.total_users', 7)
            ->assertJsonPath('data.stats.total_farmers', 3)
            ->assertJsonPath('data.stats.total_buyers', 2)
            ->assertJsonPath('data.stats.total_equipment_owners', 1)
            ->assertJsonPath('data.stats.pending_farmers', 1)
            ->assertJsonPath('data.stats.approved_farmers', 1)
            ->assertJsonPath('data.stats.rejected_farmers', 1)
            ->assertJsonPath('data.stats.active_users', 6)
            ->assertJsonPath('data.stats.inactive_users', 1)
            ->assertJsonPath('data.stats.total_farms', 3);

        $this->assertCount(6, $response->json('data.monthly_registrations'));
        $this->assertSame(now()->format('M Y'), $response->json('data.monthly_registrations.5.label'));
        $this->assertSame(7, $response->json('data.monthly_registrations.5.count'));
        $this->assertNotEmpty($response->json('data.recent_registrations'));
        $this->assertArrayNotHasKey('password', $response->json('data.recent_registrations.0'));
    }

    public function test_users_list_supports_search_role_and_status_filters_with_pagination_meta(): void
    {
        $admin = $this->createAdmin();
        $this->createFarmer(['name' => 'Ramesh Patil', 'email' => 'ramesh@example.test']);
        $this->createFarmer(['name' => 'Rahul Deshmukh', 'email' => 'rahul@example.test', 'is_active' => false, 'deactivated_at' => now()]);
        $this->createBuyer(['name' => 'Priya Sharma', 'email' => 'priya@example.test']);
        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)->getJson('/api/admin/users?search=Ramesh')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'ramesh@example.test');

        $this->withHeaders($headers)->getJson('/api/admin/users?role=farmer')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->withHeaders($headers)->getJson('/api/admin/users?status=inactive')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'rahul@example.test')
            ->assertJsonPath('data.0.is_active', false);

        $paged = $this->withHeaders($headers)->getJson('/api/admin/users?per_page=5')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 4);

        $this->assertNotNull($paged->json('links.first'));
    }

    public function test_admin_can_deactivate_and_reactivate_a_user_with_audit_and_token_revocation(): void
    {
        $admin = $this->createAdmin();
        $buyer = $this->createBuyer(['password' => 'Buyer@12345']);
        $this->tokenFor($buyer);
        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)->putJson("/api/admin/users/{$buyer->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $buyer->refresh();
        $this->assertFalse($buyer->is_active);
        $this->assertNotNull($buyer->deactivated_at);
        $this->assertSame(0, $buyer->tokens()->count());
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.user_deactivated',
            'subject_id' => $buyer->id,
        ]);

        $this->postJson('/api/login', ['login' => $buyer->email, 'password' => 'Buyer@12345'])
            ->assertForbidden();

        $this->withHeaders($headers)->putJson("/api/admin/users/{$buyer->id}/status", ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $buyer->refresh();
        $this->assertTrue($buyer->is_active);
        $this->assertNull($buyer->deactivated_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.user_activated',
            'subject_id' => $buyer->id,
        ]);

        $this->postJson('/api/login', ['login' => $buyer->email, 'password' => 'Buyer@12345'])
            ->assertOk();
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $admin = $this->createAdmin();

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/users/{$admin->id}/status", ['is_active' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_status_update_validates_is_active_and_returns_404_for_missing_user(): void
    {
        $admin = $this->createAdmin();
        $buyer = $this->createBuyer();
        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)->putJson("/api/admin/users/{$buyer->id}/status", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');

        $this->withHeaders($headers)->putJson('/api/admin/users/999999/status', ['is_active' => false])
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'The requested resource was not found.');
    }

    public function test_pending_list_only_contains_pending_farmers(): void
    {
        $admin = $this->createAdmin();
        $pending = $this->createFarmer(['name' => 'Pending Farmer'], [], VerificationStatus::Pending);
        $this->createFarmer(['name' => 'Approved Farmer'], [], VerificationStatus::Approved);
        $this->createFarmer(['name' => 'Rejected Farmer'], [], VerificationStatus::Rejected);

        $this->withHeaders($this->authHeaders($admin))
            ->getJson('/api/admin/farmers/pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Pending Farmer')
            ->assertJsonPath('data.0.verification_status', 'pending')
            ->assertJsonPath('data.0.user_id', $pending->id);
    }

    public function test_farmers_list_filters_by_status_and_search(): void
    {
        $admin = $this->createAdmin();
        $this->createFarmer(['name' => 'Approved Farmer'], ['primary_crops' => ['Grapes']], VerificationStatus::Approved);
        $this->createFarmer(['name' => 'Rejected Farmer'], ['rejection_reason' => 'Incomplete documents'], VerificationStatus::Rejected);
        $this->createFarmer(['name' => 'Searchable Farmer'], [], VerificationStatus::Pending);
        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)->getJson('/api/admin/farmers?status=approved')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Approved Farmer');

        $this->withHeaders($headers)->getJson('/api/admin/farmers?status=rejected')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.rejection_reason', 'Incomplete documents');

        $this->withHeaders($headers)->getJson('/api/admin/farmers?status=pending&search=Searchable')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Searchable Farmer');
    }

    public function test_admin_can_approve_pending_farmer_and_cannot_approve_twice(): void
    {
        $admin = $this->createAdmin();
        $farmer = $this->createFarmer([], [], VerificationStatus::Pending);
        $profile = $farmer->farmerProfile;
        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)->putJson("/api/admin/farmers/{$profile->id}/approve")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.verification_status', 'approved')
            ->assertJsonPath('data.verified_at', fn ($value) => is_string($value) && $value !== '');

        $profile->refresh();
        $this->assertSame(VerificationStatus::Approved, $profile->verification_status);
        $this->assertSame($admin->id, $profile->verified_by);
        $this->assertNull($profile->rejection_reason);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.farmer_approved',
            'subject_id' => $profile->id,
        ]);

        $this->withHeaders($headers)->putJson("/api/admin/farmers/{$profile->id}/approve")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('verification_status');

        $this->assertSame(1, ActivityLog::query()->where('action', 'admin.farmer_approved')->count());
    }

    public function test_admin_can_approve_a_previously_rejected_farmer(): void
    {
        $admin = $this->createAdmin();
        $farmer = $this->createFarmer([], ['rejection_reason' => 'Blurry documents'], VerificationStatus::Rejected);
        $profile = $farmer->farmerProfile;

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/farmers/{$profile->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.verification_status', 'approved')
            ->assertJsonPath('data.rejection_reason', null);

        $this->assertNull($profile->fresh()->rejection_reason);
    }

    public function test_admin_can_reject_pending_farmer_with_reason(): void
    {
        $admin = $this->createAdmin();
        $farmer = $this->createFarmer([], [], VerificationStatus::Pending);
        $profile = $farmer->farmerProfile;
        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)->putJson("/api/admin/farmers/{$profile->id}/reject", ['reason' => 'no'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->withHeaders($headers)->putJson("/api/admin/farmers/{$profile->id}/reject", [
            'reason' => '  Land records do not match the farm address.  ',
        ])->assertOk()
            ->assertJsonPath('data.verification_status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Land records do not match the farm address.');

        $profile->refresh();
        $this->assertSame(VerificationStatus::Rejected, $profile->verification_status);
        $this->assertSame($admin->id, $profile->verified_by);
        $this->assertNull($profile->verified_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.farmer_rejected',
            'subject_id' => $profile->id,
        ]);

        // Rejected farmers disappear from the pending queue and public directory.
        $this->withHeaders($headers)->getJson('/api/admin/farmers/pending')->assertJsonCount(0, 'data');
        $this->getJson("/api/farmers/{$profile->id}")->assertNotFound();
    }

    public function test_only_pending_farmers_can_be_rejected(): void
    {
        $admin = $this->createAdmin();
        $approved = $this->createFarmer([], [], VerificationStatus::Approved);
        $rejected = $this->createFarmer([], ['rejection_reason' => 'Earlier rejection'], VerificationStatus::Rejected);
        $headers = $this->authHeaders($admin);

        foreach ([$approved->farmerProfile, $rejected->farmerProfile] as $profile) {
            $this->withHeaders($headers)
                ->putJson("/api/admin/farmers/{$profile->id}/reject", ['reason' => 'Trying to reject again'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('verification_status');
        }
    }

    public function test_activity_logs_are_listed_and_filterable(): void
    {
        $admin = $this->createAdmin();
        $farmer = $this->createFarmer(['name' => 'Ramesh Patil'], [], VerificationStatus::Pending);
        $this->withHeaders($this->authHeaders($farmer))->getJson('/api/farms')->assertOk();

        // Switch the request user from farmer back to admin in this test process.
        $this->app['auth']->forgetGuards();

        $this->withHeaders($this->authHeaders($admin))
            ->putJson("/api/admin/farmers/{$farmer->farmerProfile->id}/approve")
            ->assertOk();

        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)->getJson('/api/admin/activity-logs?action=admin.farmer_approved')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', 'admin.farmer_approved')
            ->assertJsonPath('data.0.user.email', $admin->email);

        $this->withHeaders($headers)->getJson('/api/admin/activity-logs?search=Ramesh')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $all = $this->withHeaders($headers)->getJson('/api/admin/activity-logs')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 1);

        $this->assertGreaterThanOrEqual(1, $all->json('meta.total'));
        $this->assertNotNull($all->json('links'));
    }

    public function test_activity_log_resource_does_not_expose_user_password(): void
    {
        $admin = $this->createAdmin();
        $log = ActivityLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'test.event',
            'description' => 'Something happened.',
        ]);

        $response = $this->withHeaders($this->authHeaders($admin))
            ->getJson('/api/admin/activity-logs?action=test.event')
            ->assertOk()
            ->assertJsonPath('data.0.id', $log->id);

        $this->assertStringNotContainsString('password', strtolower($response->getContent()));
    }
}
