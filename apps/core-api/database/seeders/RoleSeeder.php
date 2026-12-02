<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['slug' => 'super_admin', 'name' => 'Super Admin', 'description' => 'Full platform access'],
            ['slug' => 'crewing_manager', 'name' => 'Crewing Manager', 'description' => 'Manage crew pool, compliance, and crew changes'],
            ['slug' => 'crewing_officer', 'name' => 'Crewing Officer', 'description' => 'Day-to-day crew profiles, documents, and rotation planning'],
            ['slug' => 'operations_manager', 'name' => 'Operations Manager', 'description' => 'Voyages, chartering, laytime, and fleet tracking'],
            ['slug' => 'fleet_superintendent', 'name' => 'Fleet Superintendent', 'description' => 'Technical readiness, statutory surveys, and noon reports'],
            ['slug' => 'vessel_master', 'name' => 'Vessel Master (Captain)', 'description' => 'Onboard crew list sign-off, rest hours lock, CTM & noon report'],
            ['slug' => 'seafarer', 'name' => 'Seafarer', 'description' => 'Personal documents wallet, rest hours entry, payslips & near-miss'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }

        $permissions = [
            ['slug' => 'master_data.view', 'name' => 'View Master Data', 'domain' => 'master_data'],
            ['slug' => 'master_data.manage', 'name' => 'Manage Master Data', 'domain' => 'master_data'],
            ['slug' => 'crewing.view', 'name' => 'View Seafarers & Certificates', 'domain' => 'crewing'],
            ['slug' => 'crewing.manage', 'name' => 'Manage Seafarers & Certificates', 'domain' => 'crewing'],
            ['slug' => 'fleet.view', 'name' => 'View Fleet & Manning', 'domain' => 'fleet'],
            ['slug' => 'fleet.manage', 'name' => 'Manage Fleet & Safe Manning', 'domain' => 'fleet'],
            ['slug' => 'payroll.view', 'name' => 'View Payroll & Portage Bill', 'domain' => 'payroll'],
            ['slug' => 'payroll.approve', 'name' => 'Approve Payroll & Allotments', 'domain' => 'payroll'],
            ['slug' => 'voyage.view', 'name' => 'View Voyages & Noon Reports', 'domain' => 'voyage'],
            ['slug' => 'voyage.manage', 'name' => 'Manage Voyages & Laytime', 'domain' => 'voyage'],
        ];

        foreach ($permissions as $perm) {
            Permission::updateOrCreate(['slug' => $perm['slug']], $perm);
        }

        $superAdmin = Role::where('slug', 'super_admin')->first();
        if ($superAdmin) {
            $superAdmin->permissions()->sync(Permission::pluck('id'));
        }
    }
}
