<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Enums\VerificationStatus;
use App\Models\Farm;
use App\Models\FarmerProfile;
use App\Models\ProductCategory;
use App\Models\ProduceListing;
use App\Models\ProduceListingImage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FoundationTestCase;

class FarmerProduceTest extends FoundationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function listingPayload(FarmerProfile $profile, array $overrides = []): array
    {
        $category = ProductCategory::query()->where('slug', 'vegetables')->firstOrFail();
        $farm = $profile->farms()->firstOrFail();

        return array_merge([
            'farm_id' => $farm->id,
            'product_category_id' => $category->id,
            'title' => 'Organic Tomatoes',
            'description' => 'Juicy organic tomatoes grown with drip irrigation.',
            'unit' => 'kg',
            'price_per_unit' => 48.5,
            'available_quantity' => 150.5,
        ], $overrides);
    }

    public function test_farmer_creates_a_listing_that_starts_pending_and_logs_activity(): void
    {
        $farmer = $this->createFarmer();

        $response = $this->withHeaders($this->authHeaders($farmer))
            ->postJson('/api/farmer/produce', $this->listingPayload($farmer->farmerProfile))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Produce listing submitted for review.')
            ->assertJsonPath('data.title', 'Organic Tomatoes')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.status_label', 'Pending review')
            ->assertJsonPath('data.unit', 'kg')
            ->assertJsonPath('data.unit_label', 'Kilogram (kg)')
            ->assertJsonPath('data.price_per_unit', 48.5)
            ->assertJsonPath('data.available_quantity', 150.5)
            ->assertJsonPath('data.is_publicly_visible', false)
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.category.name', 'Vegetables')
            ->assertJsonPath('data.farm.farm_name', 'Test Farm')
            ->assertJsonPath('data.images', []);

        $listing = ProduceListing::query()->findOrFail($response->json('data.id'));
        $this->assertSame($farmer->farmerProfile->id, $listing->farmer_profile_id);
        $this->assertSame(ListingStatus::Pending, $listing->status);
        $this->assertNull($listing->reviewed_by);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $farmer->id,
            'action' => 'produce.created',
            'subject_id' => $listing->id,
        ]);

        $this->withHeaders($this->authHeaders($farmer))
            ->getJson('/api/farmer/produce')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $listing->id);
    }

    public function test_listing_creation_validates_required_fields_enums_ranges_ownership_and_images(): void
    {
        $farmer = $this->createFarmer();
        $other = $this->createFarmer();
        $otherFarm = $other->farmerProfile->farms()->firstOrFail();
        $headers = $this->authHeaders($farmer) + ['Accept' => 'application/json'];

        $this->withHeaders($headers)->postJson('/api/farmer/produce', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors([
                'farm_id',
                'product_category_id',
                'title',
                'description',
                'unit',
                'price_per_unit',
                'available_quantity',
            ]);

        $this->withHeaders($headers)->postJson('/api/farmer/produce', $this->listingPayload($farmer->farmerProfile, [
            'farm_id' => $otherFarm->id,
            'product_category_id' => 999999,
            'title' => str_repeat('a', 121),
            'description' => 'short',
            'unit' => 'bigha',
            'price_per_unit' => 0,
            'available_quantity' => -1,
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors([
                'farm_id',
                'product_category_id',
                'title',
                'description',
                'unit',
                'price_per_unit',
                'available_quantity',
            ]);

        $this->withHeaders($headers)->post('/api/farmer/produce', $this->listingPayload($farmer->farmerProfile, [
            'images' => [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('images.0');

        $six = [];
        for ($i = 0; $i < 6; $i++) {
            $six[] = UploadedFile::fake()->image("produce-{$i}.jpg", 600, 400);
        }

        $this->withHeaders($headers)->post('/api/farmer/produce', $this->listingPayload($farmer->farmerProfile, [
            'images' => $six,
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('images');

        $this->assertSame(0, ProduceListing::query()->count());
        $this->assertSame(0, ProduceListingImage::query()->count());
    }

    public function test_farmer_only_sees_and_manages_own_listings(): void
    {
        $owner = $this->createFarmer();
        $intruder = $this->createFarmer();
        $listing = $this->createProduceListing($owner->farmerProfile, null, [
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $headers = $this->authHeaders($intruder);

        $this->withHeaders($headers)->getJson('/api/farmer/produce')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withHeaders($headers)
            ->putJson("/api/farmer/produce/{$listing->id}", $this->listingPayload($intruder->farmerProfile))
            ->assertNotFound();

        $this->withHeaders($headers)->deleteJson("/api/farmer/produce/{$listing->id}")->assertNotFound();

        $this->assertDatabaseHas('produce_listings', [
            'id' => $listing->id,
            'title' => 'Fresh Tomatoes',
        ]);
    }

    public function test_farmer_can_update_a_pending_listing_and_it_stays_pending(): void
    {
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);

        $this->withHeaders($this->authHeaders($farmer))
            ->putJson("/api/farmer/produce/{$listing->id}", $this->listingPayload($farmer->farmerProfile, [
                'title' => '  Vine Ripened Tomatoes  ',
                'price_per_unit' => 52,
                'available_quantity' => 80,
                'unit' => 'kg',
            ]))
            ->assertOk()
            ->assertJsonPath('message', 'Produce listing updated successfully.')
            ->assertJsonPath('data.title', 'Vine Ripened Tomatoes')
            ->assertJsonPath('data.price_per_unit', 52)
            ->assertJsonPath('data.available_quantity', 80)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.is_publicly_visible', false);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $farmer->id,
            'action' => 'produce.updated',
            'subject_id' => $listing->id,
        ]);
    }

    public function test_editing_an_approved_listing_keeps_it_approved_and_updates_visibility(): void
    {
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile);
        $approvedAt = $listing->approved_at?->toIso8601String();

        $this->withHeaders($this->authHeaders($farmer))
            ->putJson("/api/farmer/produce/{$listing->id}", $this->listingPayload($farmer->farmerProfile, [
                'title' => 'Premium Tomatoes',
                'price_per_unit' => 55,
                'available_quantity' => 0,
            ]))
            ->assertOk()
            ->assertJsonPath('data.title', 'Premium Tomatoes')
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.is_publicly_visible', false)
            ->assertJsonPath('data.approved_at', $approvedAt);

        $this->getJson('/api/produce')->assertOk()->assertJsonPath('meta.total', 0);

        $this->withHeaders($this->authHeaders($farmer))
            ->putJson("/api/farmer/produce/{$listing->id}", $this->listingPayload($farmer->farmerProfile, [
                'title' => 'Premium Tomatoes',
                'available_quantity' => 25,
            ]))
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.is_publicly_visible', true);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $farmer->id,
            'action' => 'produce.updated',
        ]);
    }

    public function test_editing_a_rejected_listing_resubmits_it_for_review(): void
    {
        $farmer = $this->createFarmer();
        $admin = $this->createAdmin();
        $listing = $this->createProduceListing($farmer->farmerProfile, null, [
            'status' => ListingStatus::Rejected,
            'approved_at' => null,
            'rejected_at' => now(),
            'rejection_reason' => 'Please add a clearer description.',
            'reviewed_by' => $admin->id,
        ]);

        $this->withHeaders($this->authHeaders($farmer))
            ->putJson("/api/farmer/produce/{$listing->id}", $this->listingPayload($farmer->farmerProfile, [
                'title' => 'Resubmitted Tomatoes',
                'description' => 'Updated description with harvest and packing details.',
            ]))
            ->assertOk()
            ->assertJsonPath('message', 'Produce listing updated and resubmitted for review.')
            ->assertJsonPath('data.title', 'Resubmitted Tomatoes')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.rejected_at', null)
            ->assertJsonPath('data.approved_at', null);

        $this->assertDatabaseHas('produce_listings', [
            'id' => $listing->id,
            'status' => 'pending',
            'rejection_reason' => null,
            'rejected_at' => null,
            'approved_at' => null,
            'reviewed_by' => null,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $farmer->id,
            'action' => 'produce.resubmitted',
            'subject_id' => $listing->id,
        ]);
    }

    public function test_farmer_can_upload_listing_images_and_receive_urls(): void
    {
        $farmer = $this->createFarmer();

        $response = $this->withHeaders($this->authHeaders($farmer) + ['Accept' => 'application/json'])
            ->post('/api/farmer/produce', $this->listingPayload($farmer->farmerProfile, [
                'images' => [
                    UploadedFile::fake()->image('tomatoes-one.jpg', 1200, 800),
                    UploadedFile::fake()->image('tomatoes-two.png', 800, 600),
                ],
            ]))
            ->assertCreated()
            ->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.images.0.original_name', 'tomatoes-one.jpg')
            ->assertJsonPath('data.images.1.original_name', 'tomatoes-two.png');

        $listingId = $response->json('data.id');
        $images = ProduceListingImage::query()->where('produce_listing_id', $listingId)->orderBy('sort_order')->get();
        $this->assertCount(2, $images);

        foreach ($images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }

        $this->assertStringContainsString(
            "/storage/produce/{$listingId}/",
            $response->json('data.images.0.url')
        );
    }

    public function test_updating_a_listing_can_remove_existing_images_and_blocks_more_than_five(): void
    {
        $farmer = $this->createFarmer();
        $headers = $this->authHeaders($farmer) + ['Accept' => 'application/json'];

        $five = [];
        for ($i = 0; $i < 5; $i++) {
            $five[] = UploadedFile::fake()->image("produce-{$i}.jpg", 600, 400);
        }

        $listingId = $this->withHeaders($headers)
            ->post('/api/farmer/produce', $this->listingPayload($farmer->farmerProfile, ['images' => $five]))
            ->assertCreated()
            ->json('data.id');

        $images = ProduceListingImage::query()->where('produce_listing_id', $listingId)->orderBy('id')->get();
        $this->assertCount(5, $images);

        $this->withHeaders($headers)
            ->post("/api/farmer/produce/{$listingId}", array_merge($this->listingPayload($farmer->farmerProfile), [
                '_method' => 'PUT',
                'images' => [UploadedFile::fake()->image('extra.jpg', 600, 400)],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images');

        $this->withHeaders($headers)
            ->post("/api/farmer/produce/{$listingId}", array_merge($this->listingPayload($farmer->farmerProfile), [
                '_method' => 'PUT',
                'title' => 'Updated Through Multipart',
                'remove_image_ids' => [$images[0]->id, $images[1]->id],
                'images' => [UploadedFile::fake()->image('replacement.webp', 600, 400)],
            ]))
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Through Multipart')
            ->assertJsonCount(4, 'data.images');

        Storage::disk('public')->assertMissing($images[0]->path);
        Storage::disk('public')->assertMissing($images[1]->path);
        Storage::disk('public')->assertExists($images[2]->path);
        $this->assertDatabaseMissing('produce_listing_images', ['id' => $images[0]->id]);
        $this->assertSame(4, ProduceListingImage::query()->where('produce_listing_id', $listingId)->count());
    }

    public function test_farmer_can_delete_a_listing_and_its_images_are_removed_from_storage(): void
    {
        $farmer = $this->createFarmer();
        $headers = $this->authHeaders($farmer) + ['Accept' => 'application/json'];

        $listingId = $this->withHeaders($headers)
            ->post('/api/farmer/produce', $this->listingPayload($farmer->farmerProfile, [
                'images' => [UploadedFile::fake()->image('photo.jpg', 600, 400)],
            ]))
            ->assertCreated()
            ->json('data.id');

        $image = ProduceListingImage::query()->where('produce_listing_id', $listingId)->firstOrFail();
        Storage::disk('public')->assertExists($image->path);

        $this->withHeaders($headers)
            ->deleteJson("/api/farmer/produce/{$listingId}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Produce listing removed successfully.');

        Storage::disk('public')->assertMissing($image->path);
        $this->assertDatabaseMissing('produce_listings', ['id' => $listingId]);
        $this->assertDatabaseMissing('produce_listing_images', ['id' => $image->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $farmer->id,
            'action' => 'produce.deleted',
            'subject_id' => $farmer->farmerProfile->id,
            'subject_type' => FarmerProfile::class,
        ]);
    }

    public function test_deleting_a_farm_also_removes_its_produce_listings_and_listing_images(): void
    {
        $farmer = $this->createFarmer();
        $headers = $this->authHeaders($farmer) + ['Accept' => 'application/json'];
        $secondFarm = $farmer->farmerProfile->farms()->create([
            'farm_name' => 'Second Farm',
            'total_land_area' => 2,
            'land_unit' => 'acre',
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
            'is_primary' => false,
        ]);

        $listingId = $this->withHeaders($headers)
            ->post('/api/farmer/produce', $this->listingPayload($farmer->farmerProfile, [
                'farm_id' => $secondFarm->id,
                'images' => [UploadedFile::fake()->image('photo.jpg', 600, 400)],
            ]))
            ->assertCreated()
            ->json('data.id');

        $image = ProduceListingImage::query()->where('produce_listing_id', $listingId)->firstOrFail();

        $this->withHeaders($headers)
            ->deleteJson("/api/farms/{$secondFarm->id}")
            ->assertOk();

        Storage::disk('public')->assertMissing($image->path);
        $this->assertDatabaseMissing('produce_listings', ['id' => $listingId]);
        $this->assertDatabaseMissing('produce_listing_images', ['id' => $image->id]);
        $this->assertSame(0, ProduceListing::query()->count());
    }

    public function test_non_farmers_guests_and_profiles_missing_a_farmer_profile_cannot_manage_listings(): void
    {
        $this->getJson('/api/farmer/produce')->assertUnauthorized();
        $this->postJson('/api/farmer/produce', [])->assertUnauthorized();

        $buyer = $this->createBuyer();
        $farmer = $this->createFarmer();
        $listing = $this->createProduceListing($farmer->farmerProfile);

        $this->withHeaders($this->authHeaders($buyer))->getJson('/api/farmer/produce')->assertForbidden();
        $this->withHeaders($this->authHeaders($buyer))
            ->postJson('/api/farmer/produce', ['title' => 'Nope'])
            ->assertForbidden();
        $this->withHeaders($this->authHeaders($buyer))
            ->deleteJson("/api/farmer/produce/{$listing->id}")
            ->assertForbidden();

        $farmerRole = Role::query()->where('name', 'farmer')->firstOrFail();
        $farmerWithoutProfile = User::factory()->create();
        $farmerWithoutProfile->roles()->attach($farmerRole);

        $this->withHeaders($this->authHeaders($farmerWithoutProfile))
            ->getJson('/api/farmer/produce')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_pending_farmer_can_prepare_listings_but_they_stay_hidden_from_the_marketplace(): void
    {
        $pendingFarmer = $this->createFarmer([], [], VerificationStatus::Pending);

        $listingId = $this->withHeaders($this->authHeaders($pendingFarmer))
            ->postJson('/api/farmer/produce', $this->listingPayload($pendingFarmer->farmerProfile))
            ->assertCreated()
            ->json('data.id');

        $listing = ProduceListing::query()->findOrFail($listingId);
        $listing->update([
            'status' => ListingStatus::Approved,
            'approved_at' => now(),
        ]);

        $this->withHeaders($this->authHeaders($pendingFarmer))
            ->getJson('/api/farmer/produce')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'approved')
            ->assertJsonPath('data.0.is_publicly_visible', false);

        $this->getJson('/api/produce')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson("/api/produce/{$listingId}")->assertNotFound();
    }
}
