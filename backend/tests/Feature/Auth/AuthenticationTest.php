<?php

namespace Tests\Feature\Auth;

use App\Models\ActivityLog;
use App\Models\User;
use Tests\Support\FoundationTestCase;

class AuthenticationTest extends FoundationTestCase
{
    public function test_user_can_login_with_email_and_receive_token_and_role_permissions(): void
    {
        $farmer = $this->createFarmer([
            'email' => 'farmer.login@example.test',
            'password' => 'Farmer@12345',
        ]);

        $response = $this->postJson('/api/login', [
            'login' => 'FARMER.LOGIN@example.test',
            'password' => 'Farmer@12345',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $farmer->id)
            ->assertJsonPath('data.user.roles.0.name', 'farmer')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password');

        $this->assertContains('farms.manage', $response->json('data.user.permissions'));
        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_user_can_login_with_mobile_number(): void
    {
        $buyer = $this->createBuyer([
            'email' => 'buyer.mobile@example.test',
            'mobile_number' => '9812345670',
            'password' => 'Buyer@12345',
        ]);

        $this->postJson('/api/login', [
            'login' => '+91 98123 45670',
            'password' => 'Buyer@12345',
        ])->assertOk()
            ->assertJsonPath('data.user.id', $buyer->id)
            ->assertJsonPath('data.user.roles.0.name', 'buyer');
    }

    public function test_admin_can_login_and_admin_login_is_audited(): void
    {
        $admin = $this->createAdmin(['password' => 'Admin@12345']);

        $response = $this->postJson('/api/login', [
            'login' => $admin->email,
            'password' => 'Admin@12345',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.roles.0.name', 'super_admin');

        $this->assertContains('farmers.review', $response->json('data.user.permissions'));
        $this->assertContains('users.manage', $response->json('data.user.permissions'));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.login',
        ]);
    }

    public function test_login_fails_with_wrong_credentials_without_issuing_token(): void
    {
        $this->createBuyer([
            'email' => 'buyer.wrong@example.test',
            'password' => 'Buyer@12345',
        ]);

        $this->postJson('/api/login', [
            'login' => 'buyer.wrong@example.test',
            'password' => 'Wrong@12345',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('login')
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_deactivated_account_cannot_login(): void
    {
        $this->createBuyer([
            'email' => 'inactive@example.test',
            'password' => 'Buyer@12345',
            'is_active' => false,
            'deactivated_at' => now(),
        ]);

        $this->postJson('/api/login', [
            'login' => 'inactive@example.test',
            'password' => 'Buyer@12345',
        ])->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Your account has been deactivated. Please contact the AgriConnect administrator.');
    }

    public function test_authenticated_user_endpoint_requires_token_and_returns_profile(): void
    {
        $buyer = $this->createBuyer();

        $this->getJson('/api/user')->assertUnauthorized()
            ->assertJsonPath('success', false);

        $this->withHeaders($this->authHeaders($buyer))
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $buyer->id)
            ->assertJsonPath('data.buyer_profile.location.district', 'Pune');
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $buyer = $this->createBuyer();
        $tokenA = $this->tokenFor($buyer);
        $tokenB = $this->tokenFor($buyer);

        $this->withToken($tokenA)->postJson('/api/logout')->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withToken($tokenA)->getJson('/api/user')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenB)->getJson('/api/user')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_inactive_user_with_an_existing_token_is_blocked_by_active_middleware(): void
    {
        $buyer = $this->createBuyer();
        $token = $this->tokenFor($buyer);
        $buyer->update(['is_active' => false, 'deactivated_at' => now()]);

        $this->withToken($token)->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->postJson('/api/login', [
                'login' => 'nobody@example.test',
                'password' => 'Wrong@12345',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/login', [
            'login' => 'nobody@example.test',
            'password' => 'Wrong@12345',
        ])->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['message', 'retry_after']);
    }

    public function test_seeded_super_admin_can_log_in_with_documented_password(): void
    {
        // Uses only the admin seeder so this test verifies the documented account.
        $this->seed(\Database\Seeders\AdminUserSeeder::class);

        $this->postJson('/api/login', [
            'login' => 'admin@agriconnect.test',
            'password' => 'Admin@12345',
        ])->assertOk()
            ->assertJsonPath('data.user.roles.0.name', 'super_admin')
            ->assertJsonPath('data.user.is_active', true);

        $this->assertTrue(User::query()->where('email', 'admin@agriconnect.test')->exists());
        $this->assertSame(1, ActivityLog::query()->where('action', 'admin.login')->count());
    }
}
