<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@agriconnect.test'],
            [
                'name' => 'AgriConnect Admin',
                'mobile_number' => '9876543210',
                'password' => env('ADMIN_SEED_PASSWORD', 'Admin@12345'),
                'is_active' => true,
                'deactivated_at' => null,
                'email_verified_at' => now(),
            ]
        );

        $role = Role::query()->where('name', 'super_admin')->firstOrFail();
        $admin->roles()->sync([$role->id]);
    }
}
