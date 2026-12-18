<?php

namespace Tests\Feature;

use App\Enums\LandUnit;
use App\Models\Farm;
use App\Models\FarmImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FoundationTestCase;

class FarmTest extends FoundationTestCase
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
    private function farmPayload(array $overrides = []): array
    {
        return array_merge([
            'farm_name' => 'Sahyadri Orchard',
            'total_land_area' => 2.75,
            'land_unit' => 'acre',
            'irrigation_type' => 'drip',
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
            'address' => 'Survey No. 12, Haveli',
        ], $overrides);
    }

    public function test_farmer_sees_only_own_farms_with_primary_first(): void
    {
        $farmer = $this->createFarmer([], ['primary_crops' => ['Mango']]);
        $farmer->farmerProfile->farms()->create(array_merge($this->farmPayload([
            'farm_name' => 'Second Farm',
            'is_primary' => false,
        ]), []));

        $other = $this->createFarmer();

        $response = $this->withHeaders($this->authHeaders($farmer))
            ->getJson('/api/farms')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.farm_name', 'Test Farm')
            ->assertJsonPath('data.0.is_primary', true)
            ->assertJsonPath('data.1.farm_name', 'Second Farm')
            ->assertJsonPath('data.0.location.district', 'Pune');

        $this->assertNotContains($other->id, collect($response->json('data'))->pluck('id')->all());
    }

    public function test_first_farm_is_automatically_primary_when_farmer_has_no_farms(): void
    {
        $farmer = $this->createFarmer([], [], withFarm: false);

        $this->withHeaders($this->authHeaders($farmer))
            ->postJson('/api/farms', $this->farmPayload(['is_primary' => false]))
            ->assertCreated()
            ->assertJsonPath('data.farm_name', 'Sahyadri Orchard')
            ->assertJsonPath('data.is_primary', true)
            ->assertJsonPath('data.total_land_area', 2.75)
            ->assertJsonPath('data.land_unit', 'acre')
            ->assertJsonPath('data.irrigation_type', 'drip');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $farmer->id,
            'action' => 'farm.created',
        ]);
    }

    public function test_creating_a_primary_farm_demotes_the_previous_primary(): void
    {
        $farmer = $this->createFarmer();
        $firstFarm = $farmer->farmerProfile->farms()->firstOrFail();

        $this->withHeaders($this->authHeaders($farmer))
            ->postJson('/api/farms', $this->farmPayload(['farm_name' => 'New Primary', 'is_primary' => true]))
            ->assertCreated()
            ->assertJsonPath('data.is_primary', true);

        $this->assertFalse($firstFarm->fresh()->is_primary);
        $this->assertSame(1, $farmer->farmerProfile->farms()->where('is_primary', true)->count());
    }

    public function test_farm_creation_validates_required_fields_enums_area_and_location_hierarchy(): void
    {
        $farmer = $this->createFarmer();
        $headers = $this->authHeaders($farmer);

        $this->withHeaders($headers)->postJson('/api/farms', [
            'farm_name' => '',
            'total_land_area' => 0,
            'land_unit' => 'bigha',
            'irrigation_type' => 'flood',
            'district_id' => $this->nashik['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['farm_name', 'total_land_area', 'land_unit', 'state_id', 'taluka_id', 'irrigation_type'])
            ->assertJsonPath('success', false);
    }

    public function test_farmer_cannot_view_update_or_delete_another_farmers_farm(): void
    {
        $owner = $this->createFarmer();
        $intruder = $this->createFarmer();
        $farm = $owner->farmerProfile->farms()->firstOrFail();
        $headers = $this->authHeaders($intruder);

        $this->withHeaders($headers)->getJson("/api/farms/{$farm->id}")->assertNotFound();
        $this->withHeaders($headers)->putJson("/api/farms/{$farm->id}", $this->farmPayload())->assertNotFound();
        $this->withHeaders($headers)->deleteJson("/api/farms/{$farm->id}")->assertNotFound();

        $this->assertDatabaseHas('farms', ['id' => $farm->id, 'farm_name' => $farm->farm_name]);
    }

    public function test_farmer_can_update_a_farm_and_switch_primary_flag(): void
    {
        $farmer = $this->createFarmer();
        $firstFarm = $farmer->farmerProfile->farms()->firstOrFail();
        $secondFarm = $farmer->farmerProfile->farms()->create(array_merge($this->farmPayload([
            'farm_name' => 'Second Farm',
            'is_primary' => false,
        ]), ['state_id' => $this->nashik['state_id'], 'district_id' => $this->nashik['district_id'], 'taluka_id' => $this->nashik['taluka_id'], 'village_id' => $this->nashik['village_id']]));
        $headers = $this->authHeaders($farmer);

        $this->withHeaders($headers)->getJson("/api/farms/{$secondFarm->id}")
            ->assertOk()
            ->assertJsonPath('data.farm_name', 'Second Farm')
            ->assertJsonPath('data.location.district', 'Nashik');

        $this->withHeaders($headers)->putJson("/api/farms/{$secondFarm->id}", $this->farmPayload([
            'farm_name' => 'Renamed Farm',
            'total_land_area' => 6,
            'land_unit' => 'hectare',
            'irrigation_type' => null,
            'is_primary' => true,
        ]))->assertOk()
            ->assertJsonPath('data.farm_name', 'Renamed Farm')
            ->assertJsonPath('data.total_land_area', 6)
            ->assertJsonPath('data.land_unit', 'hectare')
            ->assertJsonPath('data.irrigation_type', null)
            ->assertJsonPath('data.is_primary', true);

        $this->assertFalse($firstFarm->fresh()->is_primary);
        $this->assertTrue($secondFarm->fresh()->is_primary);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $farmer->id,
            'action' => 'farm.updated',
        ]);
    }

    public function test_primary_farm_cannot_be_demoted_by_updating_is_primary_false(): void
    {
        $farmer = $this->createFarmer();
        $primary = $farmer->farmerProfile->farms()->firstOrFail();

        $this->withHeaders($this->authHeaders($farmer))
            ->putJson("/api/farms/{$primary->id}", $this->farmPayload(['is_primary' => false]))
            ->assertOk()
            ->assertJsonPath('data.is_primary', true);
    }

    public function test_farmer_can_upload_farm_images_and_receive_urls(): void
    {
        $farmer = $this->createFarmer();

        $response = $this->withHeaders($this->authHeaders($farmer))
            ->post('/api/farms', $this->farmPayload([
                'images' => [
                    UploadedFile::fake()->image('field-one.jpg', 1200, 800),
                    UploadedFile::fake()->image('field-two.png', 800, 600),
                ],
            ]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.images.0.original_name', 'field-one.jpg')
            ->assertJsonPath('data.images.1.original_name', 'field-two.png');

        $farmId = $response->json('data.id');
        $images = FarmImage::query()->where('farm_id', $farmId)->orderBy('sort_order')->get();
        $this->assertCount(2, $images);

        foreach ($images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }

        $this->assertStringContainsString('/storage/farms/'.$farmId.'/', $response->json('data.images.0.url'));
    }

    public function test_farm_image_validation_rejects_invalid_files_and_more_than_five_images(): void
    {
        $farmer = $this->createFarmer();
        $headers = ['Accept' => 'application/json'];

        $this->withHeaders($this->authHeaders($farmer) + $headers)
            ->post('/api/farms', $this->farmPayload([
                'images' => [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images.0');

        $six = [];
        for ($i = 0; $i < 6; $i++) {
            $six[] = UploadedFile::fake()->image("field-{$i}.jpg", 600, 400);
        }

        $this->withHeaders($this->authHeaders($farmer) + $headers)
            ->post('/api/farms', $this->farmPayload(['images' => $six]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images');

        $this->assertSame(0, FarmImage::query()->count());
    }

    public function test_updating_a_farm_can_remove_existing_images_and_adding_beyond_five_is_blocked(): void
    {
        $farmer = $this->createFarmer();
        $headers = ['Accept' => 'application/json'];

        $five = [];
        for ($i = 0; $i < 5; $i++) {
            $five[] = UploadedFile::fake()->image("field-{$i}.jpg", 600, 400);
        }

        $farmId = $this->withHeaders($this->authHeaders($farmer) + $headers)
            ->post('/api/farms', $this->farmPayload(['images' => $five]))
            ->assertCreated()
            ->json('data.id');

        $images = FarmImage::query()->where('farm_id', $farmId)->orderBy('id')->get();

        // Adding one more without removing any exceeds the limit.
        $this->withHeaders($this->authHeaders($farmer) + $headers)
            ->post("/api/farms/{$farmId}", array_merge($this->farmPayload(), [
                '_method' => 'PUT',
                'images' => [UploadedFile::fake()->image('extra.jpg', 600, 400)],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images');

        // Removing two and adding one keeps the farm at four photos.
        $this->withHeaders($this->authHeaders($farmer) + $headers)
            ->post("/api/farms/{$farmId}", array_merge($this->farmPayload(), [
                '_method' => 'PUT',
                'remove_image_ids' => [$images[0]->id, $images[1]->id],
                'images' => [UploadedFile::fake()->image('replacement.webp', 600, 400)],
            ]))
            ->assertOk()
            ->assertJsonCount(4, 'data.images');

        Storage::disk('public')->assertMissing($images[0]->path);
        Storage::disk('public')->assertMissing($images[1]->path);
        Storage::disk('public')->assertExists($images[2]->path);
        $this->assertDatabaseMissing('farm_images', ['id' => $images[0]->id]);
        $this->assertSame(4, FarmImage::query()->where('farm_id', $farmId)->count());
    }

    public function test_deleting_the_primary_farm_promotes_the_oldest_remaining_farm(): void
    {
        $farmer = $this->createFarmer();
        $primary = $farmer->farmerProfile->farms()->firstOrFail();
        $second = $farmer->farmerProfile->farms()->create($this->farmPayload(['farm_name' => 'Second Farm', 'is_primary' => false]));
        $third = $farmer->farmerProfile->farms()->create($this->farmPayload(['farm_name' => 'Third Farm', 'is_primary' => false]));

        $this->withHeaders($this->authHeaders($farmer))
            ->deleteJson("/api/farms/{$primary->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('farms', ['id' => $primary->id]);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertFalse($third->fresh()->is_primary);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $farmer->id, 'action' => 'farm.deleted']);
    }

    public function test_deleting_the_last_farm_is_blocked_and_images_are_removed_with_the_farm(): void
    {
        $farmer = $this->createFarmer();
        $headers = ['Accept' => 'application/json'];

        // Add a second farm with an image, then delete it (not primary).
        $secondId = $this->withHeaders($this->authHeaders($farmer) + $headers)
            ->post('/api/farms', $this->farmPayload([
                'farm_name' => 'Temporary Farm',
                'images' => [UploadedFile::fake()->image('temp.jpg', 600, 400)],
            ]))
            ->assertCreated()
            ->json('data.id');

        $image = FarmImage::query()->where('farm_id', $secondId)->firstOrFail();

        $this->withHeaders($this->authHeaders($farmer))
            ->deleteJson("/api/farms/{$secondId}")
            ->assertOk();

        Storage::disk('public')->assertMissing($image->path);
        $this->assertDatabaseMissing('farm_images', ['id' => $image->id]);

        $lastFarm = $farmer->farmerProfile->farms()->firstOrFail();

        $this->withHeaders($this->authHeaders($farmer))
            ->deleteJson("/api/farms/{$lastFarm->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('farm');

        $this->assertSame(1, $farmer->farmerProfile->farms()->count());
        $this->assertTrue($lastFarm->fresh()->is_primary);
    }

    public function test_farm_deletion_removes_files_from_storage(): void
    {
        $farmer = $this->createFarmer();
        $headers = ['Accept' => 'application/json'];

        $farmId = $this->withHeaders($this->authHeaders($farmer) + $headers)
            ->post('/api/farms', $this->farmPayload([
                'farm_name' => 'Photo Farm',
                'images' => [UploadedFile::fake()->image('photo.jpg', 600, 400)],
            ]))
            ->assertCreated()
            ->json('data.id');

        $image = FarmImage::query()->where('farm_id', $farmId)->firstOrFail();
        Storage::disk('public')->assertExists($image->path);

        $this->withHeaders($this->authHeaders($farmer))
            ->deleteJson("/api/farms/{$farmId}")
            ->assertOk();

        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_farmer_without_farmer_profile_gets_404_on_farm_endpoints(): void
    {
        $user = User::factory()->create();
        $farmerRole = \App\Models\Role::query()->where('name', 'farmer')->firstOrFail();
        $user->roles()->attach($farmerRole);

        $this->withHeaders($this->authHeaders($user))
            ->getJson('/api/farms')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }
}
