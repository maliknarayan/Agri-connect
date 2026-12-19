<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Models\EquipmentBooking;
use App\Models\EquipmentCategory;
use App\Models\EquipmentListingImage;
use Tests\Support\FoundationTestCase;

class EquipmentCatalogTest extends FoundationTestCase
{
    public function test_categories_are_active_sorted_and_count_only_publicly_visible_listings(): void
    {
        $owner = $this->createEquipmentOwner();
        $inactiveOwner = $this->createEquipmentOwner([], []);
        $inactiveOwner->update(['is_active' => false, 'deactivated_at' => now()]);
        $tractor = EquipmentCategory::query()->where('slug', 'tractor')->firstOrFail();
        $harvester = EquipmentCategory::query()->where('slug', 'harvester')->firstOrFail();
        $hidden = EquipmentCategory::query()->create([
            'name' => 'Hidden Category',
            'slug' => 'hidden-equipment-category',
            'is_active' => false,
            'sort_order' => 0,
        ]);

        // Visible under tractor.
        $this->createEquipmentListing($owner->equipmentOwnerProfile);

        // Hidden: pending, unavailable, inactive owner, inactive category.
        $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Pending Tractor',
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Unavailable Tractor',
            'is_available' => false,
        ]);
        $this->createEquipmentListing($inactiveOwner->equipmentOwnerProfile, [
            'title' => 'Inactive Owner Tractor',
        ]);
        $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'equipment_category_id' => $hidden->id,
            'title' => 'Hidden Category Equipment',
        ]);

        // Visible under harvester.
        $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'equipment_category_id' => $harvester->id,
            'title' => 'Kubota Combine Harvester',
        ]);

        $response = $this->getJson('/api/equipment/categories')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Equipment categories loaded.')
            ->assertJsonPath('data.0.slug', 'tractor')
            ->assertJsonPath('data.0.listings_count', 1)
            ->assertJsonPath('data.1.slug', 'harvester')
            ->assertJsonPath('data.1.name', 'Harvester')
            ->assertJsonPath('data.1.listings_count', 1);

        $categories = collect($response->json('data'));
        $this->assertNull($categories->firstWhere('slug', 'hidden-equipment-category'));
        $this->assertCount(9, $categories);
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8, 9], $categories->pluck('sort_order')->all());
    }

    public function test_public_catalog_only_shows_approved_available_equipment_from_active_owners_in_active_categories(): void
    {
        $owner = $this->createEquipmentOwner(['name' => 'Mahesh Shinde']);
        $inactiveOwner = $this->createEquipmentOwner();
        $inactiveOwner->update(['is_active' => false, 'deactivated_at' => now()]);
        $hiddenCategory = EquipmentCategory::query()->create([
            'name' => 'Archived Category',
            'slug' => 'archived-equipment',
            'is_active' => false,
            'sort_order' => 99,
        ]);

        $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Visible Tractor',
        ]);

        $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Pending Tractor',
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Rejected Tractor',
            'status' => ListingStatus::Rejected,
            'approved_at' => null,
            'rejected_at' => now(),
            'rejection_reason' => 'Not suitable.',
        ]);
        $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Unavailable Tractor',
            'is_available' => false,
        ]);
        $this->createEquipmentListing($inactiveOwner->equipmentOwnerProfile, [
            'title' => 'Inactive Owner Tractor',
        ]);
        $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'equipment_category_id' => $hiddenCategory->id,
            'title' => 'Archived Category Equipment',
        ]);

        $response = $this->getJson('/api/equipment')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Equipment listings loaded.')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Visible Tractor')
            ->assertJsonPath('data.0.status', 'approved')
            ->assertJsonPath('data.0.status_label', 'Approved')
            ->assertJsonPath('data.0.is_publicly_visible', true)
            ->assertJsonPath('data.0.is_available', true)
            ->assertJsonPath('data.0.brand', 'Mahindra')
            ->assertJsonPath('data.0.model', '575 DI')
            ->assertJsonPath('data.0.price_per_day', 1800)
            ->assertJsonPath('data.0.category.slug', 'tractor')
            ->assertJsonPath('data.0.equipment_owner_profile.business_name', 'Test Farm Equipment')
            ->assertJsonPath('data.0.equipment_owner_profile.user.name', 'Mahesh Shinde')
            ->assertJsonPath('data.0.location.district', 'Pune')
            ->assertJsonPath('data.0.images', []);

        $response->assertJsonMissingPath('data.0.rejection_reason');
        $response->assertJsonMissingPath('data.0.rejected_at');
        $this->assertArrayNotHasKey('password', $response->json('data.0.equipment_owner_profile.user'));
    }

    public function test_public_catalog_filters_by_search_category_district_and_sorts_by_price(): void
    {
        $puneOwner = $this->createEquipmentOwner([], ['business_name' => 'Pune Farm Equipment']);
        $nashikOwner = $this->createEquipmentOwner([], [
            'business_name' => 'Nashik Agro Rentals',
            'state_id' => $this->nashik['state_id'],
            'district_id' => $this->nashik['district_id'],
            'taluka_id' => $this->nashik['taluka_id'],
            'village_id' => $this->nashik['village_id'],
        ]);

        $tractor = EquipmentCategory::query()->where('slug', 'tractor')->firstOrFail();
        $rotavator = EquipmentCategory::query()->where('slug', 'rotavator')->firstOrFail();
        $harvester = EquipmentCategory::query()->where('slug', 'harvester')->firstOrFail();

        $this->createEquipmentListing($puneOwner->equipmentOwnerProfile, [
            'equipment_category_id' => $tractor->id,
            'title' => 'Mahindra 575 DI Tractor',
            'price_per_day' => 1800,
        ]);
        $this->createEquipmentListing($puneOwner->equipmentOwnerProfile, [
            'equipment_category_id' => $rotavator->id,
            'title' => 'Shaktiman Rotavator',
            'brand' => 'Shaktiman',
            'model' => 'Sikander',
            'price_per_day' => 600,
        ]);
        $this->createEquipmentListing($nashikOwner->equipmentOwnerProfile, [
            'equipment_category_id' => $harvester->id,
            'title' => 'Kubota DC-70 Harvester',
            'brand' => 'Kubota',
            'model' => 'DC-70',
            'price_per_day' => 4500,
            'state_id' => $this->nashik['state_id'],
            'district_id' => $this->nashik['district_id'],
            'taluka_id' => $this->nashik['taluka_id'],
            'village_id' => $this->nashik['village_id'],
        ]);
        $this->createEquipmentListing($nashikOwner->equipmentOwnerProfile, [
            'equipment_category_id' => $tractor->id,
            'title' => 'Sonalika DI 745 Tractor',
            'brand' => 'Sonalika',
            'model' => 'DI 745',
            'price_per_day' => 2500,
            'state_id' => $this->nashik['state_id'],
            'district_id' => $this->nashik['district_id'],
            'taluka_id' => $this->nashik['taluka_id'],
            'village_id' => $this->nashik['village_id'],
        ]);

        $this->getJson('/api/equipment?search=Rotavator')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Shaktiman Rotavator');

        $this->getJson('/api/equipment?search=Kubota')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Kubota DC-70 Harvester');

        $this->getJson('/api/equipment?search=Nashik Agro')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/equipment?category_id='.$tractor->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/equipment?district_id='.$this->nashik['district_id'])
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.location.district', 'Nashik');

        $this->getJson('/api/equipment?taluka_id='.$this->pune['taluka_id'])
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->assertSame(
            [600, 1800, 2500, 4500],
            collect($this->getJson('/api/equipment?sort=price_asc')->assertOk()->json('data'))
                ->pluck('price_per_day')->all()
        );

        $this->assertSame(
            [4500, 2500, 1800, 600],
            collect($this->getJson('/api/equipment?sort=price_desc')->assertOk()->json('data'))
                ->pluck('price_per_day')->all()
        );

        $this->getJson('/api/equipment?per_page=3&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 3)
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_public_catalog_filters_by_availability_dates_using_blocking_bookings(): void
    {
        $owner = $this->createEquipmentOwner();
        $renter = $this->createFarmer();
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile);

        // A second listing only has rejected/cancelled bookings, which never block dates.
        $freeListing = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Always Free Rotavator',
        ]);

        $base = [
            'equipment_listing_id' => $listing->id,
            'renter_id' => $renter->id,
            'days' => 3,
        ];

        EquipmentBooking::query()->create(array_merge($base, [
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date' => now()->addDays(12)->toDateString(),
            'status' => 'requested',
        ]));
        EquipmentBooking::query()->create(array_merge($base, [
            'start_date' => now()->addDays(20)->toDateString(),
            'end_date' => now()->addDays(22)->toDateString(),
            'status' => 'approved',
        ]));
        EquipmentBooking::query()->create(array_merge($base, [
            'start_date' => now()->addDays(30)->toDateString(),
            'end_date' => now()->addDays(32)->toDateString(),
            'status' => 'rejected',
        ]));
        EquipmentBooking::query()->create(array_merge($base, [
            'start_date' => now()->addDays(30)->toDateString(),
            'end_date' => now()->addDays(32)->toDateString(),
            'status' => 'cancelled',
        ]));

        EquipmentBooking::query()->create([
            'equipment_listing_id' => $freeListing->id,
            'renter_id' => $renter->id,
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date' => now()->addDays(12)->toDateString(),
            'days' => 3,
            'status' => 'rejected',
        ]);

        $day = static fn (int $offset): string => now()->addDays($offset)->toDateString();

        // Overlapping the requested booking blocks the tractor.
        $this->getJson("/api/equipment?available_from={$day(10)}&available_to={$day(11)}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $freeListing->id);

        // Touching the last day of the requested booking still overlaps.
        $this->getJson("/api/equipment?available_from={$day(11)}&available_to={$day(13)}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $freeListing->id);

        // A gap between bookings returns both listings.
        $this->getJson("/api/equipment?available_from={$day(13)}&available_to={$day(19)}")
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        // Overlapping the approved booking blocks the tractor.
        $this->getJson("/api/equipment?available_from={$day(21)}&available_to={$day(21)}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $freeListing->id);

        // Single-sided and single-day windows work.
        $this->getJson("/api/equipment?available_from={$day(10)}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $freeListing->id);

        $this->getJson("/api/equipment?available_to={$day(12)}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $freeListing->id);

        // Rejected and cancelled bookings never block dates.
        $this->getJson("/api/equipment?available_from={$day(30)}&available_to={$day(31)}")
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        // Invalid date strings are ignored.
        $this->getJson('/api/equipment?available_from=not-a-date')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        // Reversed windows are normalised.
        $this->getJson("/api/equipment?available_from={$day(21)}&available_to={$day(20)}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $freeListing->id);
    }

    public function test_public_detail_returns_listing_details_and_hides_non_public_listings(): void
    {
        $owner = $this->createEquipmentOwner(['name' => 'Mahesh Shinde']);
        $visible = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Visible Tractor',
        ]);
        EquipmentListingImage::query()->create([
            'equipment_listing_id' => $visible->id,
            'path' => "equipment/{$visible->id}/tractor.jpg",
            'original_name' => 'tractor.jpg',
            'sort_order' => 0,
        ]);

        $pending = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Pending Tractor',
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $unavailable = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Unavailable Tractor',
            'is_available' => false,
        ]);

        $response = $this->getJson("/api/equipment/{$visible->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Equipment listing loaded.')
            ->assertJsonPath('data.id', $visible->id)
            ->assertJsonPath('data.title', 'Visible Tractor')
            ->assertJsonPath('data.description', 'Well-maintained 45 HP tractor available for daily rent.')
            ->assertJsonPath('data.brand', 'Mahindra')
            ->assertJsonPath('data.model', '575 DI')
            ->assertJsonPath('data.price_per_day', 1800)
            ->assertJsonPath('data.is_available', true)
            ->assertJsonPath('data.is_publicly_visible', true)
            ->assertJsonPath('data.category.name', 'Tractor')
            ->assertJsonPath('data.equipment_owner_profile.business_name', 'Test Farm Equipment')
            ->assertJsonPath('data.equipment_owner_profile.contact_number', '9812345670')
            ->assertJsonPath('data.equipment_owner_profile.user.name', 'Mahesh Shinde')
            ->assertJsonPath('data.equipment_owner_profile.user.mobile_number', $owner->mobile_number)
            ->assertJsonPath('data.location.district', 'Pune')
            ->assertJsonPath('data.images.0.original_name', 'tractor.jpg');

        $this->assertStringContainsString(
            "/storage/equipment/{$visible->id}/",
            $response->json('data.images.0.url')
        );
        $response->assertJsonMissingPath('data.rejection_reason');
        $response->assertJsonMissingPath('data.rejected_at');

        $this->getJson("/api/equipment/{$pending->id}")->assertNotFound()->assertJsonPath('success', false);
        $this->getJson("/api/equipment/{$unavailable->id}")->assertNotFound();
        $this->getJson('/api/equipment/999999')->assertNotFound();
    }
}
