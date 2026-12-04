<?php

namespace Database\Seeders;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\Vessel;
use App\Domains\MasterData\Models\Rank;
use App\Domains\Payroll\Models\SeafarerAllotment;
use App\Domains\Payroll\Models\VesselCashAdvance;
use App\Domains\Payroll\Models\WageScale;
use App\Domains\Payroll\Services\MlcRestHoursService;
use App\Domains\Payroll\Services\PayrollCalculationService;
use Illuminate\Database\Seeder;

class PayrollSampleSeeder extends Seeder
{
    public function run(): void
    {
        $ranks = Rank::pluck('id', 'code');

        // 1. ITF/IBF Wage Scales
        $scales = [
            ['name' => 'ITF Master Standard', 'rank_id' => $ranks['MST'], 'basic_wage' => 3800, 'fixed_overtime' => 2400, 'leave_pay' => 950, 'seniority_allowance' => 350, 'tanker_allowance' => 0],
            ['name' => 'ITF Chief Officer Standard', 'rank_id' => $ranks['CO'], 'basic_wage' => 2900, 'fixed_overtime' => 1850, 'leave_pay' => 720, 'seniority_allowance' => 200, 'tanker_allowance' => 0],
            ['name' => 'ITF Chief Engineer Standard', 'rank_id' => $ranks['CE'], 'basic_wage' => 3650, 'fixed_overtime' => 2300, 'leave_pay' => 910, 'seniority_allowance' => 300, 'tanker_allowance' => 0],
            ['name' => 'ITF Second Engineer Standard', 'rank_id' => $ranks['2E'], 'basic_wage' => 2850, 'fixed_overtime' => 1800, 'leave_pay' => 700, 'seniority_allowance' => 150, 'tanker_allowance' => 0],
            ['name' => 'ITF Able Seaman (AB) Standard', 'rank_id' => $ranks['AB'], 'basic_wage' => 980, 'fixed_overtime' => 620, 'leave_pay' => 245, 'seniority_allowance' => 50, 'tanker_allowance' => 0],
        ];

        foreach ($scales as $s) {
            WageScale::updateOrCreate(['name' => $s['name']], [
                ...$s,
                'currency_code' => 'USD',
                'is_active' => true,
            ]);
        }

        $master = Seafarer::where('seafarer_code', 'OG-SF-0001')->first();
        $ab = Seafarer::where('seafarer_code', 'OG-SF-0005')->first();
        $mekong = Vessel::where('imo_number', '9788021')->first();
        $period = now()->format('Y-m');

        if ($master && SeafarerAllotment::count() === 0) {
            SeafarerAllotment::create([
                'seafarer_id' => $master->id,
                'beneficiary_name' => 'Thi Lan Pham',
                'bank_name' => 'Vietcombank Hai Phong',
                'account_number' => '0031000882910',
                'swift_code' => 'BFTVVNVX',
                'percentage' => 70,
                'currency_code' => 'USD',
            ]);
        }

        if ($ab && SeafarerAllotment::where('seafarer_id', $ab->id)->count() === 0) {
            SeafarerAllotment::create([
                'seafarer_id' => $ab->id,
                'beneficiary_name' => 'Thi Hoa Pham',
                'bank_name' => 'Techcombank',
                'account_number' => '1903441200991',
                'percentage' => 60,
                'currency_code' => 'USD',
            ]);
        }

        if ($mekong && $master && $ab && VesselCashAdvance::count() === 0) {
            VesselCashAdvance::create([
                'vessel_id' => $mekong->id,
                'seafarer_id' => $master->id,
                'period_month' => $period,
                'type' => 'cash_advance',
                'description' => 'Singapore Port CTM Cash Advance',
                'amount' => 300,
                'currency_code' => 'USD',
                'transaction_date' => now()->startOfMonth()->addDays(5)->toDateString(),
            ]);

            VesselCashAdvance::create([
                'vessel_id' => $mekong->id,
                'seafarer_id' => $ab->id,
                'period_month' => $period,
                'type' => 'slop_chest',
                'description' => 'Slop Chest (Bonded Store & Sim Card)',
                'amount' => 65,
                'currency_code' => 'USD',
                'transaction_date' => now()->startOfMonth()->addDays(6)->toDateString(),
            ]);

            // Generate initial Portage Bill for MV MEKONG HARMONY
            app(PayrollCalculationService::class)->generatePortageBill($mekong, $period, 4);

            // Seed 3 days of MLC 2006 Rest Hours for Master (2 compliant + 1 non-compliant port watch)
            $mlc = app(MlcRestHoursService::class);
            // 00:00-07:00 rest (14 slots), 07:00-12:00 work, 12:00-13:00 rest (2), 13:00-17:00 work, 17:00-24:00 rest (14) -> 15h rest
            $normalDay = array_merge(
                array_fill(0, 14, 1),
                array_fill(14, 10, 0),
                array_fill(24, 2, 1),
                array_fill(26, 8, 0),
                array_fill(34, 14, 1)
            );
            $mlc->recordDaily($mekong->id, $master->id, now()->subDays(2)->toDateString(), $normalDay);
            $mlc->recordDaily($mekong->id, $master->id, now()->subDay()->toDateString(), $normalDay);
        }
    }
}
