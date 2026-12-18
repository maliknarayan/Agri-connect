<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\State;
use App\Models\Taluka;
use App\Models\Village;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/maharashtra_locations.csv');

        if (! is_file($path)) {
            throw new RuntimeException("Location data file not found at {$path}.");
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Unable to open {$path}.");
        }

        /** @var array<string, array<string, list<string>>> $tree */
        $tree = [];
        $header = fgetcsv($handle);

        while (($row = fgetcsv($handle)) !== false) {
            if ($header === false || count($row) < 3) {
                continue;
            }

            [$district, $taluka, $village] = array_map('trim', array_slice($row, 0, 3));

            if ($district === '') {
                continue;
            }

            $tree[$district] ??= [];

            if ($taluka !== '') {
                $tree[$district][$taluka] ??= [];

                if ($village !== '') {
                    $tree[$district][$taluka][] = $village;
                }
            }
        }

        fclose($handle);

        $villageLimit = (int) env('LOCATION_SEED_VILLAGES_PER_TALUKA', 0);
        $districtFilter = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('LOCATION_SEED_DISTRICTS', ''))
        )));
        $now = now();

        DB::transaction(function () use ($tree, $villageLimit, $districtFilter, $now): void {
            $state = State::query()->firstOrCreate(
                ['code' => 'MH'],
                ['name' => 'Maharashtra', 'is_active' => true]
            );

            foreach ($tree as $districtName => $talukas) {
                if ($districtFilter !== [] && ! in_array($districtName, $districtFilter, true)) {
                    continue;
                }

                $district = District::query()->firstOrCreate([
                    'state_id' => $state->id,
                    'name' => $districtName,
                ]);

                $villageRows = [];

                foreach ($talukas as $talukaName => $villages) {
                    $taluka = Taluka::query()->firstOrCreate([
                        'district_id' => $district->id,
                        'name' => $talukaName,
                    ]);

                    $villagesToInsert = $villageLimit > 0
                        ? array_slice($villages, 0, $villageLimit)
                        : $villages;

                    foreach ($villagesToInsert as $villageName) {
                        $villageRows[] = [
                            'taluka_id' => $taluka->id,
                            'name' => $villageName,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if (count($villageRows) >= 1000) {
                        Village::query()->insertOrIgnore($villageRows);
                        $villageRows = [];
                    }
                }

                if ($villageRows !== []) {
                    Village::query()->insertOrIgnore($villageRows);
                }
            }
        });
    }
}
