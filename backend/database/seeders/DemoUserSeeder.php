<?php

namespace Database\Seeders;

use App\Enums\BuyerType;
use App\Enums\EquipmentBookingStatus;
use App\Enums\FarmingType;
use App\Enums\IrrigationType;
use App\Enums\LandUnit;
use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProduceUnit;
use App\Enums\VerificationStatus;
use App\Models\District;
use App\Models\EquipmentBooking;
use App\Models\EquipmentCategory;
use App\Models\EquipmentListing;
use App\Models\EquipmentOwnerProfile;
use App\Models\Farm;
use App\Models\FarmerProfile;
use App\Models\Order;
use App\Models\ProductCategory;
use App\Models\ProduceListing;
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
        $bananas = $this->seedListing($farmerProfile, $orchard, 'fruits', [
            'title' => 'Organic Bananas',
            'description' => 'Naturally ripened organic bananas grown at Sahyadri Fruit Orchard without chemical ripening agents.',
            'unit' => ProduceUnit::Kg,
            'price_per_unit' => 45,
            'available_quantity' => 250,
            'status' => ListingStatus::Approved,
        ], $admin);

        $mangoes = $this->seedListing($farmerProfile, $orchard, 'fruits', [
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

        $this->seedDemoOrders($buyer, $farmerProfile, $bananas, $mangoes, $pune);

        // Equipment owner with a service profile, listings and sample bookings.
        $owner = $this->upsertUser(
            'Mahesh Shinde',
            'equipment@agriconnect.test',
            '9876500004',
            env('DEMO_EQUIPMENT_PASSWORD', 'Equipment@12345')
        );
        $this->syncRole($owner, 'equipment_owner');

        $ownerProfile = $owner->equipmentOwnerProfile()->updateOrCreate([], [
            'business_name' => 'Shinde Krishi Seva',
            'description' => 'Family-run farm equipment rental in Haveli, Pune. Well-maintained tractors, harvesters and implements with experienced operators available on request.',
            'contact_number' => '9876500004',
            'state_id' => $pune['state_id'],
            'district_id' => $pune['district_id'],
            'taluka_id' => $pune['taluka_id'],
            'village_id' => $pune['village_id'],
        ]);

        $tractor = $this->seedEquipmentListing($ownerProfile, 'tractor', $pune, [
            'title' => 'Mahindra 575 DI Tractor',
            'description' => 'Reliable 45 HP tractor in excellent condition, ideal for ploughing, tilling and hauling on medium-sized farms. Trailer hitch available on request.',
            'brand' => 'Mahindra',
            'model' => '575 DI',
            'price_per_day' => 1800,
            'is_available' => true,
            'status' => ListingStatus::Approved,
        ], $admin);

        $harvester = $this->seedEquipmentListing($ownerProfile, 'harvester', $pune, [
            'title' => 'Kubota DC-70 Combine Harvester',
            'description' => 'Track-mounted combine harvester for paddy and wheat. Includes an experienced operator for the full rental period.',
            'brand' => 'Kubota',
            'model' => 'DC-70',
            'price_per_day' => 4500,
            'is_available' => true,
            'status' => ListingStatus::Approved,
        ], $admin);

        $this->seedEquipmentListing($ownerProfile, 'rotavator', $pune, [
            'title' => 'Shaktiman Rotavator 6 ft',
            'description' => 'Heavy-duty 6 feet rotavator with sharp blades, suitable for quick seedbed preparation before sowing.',
            'brand' => 'Shaktiman',
            'model' => 'Sikander',
            'price_per_day' => 600,
            'is_available' => true,
            'status' => ListingStatus::Pending,
        ], $admin);

        $this->seedEquipmentListing($ownerProfile, 'irrigation-pump', $pune, [
            'title' => 'Kirloskar Diesel Water Pump',
            'description' => '5 HP diesel water pump for field irrigation. The listing was rejected because the service record was not attached.',
            'brand' => 'Kirloskar',
            'model' => 'Star',
            'price_per_day' => 350,
            'is_available' => true,
            'status' => ListingStatus::Rejected,
            'rejection_reason' => 'Service history and ownership papers were not attached. Please relist with clear documents.',
        ], $admin);

        // Sample rental requests from the approved demo farmer.
        if (! $approvedFarmer->rentalBookings()->where('equipment_listing_id', $tractor->id)->exists()) {
            EquipmentBooking::query()->create([
                'equipment_listing_id' => $tractor->id,
                'renter_id' => $approvedFarmer->id,
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(7)->toDateString(),
                'days' => 3,
                'note' => 'Need the tractor for deep ploughing before the next sowing cycle.',
                'status' => EquipmentBookingStatus::Requested,
            ]);
        }

        if (! $approvedFarmer->rentalBookings()->where('equipment_listing_id', $harvester->id)->exists()) {
            EquipmentBooking::query()->create([
                'equipment_listing_id' => $harvester->id,
                'renter_id' => $approvedFarmer->id,
                'start_date' => now()->addDays(12)->toDateString(),
                'end_date' => now()->addDays(13)->toDateString(),
                'days' => 2,
                'note' => 'Harvesting paddy on the two-acre plot behind the orchard.',
                'status' => EquipmentBookingStatus::Approved,
                'response_note' => 'Please collect the harvester from our Haveli yard by 8 AM on the start date.',
                'responded_at' => now(),
            ]);
        }
    }

    /**
     * @param  array{state_id: int, district_id: int, taluka_id: int, village_id: int}  $location
     * @param  array<string, mixed>  $attributes
     */
    private function seedEquipmentListing(
        EquipmentOwnerProfile $profile,
        string $categorySlug,
        array $location,
        array $attributes,
        ?User $reviewer
    ): EquipmentListing {
        $category = EquipmentCategory::query()->where('slug', $categorySlug)->firstOrFail();
        $status = $attributes['status'] instanceof ListingStatus
            ? $attributes['status']
            : ListingStatus::Pending;

        return $profile->listings()->updateOrCreate(
            ['title' => $attributes['title']],
            array_merge([
                'equipment_category_id' => $category->id,
                'description' => '',
                'brand' => null,
                'model' => null,
                'price_per_day' => 0,
                'state_id' => $location['state_id'],
                'district_id' => $location['district_id'],
                'taluka_id' => $location['taluka_id'],
                'village_id' => $location['village_id'],
                'is_available' => true,
            ], $attributes, [
                'status' => $status,
                'rejection_reason' => $status === ListingStatus::Rejected ? ($attributes['rejection_reason'] ?? null) : null,
                'approved_at' => $status === ListingStatus::Approved ? now() : null,
                'rejected_at' => $status === ListingStatus::Rejected ? now() : null,
                'reviewed_by' => in_array($status, [ListingStatus::Approved, ListingStatus::Rejected], true)
                    ? $reviewer?->id
                    : null,
            ])
        );
    }

    /**
     * Sample buyer orders: one awaiting farmer confirmation and one delivered
     * and paid. Stock is reduced to keep listing quantities consistent.
     *
     * @param  array{state_id: int, district_id: int, taluka_id: int, village_id: int}  $location
     */
    private function seedDemoOrders(
        User $buyer,
        FarmerProfile $profile,
        ProduceListing $bananas,
        ProduceListing $mangoes,
        array $location
    ): void {
        if ($buyer->buyerOrders()->exists()) {
            return;
        }

        $delivery = [
            'buyer_id' => $buyer->id,
            'farmer_profile_id' => $profile->id,
            'recipient_name' => 'Priya Sharma',
            'contact_number' => '9876500003',
            'delivery_address' => 'Flat 402, Green Meadows, Baner, Pune, Maharashtra',
            'state_id' => $location['state_id'],
            'district_id' => $location['district_id'],
            'taluka_id' => $location['taluka_id'],
            'village_id' => $location['village_id'],
        ];

        $pending = Order::query()->create(array_merge($delivery, [
            'order_number' => 'AC-DEMO-1001',
            'status' => OrderStatus::Pending,
            'payment_method' => PaymentMethod::PayOnPickup,
            'payment_status' => PaymentStatus::Pending,
            'subtotal' => 270,
            'total_amount' => 270,
            'notes' => 'Please pack the bananas in a jute bag if possible.',
            'placed_at' => now()->subHours(5),
        ]));

        $pending->items()->create([
            'produce_listing_id' => $bananas->id,
            'title' => $bananas->title,
            'unit' => $bananas->unit->value,
            'unit_price' => 45,
            'quantity' => 6,
            'line_total' => 270,
        ]);

        $bananas->update(['available_quantity' => round((float) $bananas->available_quantity - 6, 2)]);

        $delivered = Order::query()->create(array_merge($delivery, [
            'order_number' => 'AC-DEMO-1002',
            'status' => OrderStatus::Delivered,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'payment_status' => PaymentStatus::Paid,
            'subtotal' => 1300,
            'total_amount' => 1300,
            'placed_at' => now()->subDays(4),
            'confirmed_at' => now()->subDays(4)->addHour(),
            'delivered_at' => now()->subDays(3),
        ]));

        $delivered->items()->create([
            'produce_listing_id' => $mangoes->id,
            'title' => $mangoes->title,
            'unit' => $mangoes->unit->value,
            'unit_price' => 650,
            'quantity' => 2,
            'line_total' => 1300,
        ]);

        $mangoes->update(['available_quantity' => round((float) $mangoes->available_quantity - 2, 2)]);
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
    ): ProduceListing {
        $category = ProductCategory::query()->where('slug', $categorySlug)->firstOrFail();
        $status = $attributes['status'] instanceof ListingStatus
            ? $attributes['status']
            : ListingStatus::Pending;

        return $profile->produceListings()->updateOrCreate(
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
