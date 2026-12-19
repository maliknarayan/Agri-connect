<?php

namespace Database\Seeders;

use App\Enums\BuyerType;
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
use App\Models\Role;
use App\Models\Taluka;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;

/**
 * Development-only sample accounts. Never runs in production.
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $admin = User::query()->where('email', 'admin@agriconnect.test')->first();

        // Approved farmer with two farms.
        $approvedFarmer = $this->upsertUser(
            'Ramesh Patil',
            'farmer@agriconnect.test',
            '9876500001',
            env('DEMO_FARMER_PASSWORD', 'Farmer@12345')
        );
        $this->syncRole($approvedFarmer, 'farmer');

        $pune = $this->location('Pune', 'Haveli');
        $farmerProfile = $approvedFarmer->farmerProfile()->updateOrCreate([], [
            'state_id' => $pune['state_id'],
            'district_id' => $pune['district_id'],
            'taluka_id' => $pune['taluka_id'],
            'village_id' => $pune['village_id'],
            'address' => 'Gat No. 124, Haveli, Pune, Maharashtra',
            'farming_type' => FarmingType::Organic,
            'primary_crops' => ['Banana', 'Mango', 'Tomato', 'Milk'],
            'verification_status' => VerificationStatus::Approved,
            'rejection_reason' => null,
            'verified_at' => now(),
            'verified_by' => $admin?->id,
        ]);

        $primaryFarm = $farmerProfile->farms()->updateOrCreate(
            ['farm_name' => 'Patil Organic Farm'],
            [
                'total_land_area' => 5.50,
                'land_unit' => LandUnit::Acre,
                'irrigation_type' => IrrigationType::Drip,
                'state_id' => $pune['state_id'],
                'district_id' => $pune['district_id'],
                'taluka_id' => $pune['taluka_id'],
                'village_id' => $pune['village_id'],
                'address' => 'Gat No. 124, Haveli, Pune',
                'is_primary' => true,
            ]
        );

        $farmerProfile->farms()
            ->where('id', '!=', $primaryFarm->id)
            ->update(['is_primary' => false]);

        $orchard = $farmerProfile->farms()->updateOrCreate(
            ['farm_name' => 'Sahyadri Fruit Orchard'],
            [
                'total_land_area' => 2.50,
                'land_unit' => LandUnit::Acre,
                'irrigation_type' => IrrigationType::Sprinkler,
                'state_id' => $pune['state_id'],
                'district_id' => $pune['district_id'],
                'taluka_id' => $pune['taluka_id'],
                'village_id' => $pune['village_id'],
                'address' => 'Survey No. 42, Haveli, Pune',
                'is_primary' => false,
            ]
        );

        // Demo produce listings: two approved (public), one waiting for review.
        $this->seedListing($farmerProfile, $orchard, 'fruits', [
            'title' => 'Organic Bananas',
            'description' => 'Naturally ripened organic bananas grown at Sahyadri Fruit Orchard without chemical ripening agents.',
            'unit' => ProduceUnit::Kg,
            'price_per_unit' => 45,
            'available_quantity' => 250,
            'status' => ListingStatus::Approved,
        ], $admin);

        $this->seedListing($farmerProfile, $orchard, 'fruits', [
            'title' => 'Alphonso Mangoes',
            'description' => 'Hand-picked, fibreless Alphonso mangoes from our orchard, packed the same day they are harvested.',
            'unit' => ProduceUnit::Dozen,
            'price_per_unit' => 650,
            'available_quantity' => 80,
            'status' => ListingStatus::Approved,
        ], $admin);

        $this->seedListing($farmerProfile, $primaryFarm, 'dairy-farm', [
            'title' => 'Fresh Cow Milk',
            'description' => 'Pure cow milk from grass-fed cows, milked fresh every morning at Patil Organic Farm.',
            'unit' => ProduceUnit::Litre,
            'price_per_unit' => 55,
            'available_quantity' => 120,
            'status' => ListingStatus::Pending,
        ], $admin);

        // Pending farmer, waiting for admin approval.
        $pendingFarmer = $this->upsertUser(
            'Sunita Jadhav',
            'farmer.pending@agriconnect.test',
            '9876500002',
            env('DEMO_FARMER_PASSWORD', 'Farmer@12345')
        );
        $this->syncRole($pendingFarmer, 'farmer');

        $nashik = $this->location('Nashik', 'Dindori');
        $pendingProfile = $pendingFarmer->farmerProfile()->updateOrCreate([], [
            'state_id' => $nashik['state_id'],
            'district_id' => $nashik['district_id'],
            'taluka_id' => $nashik['taluka_id'],
            'village_id' => $nashik['village_id'],
            'address' => 'At Post Dindori, Nashik, Maharashtra',
            'farming_type' => FarmingType::Natural,
            'primary_crops' => ['Grapes', 'Onion', 'Tomato'],
            'verification_status' => VerificationStatus::Pending,
            'rejection_reason' => null,
            'verified_at' => null,
            'verified_by' => null,
        ]);

        $jadhavFarm = $pendingProfile->farms()->updateOrCreate(
            ['farm_name' => 'Jadhav Natural Farm'],
            [
                'total_land_area' => 3.00,
                'land_unit' => LandUnit::Acre,
                'irrigation_type' => IrrigationType::Drip,
                'state_id' => $nashik['state_id'],
                'district_id' => $nashik['district_id'],
                'taluka_id' => $nashik['taluka_id'],
                'village_id' => $nashik['village_id'],
                'address' => 'At Post Dindori, Nashik',
                'is_primary' => true,
            ]
        );

        $this->seedListing($pendingProfile, $jadhavFarm, 'vegetables', [
            'title' => 'Nashik Red Onions',
            'description' => 'Firm, pungent red onions from Nashik, graded and packed in breathable mesh bags.',
            'unit' => ProduceUnit::Kg,
            'price_per_unit' => 28,
            'available_quantity' => 500,
            'status' => ListingStatus::Pending,
        ], $admin);

        // Buyer.
        $buyer = $this->upsertUser(
            'Priya Sharma',
            'buyer@agriconnect.test',
            '9876500003',
            env('DEMO_BUYER_PASSWORD', 'Buyer@12345')
        );
        $this->syncRole($buyer, 'buyer');
        $buyer->buyerProfile()->updateOrCreate([], [
            'state_id' => $pune['state_id'],
            'district_id' => $pune['district_id'],
            'taluka_id' => $pune['taluka_id'],
            'village_id' => $pune['village_id'],
            'address' => 'Baner, Pune, Maharashtra',
            'buyer_type' => BuyerType::Household,
        ]);

        // Equipment owner (equipment module arrives in Phase 4).
        $owner = $this->upsertUser(
            'Mahesh Shinde',
            'equipment@agriconnect.test',
            '9876500004',
            env('DEMO_EQUIPMENT_PASSWORD', 'Equipment@12345')
        );
        $this->syncRole($owner, 'equipment_owner');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function seedListing(
        FarmerProfile $profile,
        Farm $farm,
        string $categorySlug,
        array $attributes,
        ?User $reviewer
    ): void {
        $category = ProductCategory::query()->where('slug', $categorySlug)->firstOrFail();
        $status = $attributes['status'] instanceof ListingStatus
            ? $attributes['status']
            : ListingStatus::Pending;

        $profile->produceListings()->updateOrCreate(
            ['farm_id' => $farm->id, 'title' => $attributes['title']],
            array_merge([
                'product_category_id' => $category->id,
                'description' => '',
                'unit' => ProduceUnit::Kg,
                'price_per_unit' => 0,
                'available_quantity' => 0,
            ], $attributes, [
                'status' => $status,
                'rejection_reason' => null,
                'approved_at' => $status === ListingStatus::Approved ? now() : null,
                'rejected_at' => null,
                'reviewed_by' => $status === ListingStatus::Approved ? $reviewer?->id : null,
            ])
        );
    }

    private function upsertUser(string $name, string $email, string $mobile, string $password): User
    {
        return User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'mobile_number' => $mobile,
                'password' => $password,
                'is_active' => true,
                'deactivated_at' => null,
                'email_verified_at' => now(),
            ]
        );
    }

    private function syncRole(User $user, string $roleName): void
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->sync([$role->id]);
    }

    /**
     * @return array{state_id: int, district_id: int, taluka_id: int, village_id: int}
     */
    private function location(string $districtName, string $talukaName): array
    {
        $district = District::query()
            ->where('name', $districtName)
            ->whereHas('state', fn ($query) => $query->where('code', 'MH'))
            ->firstOrFail();

        $taluka = Taluka::query()
            ->where('district_id', $district->id)
            ->where('name', $talukaName)
            ->firstOrFail();

        $village = Village::query()
            ->where('taluka_id', $taluka->id)
            ->orderBy('name')
            ->firstOrFail();

        return [
            'state_id' => $district->state_id,
            'district_id' => $district->id,
            'taluka_id' => $taluka->id,
            'village_id' => $village->id,
        ];
    }
}
