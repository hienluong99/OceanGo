<?php

namespace Database\Seeders;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\ComplianceMatrixRule;
use App\Domains\Fleet\Models\Vessel;
use App\Domains\MasterData\Models\CertificateType;
use App\Domains\MasterData\Models\Rank;
use App\Domains\MasterData\Models\VesselType;
use Illuminate\Database\Seeder;

class FleetSampleSeeder extends Seeder
{
    public function run(): void
    {
        $vesselTypes = VesselType::pluck('id', 'code');
        $ranks = Rank::pluck('id', 'code');
        $certs = CertificateType::pluck('id', 'code');

        // 1. Seed STCW Compliance Matrix Rules
        $rules = [
            // Competency rules by Rank & GT/kW
            ['name' => 'Master Unlimited CoC (>=3000 GT)', 'vessel_type_id' => null, 'flag_iso2' => null, 'rank_id' => $ranks['MST'], 'min_gt' => 3000, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['COC_MASTER'], 'min_validity_days_on_join' => 180],
            ['name' => 'Master GMDSS GOC', 'vessel_type_id' => null, 'flag_iso2' => null, 'rank_id' => $ranks['MST'], 'min_gt' => 300, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['GMDSS_GOC'], 'min_validity_days_on_join' => 90],
            ['name' => 'Chief Officer CoC (>=3000 GT)', 'vessel_type_id' => null, 'flag_iso2' => null, 'rank_id' => $ranks['CO'], 'min_gt' => 3000, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['COC_CM'], 'min_validity_days_on_join' => 180],
            ['name' => 'Deck Officer OOW CoC', 'vessel_type_id' => null, 'flag_iso2' => null, 'rank_id' => $ranks['2O'], 'min_gt' => 500, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['COC_OOW'], 'min_validity_days_on_join' => 90],
            ['name' => 'Chief Engineer CoC (>=3000 kW)', 'vessel_type_id' => null, 'flag_iso2' => null, 'rank_id' => $ranks['CE'], 'min_gt' => 0, 'min_engine_kw' => 3000, 'certificate_type_id' => $certs['COC_CE'], 'min_validity_days_on_join' => 180],
            ['name' => 'Second Engineer CoC (>=3000 kW)', 'vessel_type_id' => null, 'flag_iso2' => null, 'rank_id' => $ranks['2E'], 'min_gt' => 0, 'min_engine_kw' => 3000, 'certificate_type_id' => $certs['COC_2E'], 'min_validity_days_on_join' => 180],

            // Senior Officers Advanced Fire Fighting
            ['name' => 'Senior Officer Advanced Fire Fighting (Master)', 'vessel_type_id' => null, 'flag_iso2' => null, 'rank_id' => $ranks['MST'], 'min_gt' => 500, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['COP_AFF'], 'min_validity_days_on_join' => 90],
            ['name' => 'Senior Officer Advanced Fire Fighting (C/E)', 'vessel_type_id' => null, 'flag_iso2' => null, 'rank_id' => $ranks['CE'], 'min_gt' => 500, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['COP_AFF'], 'min_validity_days_on_join' => 90],

            // Oil Tanker Specific Rules (STCW V/1-1)
            ['name' => 'Oil Tanker Master Advanced Cargo CoP', 'vessel_type_id' => $vesselTypes['OIL_TANKER'], 'flag_iso2' => null, 'rank_id' => $ranks['MST'], 'min_gt' => 0, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['COP_ADV_OIL'], 'min_validity_days_on_join' => 180],
            ['name' => 'Oil Tanker C/O Advanced Cargo CoP', 'vessel_type_id' => $vesselTypes['OIL_TANKER'], 'flag_iso2' => null, 'rank_id' => $ranks['CO'], 'min_gt' => 0, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['COP_ADV_OIL'], 'min_validity_days_on_join' => 180],
            ['name' => 'Oil Tanker C/E Advanced Cargo CoP', 'vessel_type_id' => $vesselTypes['OIL_TANKER'], 'flag_iso2' => null, 'rank_id' => $ranks['CE'], 'min_gt' => 0, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['COP_ADV_OIL'], 'min_validity_days_on_join' => 180],

            // Foreign Flag Endorsement Rules (STCW I/10)
            ['name' => 'Flag State Recognition Endorsement (Master)', 'vessel_type_id' => null, 'flag_iso2' => null, 'rank_id' => $ranks['MST'], 'min_gt' => 500, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['FLAG_ENDORSEMENT'], 'min_validity_days_on_join' => 90],
            ['name' => 'Flag State Recognition Endorsement (C/O)', 'vessel_type_id' => null, 'flag_iso2' => null, 'rank_id' => $ranks['CO'], 'min_gt' => 500, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['FLAG_ENDORSEMENT'], 'min_validity_days_on_join' => 90],
            ['name' => 'Flag State Recognition Endorsement (C/E)', 'vessel_type_id' => null, 'flag_iso2' => null, 'rank_id' => $ranks['CE'], 'min_gt' => 500, 'min_engine_kw' => 0, 'certificate_type_id' => $certs['FLAG_ENDORSEMENT'], 'min_validity_days_on_join' => 90],
        ];

        foreach ($rules as $rule) {
            ComplianceMatrixRule::updateOrCreate(['name' => $rule['name']], $rule);
        }

        // 2. Seed Fleet Vessels
        $vesselsData = [
            [
                'imo_number' => '9451234',
                'mmsi' => '351234000',
                'call_sign' => '3FQA8',
                'name' => 'MV OCEAN PHOENIX',
                'vessel_type_id' => $vesselTypes['BULK'],
                'flag_iso2' => 'PA',
                'class_society' => 'ClassNK',
                'year_built' => 2016,
                'dwt' => 58200,
                'gross_tonnage' => 32500,
                'net_tonnage' => 19400,
                'main_engine_kw' => 8200,
                'main_engine_model' => 'MAN B&W 6S50ME-B9',
                'status' => 'active',
                'msmc' => [
                    ['code' => 'MST', 'min' => 1, 'target' => 1],
                    ['code' => 'CO', 'min' => 1, 'target' => 1],
                    ['code' => '2O', 'min' => 1, 'target' => 1],
                    ['code' => 'CE', 'min' => 1, 'target' => 1],
                    ['code' => '2E', 'min' => 1, 'target' => 1],
                    ['code' => 'AB', 'min' => 3, 'target' => 4],
                    ['code' => 'OLR', 'min' => 2, 'target' => 3],
                    ['code' => 'CCK', 'min' => 1, 'target' => 1],
                ],
                'statutory' => [
                    ['code' => 'SMC', 'name' => 'Safety Management Certificate (ISM)', 'no' => 'PA-SMC-2023-881', 'days' => 520, 'survey' => 'intermediate'],
                    ['code' => 'IOPP', 'name' => 'International Oil Pollution Prevention', 'no' => 'NK-IOPP-9910', 'days' => 45, 'survey' => 'annual'],
                    ['code' => 'MSMC', 'name' => 'Minimum Safe Manning Certificate', 'no' => 'PMA-MSMC-451234', 'days' => 900, 'survey' => null],
                ],
            ],
            [
                'imo_number' => '9520911',
                'mmsi' => '563091100',
                'call_sign' => '9V8821',
                'name' => 'MT PACIFIC STAR',
                'vessel_type_id' => $vesselTypes['OIL_TANKER'],
                'flag_iso2' => 'SG',
                'class_society' => 'DNV',
                'year_built' => 2019,
                'dwt' => 74999,
                'gross_tonnage' => 45000,
                'net_tonnage' => 24100,
                'main_engine_kw' => 11500,
                'main_engine_model' => 'WinGD 6X62',
                'status' => 'active',
                'msmc' => [
                    ['code' => 'MST', 'min' => 1, 'target' => 1],
                    ['code' => 'CO', 'min' => 1, 'target' => 1],
                    ['code' => 'CE', 'min' => 1, 'target' => 1],
                    ['code' => 'AB', 'min' => 3, 'target' => 4],
                ],
                'statutory' => [
                    ['code' => 'SMC', 'name' => 'Safety Management Certificate (ISM)', 'no' => 'SG-SMC-2024-102', 'days' => 780, 'survey' => 'annual'],
                    ['code' => 'CLASS', 'name' => 'Certificate of Classification', 'no' => 'DNV-CLS-520911', 'days' => 610, 'survey' => 'special'],
                ],
            ],
            [
                'imo_number' => '9788021',
                'mmsi' => '574880210',
                'call_sign' => 'XVHN9',
                'name' => 'MV MEKONG HARMONY',
                'vessel_type_id' => $vesselTypes['GEN_CARGO'],
                'flag_iso2' => 'VN',
                'class_society' => 'VR (Vietnam Register)',
                'year_built' => 2021,
                'dwt' => 12500,
                'gross_tonnage' => 8400,
                'net_tonnage' => 4900,
                'main_engine_kw' => 3600,
                'main_engine_model' => 'Hanshin LH46LA',
                'status' => 'active',
                'msmc' => [
                    ['code' => 'MST', 'min' => 1, 'target' => 1],
                    ['code' => 'AB', 'min' => 1, 'target' => 2],
                ],
                'statutory' => [
                    ['code' => 'SMC', 'name' => 'Safety Management Certificate (ISM)', 'no' => 'VR-SMC-2025-019', 'days' => 650, 'survey' => 'annual'],
                ],
            ],
        ];

        foreach ($vesselsData as $vd) {
            $msmc = $vd['msmc'];
            $statutory = $vd['statutory'];
            unset($vd['msmc'], $vd['statutory']);

            $vessel = Vessel::updateOrCreate(['imo_number' => $vd['imo_number']], $vd);

            foreach ($msmc as $m) {
                $vessel->safeMannings()->updateOrCreate(
                    ['rank_id' => $ranks[$m['code']]],
                    [
                        'min_required_count' => $m['min'],
                        'target_complement_count' => $m['target'],
                        'is_mandatory' => true,
                    ]
                );
            }

            if ($vessel->statutoryCertificates()->count() === 0) {
                foreach ($statutory as $st) {
                    $vessel->statutoryCertificates()->create([
                        'code' => $st['code'],
                        'name' => $st['name'],
                        'certificate_number' => $st['no'],
                        'issuing_authority' => $vessel->class_society,
                        'issue_date' => now()->subYears(2)->toDateString(),
                        'expiry_date' => now()->addDays($st['days'])->toDateString(),
                        'next_survey_date' => now()->addDays(min($st['days'], 180))->toDateString(),
                        'survey_type' => $st['survey'],
                    ]);
                }
            }
        }

        // Assign Master Minh Tuan & AB Van Cuong onto MV MEKONG HARMONY so 1 vessel is 100% Safe to Sail!
        $mekong = Vessel::where('imo_number', '9788021')->first();
        $master = Seafarer::where('seafarer_code', 'OG-SF-0001')->first();
        $ab = Seafarer::where('seafarer_code', 'OG-SF-0005')->first();

        if ($mekong && $master && $mekong->onboardAssignments()->count() === 0) {
            $mekong->crewAssignments()->create([
                'seafarer_id' => $master->id,
                'rank_id' => $ranks['MST'],
                'sign_on_date' => now()->subMonths(2)->toDateString(),
                'expected_relief_date' => now()->addMonths(4)->toDateString(),
                'status' => 'onboard',
            ]);

            if ($ab) {
                $mekong->crewAssignments()->create([
                    'seafarer_id' => $ab->id,
                    'rank_id' => $ranks['AB'],
                    'sign_on_date' => now()->subMonths(2)->toDateString(),
                    'expected_relief_date' => now()->addMonths(4)->toDateString(),
                    'status' => 'onboard',
                ]);
                $ab->update(['status' => 'onboard']);
            }
        }
    }
}
