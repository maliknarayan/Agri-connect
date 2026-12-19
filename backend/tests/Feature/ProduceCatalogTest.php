<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Enums\VerificationStatus;
use App\Models\ProductCategory;
use App\Models\ProduceListingImage;
use Tests\Support\FoundationTestCase;

class ProduceCatalogTest extends FoundationTestCase
{
    public function test_categories_are_active_sorted_and_count_only_publicly_visible_listings(): void
    {
        $approved = $this->createFarmer();
        $pending = $this->createFarmer([], [], VerificationStatus::Pending);

        $vegetables = ProductCategory::query()->where('slug', 'vegetables')->firstOrFail();
        $fruits = ProductCategory::query()->where('slug', 'fruits')->firstOrFail();
        $hidden = ProductCategory::query()->create([
            'name' => 'Hidden Category',
            'slug' => 'hidden-category',
            'is_active' => false,
            'sort_order' => 0,
        ]);

        // Visible under vegetables.
        $this->createProduceListing($approved->farmerProfile, null, ['product_category_id' => $vegetables->id]);

        // Hidden: pending, out of stock, pending farmer, inactive category.
        $this->createProduceListing($approved->farmerProfile, null, [
            'product_category_id' => $vegetables->id,
            'title' => 'Pending Tomatoes',
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $this->createProduceListing($approved->farmerProfile, null, [
            'product_category_id' => $vegetables->id,
            'title' => 'Sold Out Tomatoes',
            'available_quantity' => 0,
        ]);
        $this->createProduceListing($pending->farmerProfile, null, [
            'product_category_id' => $vegetables->id,
            'title' => 'Unverified Farmer Tomatoes',
        ]);
        $this->createProduceListing($approved->farmerProfile, null, [
            'product_category_id' => $hidden->id,
            'title' => 'Hidden Category Produce',
        ]);

        // Visible under fruits.
        $this->createProduceListing($approved->farmerProfile, null, [
            'product_category_id' => $fruits->id,
            'title' => 'Fresh Mangoes',
        ]);

        $response = $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.slug', 'vegetables')
            ->assertJsonPath('data.0.listings_count', 1)
            ->assertJsonPath('data.1.slug', 'fruits')
            ->assertJsonPath('data.1.name', 'Fruits')
            ->assertJsonPath('data.1.listings_count', 1);

        $categories = collect($response->json('data'));
        $this->assertNull($categories->firstWhere('slug', 'hidden-category'));
        $this->assertCount(8, $categories);
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8], $categories->pluck('sort_order')->all());
    }

    public function test_public_catalog_only_shows_approved_in_stock_listings_from_verified_farmers_in_active_categories(): void
    {
        $approved = $this->createFarmer();
        $pending = $this->createFarmer([], [], VerificationStatus::Pending);
        $hiddenCategory = ProductCategory::query()->create([
            'name' => 'Archived Category',
            'slug' => 'archived',
            'is_active' => false,
            'sort_order' => 99,
        ]);

        $this->createProduceListing($approved->farmerProfile, null, ['title' => 'Visible Tomatoes']);

        $this->createProduceListing($approved->farmerProfile, null, [
            'title' => 'Pending Tomatoes',
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $this->createProduceListing($approved->farmerProfile, null, [
            'title' => 'Rejected Tomatoes',
            'status' => ListingStatus::Rejected,
            'approved_at' => null,
            'rejected_at' => now(),
            'rejection_reason' => 'Not suitable.',
        ]);
        $this->createProduceListing($approved->farmerProfile, null, [
            'title' => 'Sold Out Tomatoes',
            'available_quantity' => 0,
        ]);
        $this->createProduceListing($pending->farmerProfile, null, [
            'title' => 'Unverified Farmer Tomatoes',
        ]);
        $this->createProduceListing($approved->farmerProfile, null, [
            'product_category_id' => $hiddenCategory->id,
            'title' => 'Archived Category Produce',
        ]);

        $this->getJson('/api/produce')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Visible Tomatoes')
            ->assertJsonPath('data.0.status', 'approved')
            ->assertJsonPath('data.0.is_publicly_visible', true)
            ->assertJsonPath('data.0.unit', 'kg')
            ->assertJsonPath('data.0.unit_label', 'Kilogram (kg)')
            ->assertJsonPath('data.0.price_per_unit', 40)
            ->assertJsonPath('data.0.available_quantity', 100)
            ->assertJsonPath('data.0.category.slug', 'vegetables')
            ->assertJsonPath('data.0.farm.farm_name', 'Test Farm')
            ->assertJsonPath('data.0.farmer_profile.user.name', $approved->name);
    }

    public function test_public_catalog_filters_by_search_category_district_unit_and_sorts_by_price(): void
    {
        $farmer = $this->createFarmer(['name' => 'Ramesh Patil']);
        $profile = $farmer->farmerProfile;
        $puneFarm = $profile->farms()->firstOrFail();
        $nashikFarm = $profile->farms()->create([
            'farm_name' => 'Nashik Vineyard',
            'total_land_area' => 4,
            'land_unit' => 'acre',
            'state_id' => $this->nashik['state_id'],
            'district_id' => $this->nashik['district_id'],
            'taluka_id' => $this->nashik['taluka_id'],
            'village_id' => $this->nashik['village_id'],
            'is_primary' => false,
        ]);

        $vegetables = ProductCategory::query()->where('slug', 'vegetables')->firstOrFail();
        $fruits = ProductCategory::query()->where('slug', 'fruits')->firstOrFail();

        $this->createProduceListing($profile, $puneFarm, [
            'product_category_id' => $vegetables->id,
            'title' => 'Fresh Tomatoes',
            'unit' => 'kg',
            'price_per_unit' => 40,
        ]);
        $this->createProduceListing($profile, $puneFarm, [
            'product_category_id' => $vegetables->id,
            'title' => 'Pune Brinjal',
            'unit' => 'kg',
            'price_per_unit' => 30,
        ]);
        $this->createProduceListing($profile, $nashikFarm, [
            'product_category_id' => $fruits->id,
            'title' => 'Nashik Grapes',
            'unit' => 'kg',
            'price_per_unit' => 90,
        ]);
        $this->createProduceListing($profile, $puneFarm, [
            'product_category_id' => $fruits->id,
            'title' => 'Alphonso Mangoes',
            'unit' => 'dozen',
            'price_per_unit' => 650,
        ]);

        $this->getJson('/api/produce?search=Grapes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Nashik Grapes');

        $this->getJson('/api/produce?search=Nashik')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.farm.farm_name', 'Nashik Vineyard');

        $this->getJson('/api/produce?category_id='.$fruits->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/produce?district_id='.$this->nashik['district_id'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Nashik Grapes')
            ->assertJsonPath('data.0.farm.location.district', 'Nashik');

        $this->getJson('/api/produce?unit=dozen')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Alphonso Mangoes');

        $this->assertSame(
            [30, 40, 90, 650],
            collect($this->getJson('/api/produce?sort=price_asc')->assertOk()->json('data'))
                ->pluck('price_per_unit')->all()
        );

        $this->assertSame(
            [650, 90, 40, 30],
            collect($this->getJson('/api/produce?sort=price_desc')->assertOk()->json('data'))
                ->pluck('price_per_unit')->all()
        );

        $this->getJson('/api/produce?per_page=3&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 3)
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_public_detail_returns_listing_details_and_hides_unapproved_listings(): void
    {
        $farmer = $this->createFarmer(['name' => 'Ramesh Patil']);
        $visible = $this->createProduceListing($farmer->farmerProfile, null, ['title' => 'Visible Tomatoes']);
        ProduceListingImage::query()->create([
            'produce_listing_id' => $visible->id,
            'path' => "produce/{$visible->id}/tomatoes.jpg",
            'original_name' => 'tomatoes.jpg',
            'sort_order' => 0,
        ]);

        $pending = $this->createProduceListing($farmer->farmerProfile, null, [
            'title' => 'Pending Tomatoes',
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);

        $response = $this->getJson("/api/produce/{$visible->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $visible->id)
            ->assertJsonPath('data.title', 'Visible Tomatoes')
            ->assertJsonPath('data.description', 'Hand-picked fresh tomatoes from our farm.')
            ->assertJsonPath('data.category.name', 'Vegetables')
            ->assertJsonPath('data.farm.farm_name', 'Test Farm')
            ->assertJsonPath('data.farmer_profile.user.name', 'Ramesh Patil')
            ->assertJsonPath('data.farmer_profile.user.mobile_number', $farmer->mobile_number)
            ->assertJsonPath('data.images.0.original_name', 'tomatoes.jpg')
            ->assertJsonPath('data.is_publicly_visible', true);

        $this->assertStringContainsString(
            "/storage/produce/{$visible->id}/",
            $response->json('data.images.0.url')
        );
        $response->assertJsonMissingPath('data.rejection_reason');
        $response->assertJsonMissingPath('data.rejected_at');
        $this->assertArrayNotHasKey('password', $response->json('data.farmer_profile.user'));

        $this->getJson("/api/produce/{$pending->id}")
            ->assertNotFound()
            ->assertJsonPath('success', false);

        $this->getJson('/api/produce/999999')->assertNotFound();
    }
}
