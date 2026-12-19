<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

/**
 * Master list of produce categories. Safe to run in every environment.
 */
class ProductCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Vegetables', 'slug' => 'vegetables', 'description' => 'Seasonal vegetables picked fresh from the field.', 'sort_order' => 1],
            ['name' => 'Fruits', 'slug' => 'fruits', 'description' => 'Orchard and field fruits, ripe and ready.', 'sort_order' => 2],
            ['name' => 'Grains & Cereals', 'slug' => 'grains-cereals', 'description' => 'Rice, wheat, jowar, bajra, maize and other grains.', 'sort_order' => 3],
            ['name' => 'Pulses & Legumes', 'slug' => 'pulses-legumes', 'description' => 'Gram, tur, lentils and other pulses.', 'sort_order' => 4],
            ['name' => 'Spices & Condiments', 'slug' => 'spices-condiments', 'description' => 'Chilli, turmeric, coriander and other spices.', 'sort_order' => 5],
            ['name' => 'Flowers & Plants', 'slug' => 'flowers-plants', 'description' => 'Cut flowers, saplings and nursery plants.', 'sort_order' => 6],
            ['name' => 'Dairy & Farm Products', 'slug' => 'dairy-farm', 'description' => 'Milk, ghee, honey, eggs and other farm products.', 'sort_order' => 7],
            ['name' => 'Other Produce', 'slug' => 'other', 'description' => 'Anything else harvested or made on the farm.', 'sort_order' => 8],
        ];

        foreach ($categories as $category) {
            ProductCategory::query()->updateOrCreate(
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
