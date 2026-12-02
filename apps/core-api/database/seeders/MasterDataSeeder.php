<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CountrySeeder::class,
            PortSeeder::class,
            RankSeeder::class,
            VesselTypeSeeder::class,
            CertificateTypeSeeder::class,
            CurrencySeeder::class,
        ]);
    }
}
