<?php

namespace Database\Seeders;

use App\Domains\MasterData\Models\VesselType;
use Illuminate\Database\Seeder;

class VesselTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'BULK', 'name' => 'Bulk Carrier', 'category' => 'dry', 'requires_tanker_endorsement' => false],
            ['code' => 'CONT', 'name' => 'Container Ship', 'category' => 'dry', 'requires_tanker_endorsement' => false],
            ['code' => 'GEN_CARGO', 'name' => 'General Cargo Ship', 'category' => 'dry', 'requires_tanker_endorsement' => false],
            ['code' => 'RORO', 'name' => 'Ro-Ro / Car Carrier', 'category' => 'dry', 'requires_tanker_endorsement' => false],
            ['code' => 'OIL_TANKER', 'name' => 'Oil Tanker', 'category' => 'tanker', 'requires_tanker_endorsement' => true],
            ['code' => 'CHEM_TANKER', 'name' => 'Chemical Tanker', 'category' => 'tanker', 'requires_tanker_endorsement' => true],
            ['code' => 'LNG', 'name' => 'LNG Carrier', 'category' => 'gas', 'requires_tanker_endorsement' => true],
            ['code' => 'LPG', 'name' => 'LPG Carrier', 'category' => 'gas', 'requires_tanker_endorsement' => true],
            ['code' => 'OSV', 'name' => 'Offshore Supply Vessel', 'category' => 'specialized', 'requires_tanker_endorsement' => false],
        ];

        foreach ($types as $type) {
            VesselType::updateOrCreate(['code' => $type['code']], $type);
        }
    }
}
