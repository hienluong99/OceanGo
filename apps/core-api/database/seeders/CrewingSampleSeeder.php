<?php

namespace Database\Seeders;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Crewing\Services\CertificateLifecycleService;
use App\Domains\MasterData\Models\CertificateType;
use App\Domains\MasterData\Models\Rank;
use App\Domains\MasterData\Models\VesselType;
use Illuminate\Database\Seeder;

class CrewingSampleSeeder extends Seeder
{
    public function run(): void
    {
        $lifecycle = app(CertificateLifecycleService::class);

        $ranks = Rank::pluck('id', 'code');
        $certs = CertificateType::all()->keyBy('code');
        $vesselTypes = VesselType::pluck('id', 'code');

        $samples = [
            [
                'seafarer_code' => 'OG-SF-0001',
                'first_name' => 'Minh Tuan',
                'last_name' => 'Nguyen',
                'date_of_birth' => '1982-05-14',
                'nationality_iso2' => 'VN',
                'rank_id' => $ranks['MST'],
                'seaman_book_number' => 'VN-SB-882910',
                'passport_number' => 'C8821904',
                'home_airport' => 'HPH',
                'phone' => '+84 912 345 678',
                'email' => 'tuan.nguyen@oceango.local',
                'next_of_kin_name' => 'Thi Lan Pham',
                'next_of_kin_phone' => '+84 912 999 111',
                'next_of_kin_relation' => 'Spouse',
                'status' => 'onboard',
                'certs' => [
                    ['code' => 'COC_MASTER', 'no' => 'VN-MST-2022-001', 'days' => 420],
                    ['code' => 'MEDICAL_MLC', 'no' => 'MED-VN-9910', 'days' => 18], // Red <= 30d
                    ['code' => 'COP_BST', 'no' => 'BST-VN-4412', 'days' => 65],     // Amber <= 90d
                ],
                'sea' => [
                    'vessel_name' => 'MV OCEAN PHOENIX',
                    'imo_number' => '9451234',
                    'vessel_type_id' => $vesselTypes['BULK'],
                    'rank_id' => $ranks['MST'],
                    'flag_iso2' => 'PA',
                    'gross_tonnage' => 32500,
                    'engine_kw' => 8200,
                    'sign_on_date' => now()->subMonths(4)->toDateString(),
                    'sign_off_date' => null,
                ],
            ],
            [
                'seafarer_code' => 'OG-SF-0002',
                'first_name' => 'Hoang Nam',
                'last_name' => 'Tran',
                'date_of_birth' => '1986-11-02',
                'nationality_iso2' => 'VN',
                'rank_id' => $ranks['CE'],
                'seaman_book_number' => 'VN-SB-773120',
                'passport_number' => 'C7731299',
                'home_airport' => 'SGN',
                'phone' => '+84 908 112 233',
                'email' => 'nam.tran@oceango.local',
                'next_of_kin_name' => 'Van Hung Tran',
                'next_of_kin_phone' => '+84 908 444 555',
                'next_of_kin_relation' => 'Father',
                'status' => 'pool',
                'certs' => [
                    ['code' => 'COC_CE', 'no' => 'VN-CE-2023-088', 'days' => 700],
                    ['code' => 'COP_ADV_OIL', 'no' => 'OIL-VN-3301', 'days' => -12], // Expired!
                    ['code' => 'PASSPORT', 'no' => 'C7731299', 'days' => 950],
                ],
                'sea' => [
                    'vessel_name' => 'MT PACIFIC STAR',
                    'imo_number' => '9520911',
                    'vessel_type_id' => $vesselTypes['OIL_TANKER'],
                    'rank_id' => $ranks['CE'],
                    'flag_iso2' => 'SG',
                    'gross_tonnage' => 45000,
                    'engine_kw' => 11500,
                    'sign_on_date' => now()->subMonths(9)->toDateString(),
                    'sign_off_date' => now()->subMonths(2)->toDateString(),
                    'sign_off_reason' => 'contract_completed',
                ],
            ],
            [
                'seafarer_code' => 'OG-SF-0003',
                'first_name' => 'Mateo',
                'last_name' => 'Santos',
                'date_of_birth' => '1990-03-21',
                'nationality_iso2' => 'PH',
                'rank_id' => $ranks['CO'],
                'seaman_book_number' => 'PH-SIRB-551902',
                'passport_number' => 'P5519023A',
                'home_airport' => 'MNL',
                'phone' => '+63 917 555 0192',
                'email' => 'mateo.santos@oceango.local',
                'next_of_kin_name' => 'Elena Santos',
                'next_of_kin_phone' => '+63 917 555 0199',
                'next_of_kin_relation' => 'Spouse',
                'status' => 'planned',
                'certs' => [
                    ['code' => 'COC_CM', 'no' => 'PH-CM-2024-112', 'days' => 820],
                    ['code' => 'FLAG_ENDORSEMENT', 'no' => 'PA-CRA-9901', 'days' => 45], // Amber
                    ['code' => 'MEDICAL_MLC', 'no' => 'MED-PH-7721', 'days' => 360],
                ],
                'sea' => [
                    'vessel_name' => 'MV ASIAN HORIZON',
                    'imo_number' => '9611882',
                    'vessel_type_id' => $vesselTypes['CONT'],
                    'rank_id' => $ranks['CO'],
                    'flag_iso2' => 'LR',
                    'gross_tonnage' => 54000,
                    'engine_kw' => 18000,
                    'sign_on_date' => now()->subMonths(8)->toDateString(),
                    'sign_off_date' => now()->subMonths(1)->toDateString(),
                    'sign_off_reason' => 'contract_completed',
                ],
            ],
            [
                'seafarer_code' => 'OG-SF-0004',
                'first_name' => 'Duc Anh',
                'last_name' => 'Le',
                'date_of_birth' => '1994-07-09',
                'nationality_iso2' => 'VN',
                'rank_id' => $ranks['2E'],
                'seaman_book_number' => 'VN-SB-660211',
                'passport_number' => 'C6602118',
                'home_airport' => 'DAD',
                'phone' => '+84 935 777 888',
                'email' => 'anh.le@oceango.local',
                'status' => 'on_leave',
                'certs' => [
                    ['code' => 'COC_2E', 'no' => 'VN-2E-2024-205', 'days' => 600],
                    ['code' => 'COP_AFF', 'no' => 'AFF-VN-1120', 'days' => 25], // Red <= 30d
                ],
                'sea' => null,
            ],
            [
                'seafarer_code' => 'OG-SF-0005',
                'first_name' => 'Van Cuong',
                'last_name' => 'Pham',
                'date_of_birth' => '1996-01-18',
                'nationality_iso2' => 'VN',
                'rank_id' => $ranks['AB'],
                'seaman_book_number' => 'VN-SB-519002',
                'passport_number' => 'C5190021',
                'home_airport' => 'HPH',
                'phone' => '+84 988 222 333',
                'email' => 'cuong.pham@oceango.local',
                'status' => 'pool',
                'certs' => [
                    ['code' => 'COP_BST', 'no' => 'BST-VN-9012', 'days' => 500],
                    ['code' => 'COP_SSO', 'no' => 'SSO-VN-3011', 'days' => null, 'lifetime' => true],
                ],
                'sea' => null,
            ],
        ];

        foreach ($samples as $item) {
            $certItems = $item['certs'];
            $seaItem = $item['sea'];
            unset($item['certs'], $item['sea']);

            $seafarer = Seafarer::updateOrCreate(
                ['seafarer_code' => $item['seafarer_code']],
                $item
            );

            if ($seafarer->certificates()->count() === 0) {
                foreach ($certItems as $c) {
                    $type = $certs[$c['code']] ?? null;
                    if (! $type) {
                        continue;
                    }
                    $isLifetime = (bool) ($c['lifetime'] ?? false);
                    $expiry = $isLifetime || $c['days'] === null
                        ? null
                        : now()->addDays($c['days'])->startOfDay();

                    $seafarer->certificates()->create([
                        'certificate_type_id' => $type->id,
                        'certificate_number' => $c['no'],
                        'issuing_country_iso2' => $seafarer->nationality_iso2,
                        'issue_date' => now()->subYears(2)->toDateString(),
                        'expiry_date' => $expiry?->toDateString(),
                        'is_lifetime' => $isLifetime,
                        'version' => 1,
                        'is_current' => true,
                        'status' => $lifecycle->computeStatus($expiry, $isLifetime, $type->alert_days_before),
                    ]);
                }
            }

            if ($seaItem && $seafarer->seaServices()->count() === 0) {
                $seafarer->seaServices()->create($seaItem);
            }
        }
    }
}
