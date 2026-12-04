<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            MasterDataSeeder::class,
            CrewingSampleSeeder::class,
            FleetSampleSeeder::class,
            RotationSampleSeeder::class,
            PayrollSampleSeeder::class,
        ]);

        $admin = User::updateOrCreate(
            ['email' => 'admin@oceango.local'],
            [
                'name' => 'OceanGo Admin',
                'password' => 'password',
                'email_verified_at' => now(),
            ]
        );

        $superAdminRole = Role::where('slug', 'super_admin')->first();
        if ($superAdminRole) {
            $admin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }
    }
}
