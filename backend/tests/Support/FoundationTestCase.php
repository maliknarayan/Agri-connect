<?php

namespace Tests\Support;

use App\Enums\FarmingType;
use App\Enums\IrrigationType;
use App\Enums\LandUnit;
use App\Enums\ListingStatus;
use App\Enums\ProduceUnit;
use App\Enums\VerificationStatus;
use App\Models\District;
use App\Models\Farm;
use App\Models\FarmerProfile;
use App\Models\ProductCategory;
use App\Models\ProduceListing;
use App\Models\Role;
use App\Models\Taluka;
use App\Models\User;
use App\Models\Village;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ProductCategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class FoundationTestCase extends TestCase
{
    use RefreshDatabase;

    /** @var array{state_id: int, district_id: int, taluka_id: int, village_id: int, district_name: string, taluka_name: string, village_name: string} */
    protected array $pune;

    /** @var array{state_id: int, district_id: int, taluka_id: int, village_id: int, district_name: string, taluka_name: string, village_name: string} */
    protected array $nashik;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, LocationSeeder::class, ProductCategorySeeder::class]);

        $this->pune = $this->location('Pune', 'Haveli');
        $this->nashik = $this->location('Nashik', 'Dindori');
    }

    /**
     * @return array{state_id: int, district_id: int, taluka_id: int, village_id: int, district_name: string, taluka_name: string, village_name: string}
     */
    protected function location(string $districtName, string $talukaName): array
    {
        $district = District::query()->where('name', $districtName)->firstOrFail();
        $taluka = Taluka::query()->where('district_id', $district->id)->where('name', $talukaName)->firstOrFail();
        $village = Village::query()->where('taluka_id', $taluka->id)->orderBy('name')->firstOrFail();

        return [
            'state_id' => $district->state_id,
            'district_id' => $district->id,
            'taluka_id' => $taluka->id,
            'village_id' => $village->id,
            'district_name' => $district->name,
            'taluka_name' => $taluka->name,
            'village_name' => $village->name,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithRole(string $roleName, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role);

        return $user->fresh('roles');
    }

    protected function tokenFor(User $user): string
    {
        return $user->createToken('test-token')->plainTextToken;
    }

    /**
     * @return array<string, string>
     */
    protected function authHeaders(User $user): array
    {
        // Sanctum's request guard caches the resolved user for the lifetime of
        // the application instance, which persists between requests in a single
        // PHPUnit test. Forget guards so multi-user tests authenticate correctly.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$this->tokenFor($user)];
    }

    /**
     * @param  array<string, mixed>  $userAttributes
     * @param  array<string, mixed>  $profileAttributes
     */
    protected function createFarmer(
        array $userAttributes = [],
        array $profileAttributes = [],
        VerificationStatus $status = VerificationStatus::Approved,
        bool $withFarm = true
    ): User {
        $user = $this->userWithRole('farmer', $userAttributes);

        $profile = $user->farmerProfile()->create(array_merge([
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
            'address' => 'Haveli, Pune',
            'farming_type' => FarmingType::Organic,
            'primary_crops' => ['Banana', 'Mango'],
            'verification_status' => $status,
            'verified_at' => $status === VerificationStatus::Approved ? now() : null,
        ], $profileAttributes));

        if ($withFarm) {
            $profile->farms()->create([
                'farm_name' => 'Test Farm',
                'total_land_area' => 3.5,
                'land_unit' => LandUnit::Acre,
                'irrigation_type' => IrrigationType::Drip,
                'state_id' => $profile->state_id,
                'district_id' => $profile->district_id,
                'taluka_id' => $profile->taluka_id,
                'village_id' => $profile->village_id,
                'address' => 'Haveli, Pune',
                'is_primary' => true,
            ]);
        }

        return $user->fresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createProduceListing(
        FarmerProfile $profile,
        ?Farm $farm = null,
        array $attributes = []
    ): ProduceListing {
        $farm ??= $profile->farms()->firstOrFail();
        $category = ProductCategory::query()->where('slug', 'vegetables')->firstOrFail();

        return ProduceListing::query()->create(array_merge([
            'farmer_profile_id' => $profile->id,
            'farm_id' => $farm->id,
            'product_category_id' => $category->id,
            'title' => 'Fresh Tomatoes',
            'description' => 'Hand-picked fresh tomatoes from our farm.',
            'unit' => ProduceUnit::Kg,
            'price_per_unit' => 40,
            'available_quantity' => 100,
            'status' => ListingStatus::Approved,
            'approved_at' => now(),
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $userAttributes
     * @param  array<string, mixed>  $profileAttributes
     */
    protected function createBuyer(array $userAttributes = [], array $profileAttributes = []): User
    {
        $user = $this->userWithRole('buyer', $userAttributes);

        $user->buyerProfile()->create(array_merge([
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
            'address' => 'Baner, Pune',
            'buyer_type' => 'household',
        ], $profileAttributes));

        return $user->fresh();
    }

    /**
     * @param  array<string, mixed>  $userAttributes
     */
    protected function createAdmin(array $userAttributes = []): User
    {
        return $this->userWithRole('super_admin', array_merge([
            'name' => 'Test Admin',
            'email' => 'test-admin@agriconnect.test',
            'mobile_number' => '9000000000',
        ], $userAttributes));
    }

    /**
     * Valid farmer registration payload.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function farmerPayload(array $overrides = []): array
    {
        return array_merge([
            'role' => 'farmer',
            'name' => 'Kisan Farmer',
            'email' => 'kisan@example.test',
            'mobile_number' => '9812345678',
            'password' => 'Farmer@12345',
            'password_confirmation' => 'Farmer@12345',
            'terms' => true,
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
            'address' => 'At Post Haveli, Pune',
            'farming_type' => 'organic',
            'primary_crops' => ['Banana', 'Mango'],
            'farm_name' => 'Kisan Organic Farm',
            'total_land_area' => 4.5,
            'land_unit' => 'acre',
            'irrigation_type' => 'drip',
            'farm_address' => 'Gat No. 10, Haveli',
        ], $overrides);
    }

    /**
     * Valid buyer registration payload.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function buyerPayload(array $overrides = []): array
    {
        return array_merge([
            'role' => 'buyer',
            'name' => 'Buyer Customer',
            'email' => 'buyer.customer@example.test',
            'mobile_number' => '9823456789',
            'password' => 'Buyer@12345',
            'password_confirmation' => 'Buyer@12345',
            'terms' => true,
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
            'address' => 'Baner, Pune',
            'buyer_type' => 'household',
        ], $overrides);
    }
}
