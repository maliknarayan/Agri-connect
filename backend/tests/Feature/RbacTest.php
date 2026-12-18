<?php

namespace Tests\Feature;

use App\Models\Role;
use Tests\Support\FoundationTestCase;

class RbacTest extends FoundationTestCase
{
    public function test_guest_is_rejected_with_consistent_401_on_protected_endpoints(): void
    {
        foreach (['/api/user', '/api/profile', '/api/farms', '/api/admin/dashboard', '/api/admin/users'] as $uri) {
            $this->getJson($uri)
                ->assertUnauthorized()
                ->assertJsonPath('success', false)
                ->assertJsonStructure(['success', 'message']);
        }

        $this->postJson('/api/logout')->assertUnauthorized()->assertJsonPath('success', false);
    }

    public function test_buyer_cannot_access_farmer_areas(): void
    {
        $buyer = $this->createBuyer();
        $headers = $this->authHeaders($buyer);

        $this->withHeaders($headers)->getJson('/api/farms')
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'You do not have permission to access this area.');

        $this->withHeaders($headers)->postJson('/api/farms', [])->assertForbidden();

        $this->withHeaders($headers)->putJson('/api/farmer/profile', [])
            ->assertForbidden();
    }

    public function test_farmer_cannot_access_buyer_profile_or_admin_area(): void
    {
        $farmer = $this->createFarmer();
        $headers = $this->authHeaders($farmer);

        $this->withHeaders($headers)->putJson('/api/buyer/profile', [])->assertForbidden();
        $this->withHeaders($headers)->getJson('/api/admin/dashboard')
            ->assertForbidden()
            ->assertJsonPath('success', false);
        $this->withHeaders($headers)->getJson('/api/admin/users')->assertForbidden();
        $this->withHeaders($headers)->getJson('/api/admin/activity-logs')->assertForbidden();
    }

    public function test_farmer_and_buyer_can_reach_their_own_protected_areas(): void
    {
        $farmer = $this->createFarmer();
        $buyer = $this->createBuyer();

        $this->withHeaders($this->authHeaders($farmer))->getJson('/api/farms')->assertOk();

        // Sanctum caches the resolved guard user within one PHP process.
        $this->app['auth']->forgetGuards();

        $this->withHeaders($this->authHeaders($buyer))->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.id', $buyer->id);
    }

    public function test_super_admin_can_access_all_admin_endpoints_through_permissions(): void
    {
        $admin = $this->createAdmin();
        $headers = $this->authHeaders($admin);

        $this->withHeaders($headers)->getJson('/api/admin/dashboard')->assertOk();
        $this->withHeaders($headers)->getJson('/api/admin/users')->assertOk();
        $this->withHeaders($headers)->getJson('/api/admin/roles')->assertOk();
        $this->withHeaders($headers)->getJson('/api/admin/farmers')->assertOk();
        $this->withHeaders($headers)->getJson('/api/admin/activity-logs')->assertOk();
    }

    public function test_permission_is_required_and_not_only_role_assignment(): void
    {
        // A user holding a custom role with an admin-like name but no permission
        // is still denied admin endpoints.
        $user = $this->userWithRole('farmer');
        $role = Role::query()->create([
            'name' => 'support',
            'display_name' => 'Support',
            'description' => 'Custom role without permissions.',
        ]);
        $user->roles()->attach($role);

        $this->withHeaders($this->authHeaders($user))->getJson('/api/admin/users')
            ->assertForbidden()
            ->assertJsonPath('message', 'You do not have permission to perform this action.');
    }

    public function test_user_with_multiple_roles_keeps_access_to_each_role_area(): void
    {
        $user = $this->createFarmer();
        $buyerRole = Role::query()->where('name', 'buyer')->firstOrFail();
        $user->roles()->attach($buyerRole);
        $user->buyerProfile()->create([
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
            'buyer_type' => 'household',
        ]);

        $headers = $this->authHeaders($user);

        $this->withHeaders($headers)->getJson('/api/farms')->assertOk();
        $this->withHeaders($headers)->getJson('/api/profile')
            ->assertOk()
            ->assertJsonFragment(['name' => 'farmer'])
            ->assertJsonFragment(['name' => 'buyer']);
    }

    public function test_unknown_api_endpoint_returns_json_404(): void
    {
        $this->getJson('/api/does-not-exist')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'The requested endpoint was not found.');
    }
}
