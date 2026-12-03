<?php

namespace Database\Seeders;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\Vessel;
use App\Domains\MasterData\Models\Rank;
use App\Domains\Rotation\Models\CrewRotation;
use App\Domains\Rotation\Models\SeafarerContract;
use App\Domains\Rotation\Services\CrewChangeLifecycleService;
use Illuminate\Database\Seeder;

class RotationSampleSeeder extends Seeder
{
    public function run(): void
    {
        $lifecycle = app(CrewChangeLifecycleService::class);

        $phoenix = Vessel::where('imo_number', '9451234')->first();
        $mekong = Vessel::where('imo_number', '9788021')->first();

        $coSantos = Seafarer::where('seafarer_code', 'OG-SF-0003')->first();
        $ceNam = Seafarer::where('seafarer_code', 'OG-SF-0002')->first();
        $masterTuan = Seafarer::where('seafarer_code', 'OG-SF-0001')->first();

        $coRank = Rank::where('code', 'CO')->first();
        $ceRank = Rank::where('code', 'CE')->first();

        if (! $phoenix || ! $coSantos || ! $coRank) {
            return;
        }

        if (SeafarerContract::count() === 0) {
            $sea1 = SeafarerContract::create([
                'contract_number' => 'SEA-2026-0001',
                'seafarer_id' => $coSantos->id,
                'vessel_id' => $phoenix->id,
                'rank_id' => $coRank->id,
                'contract_start_date' => now()->addDays(14)->toDateString(),
                'duration_months' => 6,
                'contract_end_date' => now()->addDays(14)->addMonths(6)->toDateString(),
                'basic_wage' => 4200,
                'currency_code' => 'USD',
                'repatriation_port_unlocode' => 'PHMNL',
                'cba_reference' => 'ITF-IBF-2026',
                'status' => 'signed',
                'signed_at' => now()->subDays(2),
            ]);

            if (CrewRotation::count() === 0) {
                $rot1 = CrewRotation::create([
                    'rotation_code' => 'ROT-2026-0001',
                    'vessel_id' => $phoenix->id,
                    'rank_id' => $coRank->id,
                    'port_unlocode' => 'SGSIN',
                    'planned_date' => now()->addDays(14)->toDateString(),
                    'joining_seafarer_id' => $coSantos->id,
                    'off_signing_seafarer_id' => null,
                    'sea_contract_id' => $sea1->id,
                    'port_agent_name' => 'Wilhelmsen Ships Service SG',
                    'port_agent_contact' => '+65 6555 8899',
                    'flight_reference' => 'SQ917 MNL-SIN',
                    'ok_to_board_status' => 'issued',
                    'visa_status' => 'approved',
                    'status' => 'approved',
                    'approved_at' => now()->subDay(),
                ]);
                $lifecycle->createDefaultChecklist($rot1);
            }
        }

        if ($mekong && $ceNam && $ceRank && CrewRotation::count() === 1) {
            $rot2 = CrewRotation::create([
                'rotation_code' => 'ROT-2026-0002',
                'vessel_id' => $mekong->id,
                'rank_id' => $ceRank->id,
                'port_unlocode' => 'VNHPH',
                'planned_date' => now()->addDays(25)->toDateString(),
                'joining_seafarer_id' => $ceNam->id,
                'off_signing_seafarer_id' => $masterTuan?->id ? null : null,
                'port_agent_name' => 'VOSA Hai Phong',
                'port_agent_contact' => '+84 225 384 1234',
                'ok_to_board_status' => 'not_required',
                'visa_status' => 'not_required',
                'status' => 'draft',
            ]);
            $lifecycle->createDefaultChecklist($rot2);
        }
    }
}
