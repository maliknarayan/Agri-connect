<?php

namespace Tests\Feature\Auth;

use App\Models\ActivityLog;
use App\Models\Farm;
use App\Models\FarmerProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Support\FoundationTestCase;

class RegistrationTest extends FoundationTestCase
{
    public function test_farmer_can_register_with_first_farm(): void
    {
        $response = $this->postJson('/api/register', $this->farmerPayload());

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'kisan@example.test')
            ->assertJsonPath('data.user.roles.0.name', 'farmer')
            ->assertJsonPath('data.user.farmer_profile.verification_status', 'pending')
            ->assertJsonPath('data.user.farmer_profile.farms.0.farm_name', 'Kisan Organic Farm')
            ->assertJsonPath('data.user.farmer_profile.farms.0.is_primary', true)
            ->assertJsonPath('data.user.farmer_profile.farms.0.total_land_area', 4.5)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.farmer_profile.user.password');

        $this->assertNotEmpty($response->json('data.token'));

        $user = User::query()->where('email', 'kisan@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('Farmer@12345', $user->password));
        $this->assertTrue($user->hasRole('farmer'));
        $this->assertTrue($user->is_active);
        $this->assertSame('pending', $user->farmerProfile->verification_status->value);
        $this->assertSame(1, Farm::query()->where('farmer_profile_id', $user->farmerProfile->id)->count());
        $this->assertTrue(ActivityLog::query()->where('action', 'farmer.registered')->where('user_id', $user->id)->exists());
    }

    public function test_buyer_can_register(): void
    {
        $response = $this->postJson('/api/register', $this->buyerPayload());

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.roles.0.name', 'buyer')
            ->assertJsonPath('data.user.buyer_profile.buyer_type', 'household')
            ->assertJsonPath('data.user.buyer_profile.location.district', 'Pune')
            ->assertJsonPath('data.user.farmer_profile', null);

        $user = User::query()->where('email', 'buyer.customer@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('buyer'));
        $this->assertNotNull($user->buyerProfile);
        $this->assertNull($user->farmerProfile);
    }

    public function test_registration_cannot_assign_admin_roles(): void
    {
        foreach (['super_admin', 'admin'] as $role) {
            $this->postJson('/api/register', $this->buyerPayload(['role' => $role]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('role');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_equipment_owner_can_register_with_business_profile(): void
    {
        $response = $this->postJson('/api/register', $this->equipmentOwnerPayload([
            'contact_number' => '+91 98123 45672',
        ]));

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Equipment owner account created successfully. Add your equipment to start receiving rental requests.')
            ->assertJsonPath('data.user.email', 'owner@example.test')
            ->assertJsonPath('data.user.roles.0.name', 'equipment_owner')
            ->assertJsonPath('data.user.permissions.0', 'equipment.manage')
            ->assertJsonPath('data.user.equipment_owner_profile.business_name', 'Shinde Krishi Seva')
            ->assertJsonPath('data.user.equipment_owner_profile.contact_number', '9812345672')
            ->assertJsonPath('data.user.equipment_owner_profile.location.district', 'Pune')
            ->assertJsonPath('data.user.farmer_profile', null)
            ->assertJsonPath('data.user.buyer_profile', null)
            ->assertJsonMissingPath('data.user.password');

        $user = User::query()->where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('equipment_owner'));
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->equipmentOwnerProfile);
        $this->assertTrue(ActivityLog::query()->where('action', 'equipment_owner.registered')->where('user_id', $user->id)->exists());
    }

    public function test_equipment_owner_registration_requires_business_fields(): void
    {
        $this->postJson('/api/register', $this->equipmentOwnerPayload([
            'business_name' => '',
            'contact_number' => '12345',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['business_name', 'contact_number']);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('equipment_owner_profiles', 0);
    }

    public function test_registration_rejects_inconsistent_location_hierarchy(): void
    {
        // District does not belong to the selected state.
        $otherState = \App\Models\State::query()->create(['name' => 'Gujarat', 'code' => 'GJ', 'is_active' => true]);

        $this->postJson('/api/register', $this->farmerPayload([
            'state_id' => $otherState->id,
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('district_id')
            ->assertJsonPath('success', false);

        // Taluka does not belong to the selected district.
        $this->postJson('/api/register', $this->farmerPayload([
            'district_id' => $this->nashik['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('taluka_id');

        // Village does not belong to the selected taluka.
        $this->postJson('/api/register', $this->farmerPayload([
            'village_id' => $this->nashik['village_id'],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('village_id');

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('farmer_profiles', 0);
        $this->assertDatabaseCount('farms', 0);
    }

    public function test_registration_rejects_duplicate_email_and_mobile_number(): void
    {
        $this->createBuyer(['email' => 'existing@example.test', 'mobile_number' => '9811111111']);

        $this->postJson('/api/register', $this->farmerPayload([
            'email' => 'existing@example.test',
            'mobile_number' => '9811111111',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'mobile_number']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_rejects_weak_passwords_missing_terms_and_farmer_only_fields(): void
    {
        $this->postJson('/api/register', $this->farmerPayload([
            'password' => 'short',
            'password_confirmation' => 'short',
            'terms' => false,
            'farm_name' => '',
            'primary_crops' => [],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['password', 'terms', 'farm_name', 'primary_crops']);

        $this->postJson('/api/register', $this->buyerPayload([
            'password' => 'onlyletters',
            'password_confirmation' => 'onlyletters',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_mobile_number_is_normalized_before_saving(): void
    {
        $this->postJson('/api/register', $this->farmerPayload([
            'mobile_number' => '+91 98765 43210',
        ]))->assertCreated()
            ->assertJsonPath('data.user.mobile_number', '9876543210');

        $this->assertDatabaseHas('users', ['mobile_number' => '9876543210']);
    }

    public function test_farmer_registration_is_atomic(): void
    {
        $rolePermissionCount = \Illuminate\Support\Facades\DB::table('role_permissions')->count();

        $this->postJson('/api/register', $this->farmerPayload([
            'farm_name' => '',
        ]))->assertUnprocessable();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('farmer_profiles', 0);
        $this->assertDatabaseCount('farms', 0);
        $this->assertDatabaseCount('role_permissions', $rolePermissionCount);
    }
}
