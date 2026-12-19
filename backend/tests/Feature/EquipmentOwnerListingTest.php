<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Models\EquipmentCategory;
use App\Models\EquipmentListing;
use App\Models\EquipmentListingImage;
use App\Models\EquipmentOwnerProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FoundationTestCase;

class EquipmentOwnerListingTest extends FoundationTestCase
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
    private function listingPayload(array $overrides = []): array
    {
        $category = EquipmentCategory::query()->where('slug', 'tractor')->firstOrFail();

        return array_merge([
            'equipment_category_id' => $category->id,
            'title' => 'Mahindra 575 DI Tractor',
            'description' => 'Well-maintained tractor available for daily farm work.',
            'brand' => 'Mahindra',
            'model' => '575 DI',
            'price_per_day' => 1800,
            'is_available' => true,
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
        ], $overrides);
    }

    public function test_owner_creates_a_listing_that_starts_pending_and_logs_activity(): void
    {
        $owner = $this->createEquipmentOwner();

        $response = $this->withHeaders($this->authHeaders($owner))
            ->postJson('/api/equipment-owner/equipment', $this->listingPayload([
                'title' => '  Mahindra 575 DI Tractor  ',
                'brand' => '  Mahindra  ',
                'model' => '  575 DI  ',
            ]))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Equipment listing submitted for review.')
            ->assertJsonPath('data.title', 'Mahindra 575 DI Tractor')
            ->assertJsonPath('data.brand', 'Mahindra')
            ->assertJsonPath('data.model', '575 DI')
            ->assertJsonPath('data.description', 'Well-maintained tractor available for daily farm work.')
            ->assertJsonPath('data.price_per_day', 1800)
            ->assertJsonPath('data.is_available', true)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.status_label', 'Pending review')
            ->assertJsonPath('data.is_publicly_visible', false)
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.category.name', 'Tractor')
            ->assertJsonPath('data.equipment_owner_profile.business_name', 'Test Farm Equipment')
            ->assertJsonPath('data.location.district', 'Pune')
            ->assertJsonPath('data.images', []);

        $listing = EquipmentListing::query()->findOrFail($response->json('data.id'));
        $this->assertSame($owner->equipmentOwnerProfile->id, $listing->equipment_owner_profile_id);
        $this->assertSame(ListingStatus::Pending, $listing->status);
        $this->assertNull($listing->reviewed_by);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'equipment.created',
            'subject_id' => $listing->id,
        ]);

        $this->withHeaders($this->authHeaders($owner))
            ->getJson('/api/equipment-owner/equipment')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('message', 'Your equipment listings loaded.')
            ->assertJsonPath('data.0.id', $listing->id);
    }

    public function test_listing_creation_validates_required_fields_category_location_and_images(): void
    {
        $owner = $this->createEquipmentOwner();
        $headers = $this->authHeaders($owner) + ['Accept' => 'application/json'];
        $inactiveCategory = EquipmentCategory::query()->create([
            'name' => 'Inactive Category',
            'slug' => 'inactive-equipment-category',
            'is_active' => false,
            'sort_order' => 50,
        ]);

        $this->withHeaders($headers)->postJson('/api/equipment-owner/equipment', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors([
                'equipment_category_id',
                'title',
                'description',
                'price_per_day',
                'state_id',
                'district_id',
                'taluka_id',
                'village_id',
            ]);

        $this->withHeaders($headers)->postJson('/api/equipment-owner/equipment', $this->listingPayload([
            'equipment_category_id' => $inactiveCategory->id,
            'title' => str_repeat('a', 121),
            'description' => 'short',
            'brand' => str_repeat('b', 81),
            'model' => str_repeat('c', 81),
            'price_per_day' => 0,
            'images' => [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors([
                'equipment_category_id',
                'title',
                'description',
                'brand',
                'model',
                'price_per_day',
                'images.0',
            ]);

        // Location hierarchy must be consistent.
        $this->withHeaders($headers)->postJson('/api/equipment-owner/equipment', $this->listingPayload([
            'district_id' => $this->nashik['district_id'],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('taluka_id');

        $this->withHeaders($headers)->postJson('/api/equipment-owner/equipment', $this->listingPayload([
            'village_id' => $this->nashik['village_id'],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('village_id');

        $six = [];
        for ($i = 0; $i < 6; $i++) {
            $six[] = UploadedFile::fake()->image("equipment-{$i}.jpg", 600, 400);
        }

        $this->withHeaders($headers)->post('/api/equipment-owner/equipment', $this->listingPayload([
            'images' => $six,
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('images');

        $this->assertSame(0, EquipmentListing::query()->count());
        $this->assertSame(0, EquipmentListingImage::query()->count());
    }

    public function test_owner_only_sees_and_manages_own_listings(): void
    {
        $owner = $this->createEquipmentOwner();
        $intruder = $this->createEquipmentOwner();
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);
        $headers = $this->authHeaders($intruder);

        $this->withHeaders($headers)->getJson('/api/equipment-owner/equipment')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withHeaders($headers)
            ->putJson("/api/equipment-owner/equipment/{$listing->id}", $this->listingPayload())
            ->assertNotFound();

        $this->withHeaders($headers)
            ->deleteJson("/api/equipment-owner/equipment/{$listing->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('equipment_listings', [
            'id' => $listing->id,
            'title' => 'Mahindra Tractor',
        ]);
    }

    public function test_owner_updates_pending_approved_and_rejected_listings_correctly(): void
    {
        $owner = $this->createEquipmentOwner();
        $admin = $this->createAdmin();
        $headers = $this->authHeaders($owner);

        // Pending stays pending.
        $pending = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'status' => ListingStatus::Pending,
            'approved_at' => null,
        ]);

        $this->withHeaders($headers)
            ->putJson("/api/equipment-owner/equipment/{$pending->id}", $this->listingPayload([
                'title' => '  Updated Pending Tractor  ',
                'price_per_day' => 2000,
                'is_available' => false,
            ]))
            ->assertOk()
            ->assertJsonPath('message', 'Equipment listing updated successfully.')
            ->assertJsonPath('data.title', 'Updated Pending Tractor')
            ->assertJsonPath('data.price_per_day', 2000)
            ->assertJsonPath('data.is_available', false)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.is_publicly_visible', false);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'equipment.updated',
            'subject_id' => $pending->id,
        ]);

        // Approved stays approved and keeps its approval timestamp.
        $approved = $this->createEquipmentListing($owner->equipmentOwnerProfile);
        $approvedAt = $approved->approved_at?->toIso8601String();

        $this->withHeaders($headers)
            ->putJson("/api/equipment-owner/equipment/{$approved->id}", $this->listingPayload([
                'title' => 'Premium Tractor',
                'price_per_day' => 2200,
            ]))
            ->assertOk()
            ->assertJsonPath('message', 'Equipment listing updated successfully.')
            ->assertJsonPath('data.title', 'Premium Tractor')
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.is_publicly_visible', true)
            ->assertJsonPath('data.approved_at', $approvedAt);

        $this->getJson("/api/equipment/{$approved->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Premium Tractor')
            ->assertJsonPath('data.price_per_day', 2200);

        // Marking approved equipment unavailable hides it from the catalog.
        $this->withHeaders($headers)
            ->putJson("/api/equipment-owner/equipment/{$approved->id}", $this->listingPayload([
                'title' => 'Premium Tractor',
                'price_per_day' => 2200,
                'is_available' => false,
            ]))
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.is_available', false)
            ->assertJsonPath('data.is_publicly_visible', false);

        $this->getJson('/api/equipment')->assertOk()->assertJsonPath('meta.total', 0);

        // Editing a rejected listing resubmits it for review.
        $rejected = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Rejected Rotavator',
            'status' => ListingStatus::Rejected,
            'approved_at' => null,
            'rejected_at' => now(),
            'rejection_reason' => 'Please add clearer photos.',
            'reviewed_by' => $admin->id,
        ]);

        $this->withHeaders($headers)
            ->putJson("/api/equipment-owner/equipment/{$rejected->id}", $this->listingPayload([
                'title' => 'Resubmitted Rotavator',
                'description' => 'Updated description with model details and clear pickup instructions.',
            ]))
            ->assertOk()
            ->assertJsonPath('message', 'Equipment listing updated and resubmitted for review.')
            ->assertJsonPath('data.title', 'Resubmitted Rotavator')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.rejected_at', null)
            ->assertJsonPath('data.approved_at', null);

        $this->assertDatabaseHas('equipment_listings', [
            'id' => $rejected->id,
            'status' => 'pending',
            'rejection_reason' => null,
            'rejected_at' => null,
            'approved_at' => null,
            'reviewed_by' => null,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'equipment.resubmitted',
            'subject_id' => $rejected->id,
        ]);
    }

    public function test_owner_can_upload_listing_images_and_receive_urls(): void
    {
        $owner = $this->createEquipmentOwner();

        $response = $this->withHeaders($this->authHeaders($owner) + ['Accept' => 'application/json'])
            ->post('/api/equipment-owner/equipment', $this->listingPayload([
                'images' => [
                    UploadedFile::fake()->image('tractor-one.jpg', 1200, 800),
                    UploadedFile::fake()->image('tractor-two.png', 800, 600),
                ],
            ]))
            ->assertCreated()
            ->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.images.0.original_name', 'tractor-one.jpg')
            ->assertJsonPath('data.images.1.original_name', 'tractor-two.png');

        $listingId = $response->json('data.id');
        $images = EquipmentListingImage::query()
            ->where('equipment_listing_id', $listingId)
            ->orderBy('sort_order')
            ->get();
        $this->assertCount(2, $images);

        foreach ($images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }

        $this->assertStringContainsString(
            "/storage/equipment/{$listingId}/",
            $response->json('data.images.0.url')
        );
    }

    public function test_updating_a_listing_can_remove_existing_images_and_blocks_more_than_five(): void
    {
        $owner = $this->createEquipmentOwner();
        $headers = $this->authHeaders($owner) + ['Accept' => 'application/json'];

        $five = [];
        for ($i = 0; $i < 5; $i++) {
            $five[] = UploadedFile::fake()->image("equipment-{$i}.jpg", 600, 400);
        }

        $listingId = $this->withHeaders($headers)
            ->post('/api/equipment-owner/equipment', $this->listingPayload(['images' => $five]))
            ->assertCreated()
            ->json('data.id');

        $images = EquipmentListingImage::query()
            ->where('equipment_listing_id', $listingId)
            ->orderBy('id')
            ->get();
        $this->assertCount(5, $images);

        $this->withHeaders($headers)
            ->post("/api/equipment-owner/equipment/{$listingId}", array_merge($this->listingPayload(), [
                '_method' => 'PUT',
                'images' => [UploadedFile::fake()->image('extra.jpg', 600, 400)],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images');

        $this->withHeaders($headers)
            ->post("/api/equipment-owner/equipment/{$listingId}", array_merge($this->listingPayload(), [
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
        $this->assertDatabaseMissing('equipment_listing_images', ['id' => $images[0]->id]);
        $this->assertSame(4, EquipmentListingImage::query()->where('equipment_listing_id', $listingId)->count());
    }

    public function test_owner_can_delete_a_listing_and_its_images_are_removed_from_storage(): void
    {
        $owner = $this->createEquipmentOwner();
        $headers = $this->authHeaders($owner) + ['Accept' => 'application/json'];

        $listingId = $this->withHeaders($headers)
            ->post('/api/equipment-owner/equipment', $this->listingPayload([
                'images' => [UploadedFile::fake()->image('photo.jpg', 600, 400)],
            ]))
            ->assertCreated()
            ->json('data.id');

        $image = EquipmentListingImage::query()->where('equipment_listing_id', $listingId)->firstOrFail();
        Storage::disk('public')->assertExists($image->path);

        $this->withHeaders($headers)
            ->deleteJson("/api/equipment-owner/equipment/{$listingId}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Equipment listing removed successfully.');

        Storage::disk('public')->assertMissing($image->path);
        $this->assertDatabaseMissing('equipment_listings', ['id' => $listingId]);
        $this->assertDatabaseMissing('equipment_listing_images', ['id' => $image->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'equipment.deleted',
            'subject_id' => $owner->equipmentOwnerProfile->id,
            'subject_type' => EquipmentOwnerProfile::class,
        ]);
    }

    public function test_owner_can_update_business_profile_and_location(): void
    {
        $owner = $this->createEquipmentOwner();

        $this->withHeaders($this->authHeaders($owner))
            ->putJson('/api/equipment-owner/profile', [
                'business_name' => '  Shinde Krishi Seva  ',
                'description' => '  Tractors, harvesters and implements on rent.  ',
                'contact_number' => '+91 98123 45678',
                'state_id' => $this->nashik['state_id'],
                'district_id' => $this->nashik['district_id'],
                'taluka_id' => $this->nashik['taluka_id'],
                'village_id' => $this->nashik['village_id'],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Equipment owner profile updated.')
            ->assertJsonPath('data.equipment_owner_profile.business_name', 'Shinde Krishi Seva')
            ->assertJsonPath('data.equipment_owner_profile.description', 'Tractors, harvesters and implements on rent.')
            ->assertJsonPath('data.equipment_owner_profile.contact_number', '9812345678')
            ->assertJsonPath('data.equipment_owner_profile.location.district', 'Nashik')
            ->assertJsonPath('data.equipment_owner_profile.location.taluka', 'Dindori');

        $this->assertDatabaseHas('equipment_owner_profiles', [
            'id' => $owner->equipmentOwnerProfile->id,
            'business_name' => 'Shinde Krishi Seva',
            'contact_number' => '9812345678',
            'district_id' => $this->nashik['district_id'],
        ]);

        $headers = $this->authHeaders($owner);

        $this->withHeaders($headers)
            ->putJson('/api/equipment-owner/profile', [
                'business_name' => '',
                'contact_number' => '12345',
                'state_id' => $this->pune['state_id'],
                'district_id' => $this->pune['district_id'],
                'taluka_id' => $this->pune['taluka_id'],
                'village_id' => $this->nashik['village_id'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['business_name', 'contact_number', 'village_id']);

        $farmer = $this->createFarmer();
        $this->withHeaders($this->authHeaders($farmer))
            ->putJson('/api/equipment-owner/profile', [])
            ->assertForbidden();
    }

    public function test_non_owners_guests_and_profiles_missing_an_owner_profile_cannot_manage_listings(): void
    {
        $this->getJson('/api/equipment-owner/equipment')->assertUnauthorized();
        $this->postJson('/api/equipment-owner/equipment', [])->assertUnauthorized();

        $owner = $this->createEquipmentOwner();
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile);
        $buyer = $this->createBuyer();
        $farmer = $this->createFarmer();

        foreach ([$buyer, $farmer] as $user) {
            $headers = $this->authHeaders($user);
            $this->withHeaders($headers)->getJson('/api/equipment-owner/equipment')->assertForbidden();
            $this->withHeaders($headers)
                ->postJson('/api/equipment-owner/equipment', $this->listingPayload())
                ->assertForbidden();
            $this->withHeaders($headers)
                ->putJson("/api/equipment-owner/equipment/{$listing->id}", $this->listingPayload())
                ->assertForbidden();
            $this->withHeaders($headers)
                ->deleteJson("/api/equipment-owner/equipment/{$listing->id}")
                ->assertForbidden();
        }

        $role = Role::query()->where('name', 'equipment_owner')->firstOrFail();
        $ownerWithoutProfile = User::factory()->create();
        $ownerWithoutProfile->roles()->attach($role);
        $profileHeaders = $this->authHeaders($ownerWithoutProfile);

        $this->withHeaders($profileHeaders)
            ->getJson('/api/equipment-owner/equipment')
            ->assertNotFound()
            ->assertJsonPath('success', false);
        $this->withHeaders($profileHeaders)
            ->postJson('/api/equipment-owner/equipment', $this->listingPayload())
            ->assertNotFound();
        $this->withHeaders($profileHeaders)
            ->putJson('/api/equipment-owner/profile', [
                'business_name' => 'Profileless Owner',
                'contact_number' => '9812345670',
                'state_id' => $this->pune['state_id'],
                'district_id' => $this->pune['district_id'],
                'taluka_id' => $this->pune['taluka_id'],
                'village_id' => $this->pune['village_id'],
            ])
            ->assertNotFound()
            ->assertJsonPath('message', 'The requested endpoint was not found.');
    }
}
