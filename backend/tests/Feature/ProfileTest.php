<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FoundationTestCase;

class ProfileTest extends FoundationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_profile_endpoint_returns_authenticated_user_with_relations(): void
    {
        $farmer = $this->createFarmer(['email' => 'profile.farmer@example.test']);

        $this->withHeaders($this->authHeaders($farmer))
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'profile.farmer@example.test')
            ->assertJsonPath('data.roles.0.name', 'farmer')
            ->assertJsonPath('data.farmer_profile.user_id', $farmer->id)
            ->assertJsonPath('data.farmer_profile.farms.0.farm_name', 'Test Farm')
            ->assertJsonPath('data.farmer_profile.user_id', $farmer->id)
            ->assertJsonMissingPath('data.password');
    }

    public function test_user_can_update_account_name_and_mobile_number(): void
    {
        $buyer = $this->createBuyer(['mobile_number' => '9811111111']);
        $other = $this->createBuyer(['mobile_number' => '9822222222']);

        $this->withHeaders($this->authHeaders($buyer))
            ->putJson('/api/profile', [
                'name' => '  Priya Updated  ',
                'mobile_number' => '+91 98765 43210',
            ])->assertOk()
            ->assertJsonPath('data.name', 'Priya Updated')
            ->assertJsonPath('data.mobile_number', '9876543210');

        $this->assertDatabaseHas('users', ['id' => $buyer->id, 'name' => 'Priya Updated', 'mobile_number' => '9876543210']);

        // Duplicate mobile number of another account is rejected.
        $this->withHeaders($this->authHeaders($buyer))
            ->putJson('/api/profile', [
                'name' => 'Priya Updated',
                'mobile_number' => $other->mobile_number,
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('mobile_number');

        // Invalid mobile number is rejected.
        $this->withHeaders($this->authHeaders($buyer))
            ->putJson('/api/profile', [
                'name' => 'Priya Updated',
                'mobile_number' => '12345',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('mobile_number');
    }

    public function test_user_can_upload_replace_and_remove_avatar(): void
    {
        $buyer = $this->createBuyer();
        $headers = ['Accept' => 'application/json'];

        $response = $this->withHeaders($this->authHeaders($buyer) + $headers)
            ->post('/api/profile', [
                '_method' => 'PUT',
                'name' => $buyer->name,
                'mobile_number' => $buyer->mobile_number,
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
            ])->assertOk();

        $firstPath = $buyer->fresh()->avatar_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);
        $this->assertStringContainsString('/storage/'.$firstPath, $response->json('data.avatar_url'));

        // Replacing deletes the previous file.
        $this->withHeaders($this->authHeaders($buyer) + $headers)
            ->post('/api/profile', [
                '_method' => 'PUT',
                'name' => $buyer->name,
                'mobile_number' => $buyer->mobile_number,
                'avatar' => UploadedFile::fake()->image('avatar-2.png', 400, 400),
            ])->assertOk();

        $secondPath = $buyer->fresh()->avatar_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Removing clears the avatar and deletes the file.
        $this->withHeaders($this->authHeaders($buyer) + $headers)
            ->post('/api/profile', [
                '_method' => 'PUT',
                'name' => $buyer->name,
                'mobile_number' => $buyer->mobile_number,
                'remove_avatar' => true,
            ])->assertOk()
            ->assertJsonPath('data.avatar_url', null);

        $this->assertNull($buyer->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_avatar_upload_validates_type_and_size(): void
    {
        $buyer = $this->createBuyer();
        $headers = ['Accept' => 'application/json'];

        $this->withHeaders($this->authHeaders($buyer) + $headers)
            ->post('/api/profile', [
                '_method' => 'PUT',
                'name' => $buyer->name,
                'mobile_number' => $buyer->mobile_number,
                'avatar' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('avatar');

        $this->withHeaders($this->authHeaders($buyer) + $headers)
            ->post('/api/profile', [
                '_method' => 'PUT',
                'name' => $buyer->name,
                'mobile_number' => $buyer->mobile_number,
                'avatar' => UploadedFile::fake()->image('huge.jpg')->size(3000),
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('avatar');
    }

    public function test_user_can_change_password_and_other_tokens_are_signed_out(): void
    {
        $buyer = $this->createBuyer(['password' => 'OldPass@12345']);
        $currentToken = $this->tokenFor($buyer);
        $otherToken = $this->tokenFor($buyer);
        $headers = ['Authorization' => 'Bearer '.$currentToken];

        $this->withHeaders($headers)->putJson('/api/profile/password', [
            'current_password' => 'WrongPass@12345',
            'password' => 'NewPass@12345',
            'password_confirmation' => 'NewPass@12345',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->withHeaders($headers)->putJson('/api/profile/password', [
            'current_password' => 'OldPass@12345',
            'password' => 'NewPass@12345',
            'password_confirmation' => 'NewPass@12345',
        ])->assertOk()
            ->assertJsonPath('success', true);

        $buyer->refresh();
        $this->assertTrue(Hash::check('NewPass@12345', $buyer->password));
        $this->assertSame(1, $buyer->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/user')->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->withToken($currentToken)->getJson('/api/user')->assertOk();

        $this->postJson('/api/login', ['login' => $buyer->email, 'password' => 'OldPass@12345'])
            ->assertUnprocessable();
        $this->postJson('/api/login', ['login' => $buyer->email, 'password' => 'NewPass@12345'])
            ->assertOk();
    }

    public function test_password_change_requires_confirmation_and_a_different_strong_password(): void
    {
        $buyer = $this->createBuyer(['password' => 'OldPass@12345']);

        $this->withHeaders($this->authHeaders($buyer))->putJson('/api/profile/password', [
            'current_password' => 'OldPass@12345',
            'password' => 'OldPass@12345',
            'password_confirmation' => 'OldPass@12345',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->withHeaders($this->authHeaders($buyer))->putJson('/api/profile/password', [
            'current_password' => 'OldPass@12345',
            'password' => 'weak',
            'password_confirmation' => 'mismatch',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_farmer_can_update_farmer_profile_and_verification_status_is_preserved(): void
    {
        $farmer = $this->createFarmer();

        $this->withHeaders($this->authHeaders($farmer))
            ->putJson('/api/farmer/profile', [
                'state_id' => $this->nashik['state_id'],
                'district_id' => $this->nashik['district_id'],
                'taluka_id' => $this->nashik['taluka_id'],
                'village_id' => $this->nashik['village_id'],
                'address' => 'Dindori, Nashik',
                'farming_type' => 'natural',
                'primary_crops' => ['Grapes', 'Onion'],
                'verification_status' => 'rejected',
            ])->assertOk()
            ->assertJsonPath('data.farmer_profile.farming_type', 'natural')
            ->assertJsonPath('data.farmer_profile.primary_crops', ['Grapes', 'Onion'])
            ->assertJsonPath('data.farmer_profile.location.district', 'Nashik')
            ->assertJsonPath('data.farmer_profile.verification_status', 'approved');

        $profile = $farmer->farmerProfile->fresh();
        $this->assertSame('Dindori, Nashik', $profile->address);
        $this->assertSame('approved', $profile->verification_status->value);
    }

    public function test_farmer_profile_update_validates_hierarchy_and_crops(): void
    {
        $farmer = $this->createFarmer();
        $headers = $this->authHeaders($farmer);

        // District/taluka mismatch and duplicate crops.
        $this->withHeaders($headers)
            ->putJson('/api/farmer/profile', [
                'state_id' => $this->pune['state_id'],
                'district_id' => $this->nashik['district_id'],
                'taluka_id' => $this->pune['taluka_id'],
                'village_id' => $this->pune['village_id'],
                'farming_type' => 'organic',
                'primary_crops' => ['Banana', 'Banana'],
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['taluka_id', 'primary_crops.0', 'primary_crops.1']);

        // District does not belong to the state.
        $otherState = \App\Models\State::query()->create(['name' => 'Gujarat', 'code' => 'GJ', 'is_active' => true]);

        $this->withHeaders($headers)
            ->putJson('/api/farmer/profile', [
                'state_id' => $otherState->id,
                'district_id' => $this->pune['district_id'],
                'taluka_id' => $this->pune['taluka_id'],
                'village_id' => $this->pune['village_id'],
                'farming_type' => 'organic',
                'primary_crops' => ['Banana'],
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('district_id');
    }

    public function test_buyer_can_update_buyer_profile(): void
    {
        $buyer = $this->createBuyer();

        $this->withHeaders($this->authHeaders($buyer))
            ->putJson('/api/buyer/profile', [
                'state_id' => $this->nashik['state_id'],
                'district_id' => $this->nashik['district_id'],
                'taluka_id' => $this->nashik['taluka_id'],
                'village_id' => $this->nashik['village_id'],
                'address' => 'Nashik Road',
                'buyer_type' => 'retailer',
            ])->assertOk()
            ->assertJsonPath('data.buyer_profile.buyer_type', 'retailer')
            ->assertJsonPath('data.buyer_profile.location.district', 'Nashik');

        $this->assertSame('Nashik Road', $buyer->buyerProfile->fresh()->address);
    }

    public function test_profile_endpoints_do_not_leak_password_hash(): void
    {
        $buyer = $this->createBuyer();
        $response = $this->withHeaders($this->authHeaders($buyer))->getJson('/api/profile')->assertOk();

        $this->assertStringNotContainsString('password', $response->getContent());
        $this->assertSame(User::query()->findOrFail($buyer->id)->email, $response->json('data.email'));
    }
}
