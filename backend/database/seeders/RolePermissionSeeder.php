<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $roles = [
                'super_admin' => [
                    'display_name' => 'Super Admin',
                    'description' => 'Full access to platform administration and moderation.',
                ],
                'farmer' => [
                    'display_name' => 'Farmer',
                    'description' => 'Sells farm produce and manages farms and incoming orders.',
                ],
                'buyer' => [
                    'display_name' => 'Buyer',
                    'description' => 'Discovers farmers and buys farm products directly.',
                ],
                'equipment_owner' => [
                    'display_name' => 'Equipment Owner',
                    'description' => 'Rents out tractors and agricultural machinery.',
                ],
            ];

            $roleModels = [];
            foreach ($roles as $name => $attributes) {
                $roleModels[$name] = Role::query()->updateOrCreate(['name' => $name], $attributes);
            }

            $permissions = [
                'users.view' => 'View users',
                'users.manage' => 'Activate and deactivate user accounts',
                'farmers.review' => 'Approve or reject farmer registrations',
                'farms.manage' => 'Add and manage own farms',
                'produce.manage' => 'List and manage own produce',
                'produce.review' => 'Review and moderate produce listings',
                'equipment.manage' => 'List and manage own equipment',
                'equipment.book' => 'Request and manage equipment rentals',
                'equipment.review' => 'Review and moderate equipment listings',
                'orders.place' => 'Add produce to a cart and place orders',
                'orders.fulfill' => 'Confirm, reject and fulfil incoming produce orders',
                'orders.view' => 'View all produce orders across the platform',
                'reports.view' => 'View admin dashboard and reports',
                'locations.manage' => 'Manage state, district, taluka and village master data',
                'settings.manage' => 'Manage platform settings',
            ];

            $permissionModels = [];
            foreach ($permissions as $slug => $name) {
                $permissionModels[$slug] = Permission::query()->updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'description' => $name.'.']
                );
            }

            $roleModels['super_admin']->permissions()->sync(
                collect($permissionModels)->pluck('id')->all()
            );
            $roleModels['farmer']->permissions()->sync([
                $permissionModels['farms.manage']->id,
                $permissionModels['produce.manage']->id,
                $permissionModels['equipment.book']->id,
                $permissionModels['orders.fulfill']->id,
            ]);
            $roleModels['buyer']->permissions()->sync([
                $permissionModels['orders.place']->id,
            ]);
            $roleModels['equipment_owner']->permissions()->sync([
                $permissionModels['equipment.manage']->id,
            ]);
        });
    }
}
