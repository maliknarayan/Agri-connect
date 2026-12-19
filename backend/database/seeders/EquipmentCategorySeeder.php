<?php

namespace Database\Seeders;

use App\Models\EquipmentCategory;
use Illuminate\Database\Seeder;

/**
 * Master list of equipment categories. Safe to run in every environment.
 */
class EquipmentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Tractor', 'slug' => 'tractor', 'description' => 'Tractors for ploughing, tilling, sowing and hauling.', 'sort_order' => 1],
            ['name' => 'Harvester', 'slug' => 'harvester', 'description' => 'Combine harvesters and crop harvesting machines.', 'sort_order' => 2],
            ['name' => 'Rotavator', 'slug' => 'rotavator', 'description' => 'Rotary tillers and rotavators for seedbed preparation.', 'sort_order' => 3],
            ['name' => 'Seed Drill', 'slug' => 'seed-drill', 'description' => 'Seed drills and planters for precise sowing.', 'sort_order' => 4],
            ['name' => 'Sprayer', 'slug' => 'sprayer', 'description' => 'Knapsack, tractor-mounted and boom sprayers.', 'sort_order' => 5],
            ['name' => 'Thresher', 'slug' => 'thresher', 'description' => 'Threshers for grains, pulses and oilseeds.', 'sort_order' => 6],
            ['name' => 'Irrigation Pump', 'slug' => 'irrigation-pump', 'description' => 'Diesel, electric and solar water pumps for irrigation.', 'sort_order' => 7],
            ['name' => 'Trailer', 'slug' => 'trailer', 'description' => 'Tractor trailers and trolleys for farm transport.', 'sort_order' => 8],
            ['name' => 'Other', 'slug' => 'other', 'description' => 'Any other farm machinery or equipment.', 'sort_order' => 9],
        ];

        foreach ($categories as $category) {
            EquipmentCategory::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'sort_order' => $category['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
