<?php

namespace Tests\Feature;

use App\Enums\VerificationStatus;
use App\Models\District;
use App\Models\State;
use App\Models\Taluka;
use App\Models\Village;
use Tests\Support\FoundationTestCase;

class PublicApiTest extends FoundationTestCase
{
    public function test_states_are_listed_alphabetically(): void
    {
        State::query()->create(['name' => 'Gujarat', 'code' => 'GJ', 'is_active' => true]);
        State::query()->create(['name' => 'Goa', 'code' => 'GA', 'is_active' => true]);
        State::query()->create(['name' => 'Hidden State', 'code' => 'HS', 'is_active' => false]);

        $this->getJson('/api/locations/states')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.code', 'GA')
            ->assertJsonPath('data.1.code', 'GJ')
            ->assertJsonPath('data.2.code', 'MH');
    }

    public function test_dependent_location_endpoints_follow_the_hierarchy(): void
    {
        $state = State::query()->where('code', 'MH')->firstOrFail();
        $pune = District::query()->where('name', 'Pune')->firstOrFail();
        $haveli = Taluka::query()->where('district_id', $pune->id)->where('name', 'Haveli')->firstOrFail();

        $this->getJson("/api/locations/states/{$state->id}/districts")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Nashik')
            ->assertJsonPath('data.1.name', 'Pune');

        $this->getJson("/api/locations/districts/{$pune->id}/talukas")
            ->assertOk()
            ->assertJsonCount(14, 'data')
            ->assertJsonFragment(['name' => 'Haveli'])
            ->assertJsonMissing(['name' => 'Dindori']);

        $this->getJson("/api/locations/talukas/{$haveli->id}/villages")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.taluka_id', $haveli->id);
    }

    public function test_missing_location_resources_return_json_404(): void
    {
        foreach ([
            '/api/locations/states/999999/districts',
            '/api/locations/districts/999999/talukas',
            '/api/locations/talukas/999999/villages',
        ] as $uri) {
            $this->getJson($uri)
                ->assertNotFound()
                ->assertJsonPath('success', false)
                ->assertJsonPath('message', 'The requested resource was not found.');
        }
    }

    public function test_full_maharashtra_seed_dataset_has_expected_rows(): void
    {
        $path = database_path('data/maharashtra_locations.csv');
        $handle = fopen($path, 'rb');
        $this->assertNotFalse($handle);
        fgetcsv($handle); // header

        $districts = [];
        $talukas = [];
        $villages = 0;

        while (($row = fgetcsv($handle)) !== false) {
            [$district, $taluka, $village] = array_map('trim', array_slice($row, 0, 3));
            $districts[$district] = true;
            if ($taluka !== '') {
                $talukas[$district.'|'.$taluka] = true;
            }
            if ($village !== '') {
                $villages++;
            }
        }

        fclose($handle);

        $this->assertCount(36, $districts);
        $this->assertCount(358, $talukas);
        $this->assertSame(44810, $villages);

        // In the test environment the seeder only imports Pune and Nashik.
        $this->assertSame(2, District::query()->count());
        $this->assertGreaterThan(0, Village::query()->count());
    }

    public function test_public_farmers_directory_lists_only_approved_farmers(): void
    {
        $approved = $this->createFarmer(['name' => 'Ramesh Patil', 'email' => 'ramesh.public@example.test']);
        $this->createFarmer(['name' => 'Pending Farmer'], [], VerificationStatus::Pending);
        $this->createFarmer(['name' => 'Rejected Farmer'], ['rejection_reason' => 'Private reason'], VerificationStatus::Rejected);

        $response = $this->getJson('/api/farmers')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Ramesh Patil')
            ->assertJsonPath('data.0.verification_status', 'approved')
            ->assertJsonPath('data.0.farms.0.farm_name', 'Test Farm')
            ->assertJsonPath('meta.total', 1);

        // Review-only information is not exposed publicly.
        $this->assertArrayNotHasKey('rejection_reason', $response->json('data.0'));
        $this->assertNotNull($response->json('links'));
        $this->assertSame($approved->id, $response->json('data.0.user_id'));
    }

    public function test_public_farmers_directory_supports_search_and_filters(): void
    {
        $puneFarmer = $this->createFarmer(
            ['name' => 'Ramesh Patil'],
            ['farming_type' => 'organic', 'primary_crops' => ['Mango', 'Banana']]
        );
        $puneFarmer->farmerProfile->farms()->create([
            'farm_name' => 'Sahyadri Orchard',
            'total_land_area' => 2,
            'land_unit' => 'acre',
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
            'is_primary' => false,
        ]);

        $nashikFarmer = $this->createFarmer(
            ['name' => 'Sunita Jadhav'],
            [
                'state_id' => $this->nashik['state_id'],
                'district_id' => $this->nashik['district_id'],
                'taluka_id' => $this->nashik['taluka_id'],
                'village_id' => $this->nashik['village_id'],
                'farming_type' => 'natural',
                'primary_crops' => ['Grapes'],
            ]
        );

        $this->getJson('/api/farmers?search=Sahyadri')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Ramesh Patil');

        $this->getJson('/api/farmers?search=Grapes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Sunita Jadhav');

        $this->getJson('/api/farmers?farming_type=natural')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_id', $nashikFarmer->id);

        $this->getJson('/api/farmers?district_id='.$this->pune['district_id'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_id', $puneFarmer->id);

        $this->getJson('/api/farmers?taluka_id='.$this->nashik['taluka_id'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Sunita Jadhav');

        $this->getJson('/api/farmers?search=NoSuchFarmer')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_public_farmers_directory_paginates(): void
    {
        foreach (range(1, 5) as $index) {
            $this->createFarmer(['name' => "Farmer {$index}"]);
        }

        $this->getJson('/api/farmers?per_page=3')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 3)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('links.next', fn ($link) => is_string($link) && str_contains($link, 'page=2'));

        $this->getJson('/api/farmers?page=2&per_page=3')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_public_farmer_detail_can_be_viewed_but_pending_and_rejected_are_hidden(): void
    {
        $approved = $this->createFarmer(['name' => 'Ramesh Patil']);
        $pending = $this->createFarmer([], ['rejection_reason' => 'Not public'], VerificationStatus::Pending);
        $rejected = $this->createFarmer([], ['rejection_reason' => 'Rejected reason'], VerificationStatus::Rejected);

        $response = $this->getJson("/api/farmers/{$approved->farmerProfile->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.name', 'Ramesh Patil')
            ->assertJsonPath('data.user_id', $approved->id)
            ->assertJsonPath('data.farming_type', 'organic')
            ->assertJsonPath('data.farms.0.farm_name', 'Test Farm')
            ->assertJsonPath('data.farms.0.location.district', 'Pune');

        $this->assertArrayNotHasKey('rejection_reason', $response->json('data'));

        $this->getJson("/api/farmers/{$pending->farmerProfile->id}")->assertNotFound();
        $this->getJson("/api/farmers/{$rejected->farmerProfile->id}")->assertNotFound();
        $this->getJson('/api/farmers/999999')->assertNotFound()->assertJsonPath('success', false);
    }

    public function test_public_directory_never_exposes_password_or_tokens(): void
    {
        $this->createFarmer();

        $content = $this->getJson('/api/farmers')->assertOk()->getContent();

        $this->assertStringNotContainsString('password', $content);
        $this->assertStringNotContainsString('remember_token', $content);
        $this->assertStringNotContainsString('personal_access_tokens', $content);
    }
}
