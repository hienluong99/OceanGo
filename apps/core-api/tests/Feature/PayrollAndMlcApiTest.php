<?php

namespace Tests\Feature;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\Vessel;
use App\Domains\Payroll\Models\PayrollRun;
use App\Domains\Payroll\Services\MlcRestHoursService;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PayrollAndMlcApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::where('email', 'admin@oceango.local')->firstOrFail());
    }

    public function test_portage_bill_calculates_war_risk_allotment_ctm_and_locks_on_approval(): void
    {
        $mekong = Vessel::where('imo_number', '9788021')->firstOrFail();
        $period = now()->format('Y-m');

        $gen = $this->postJson('/api/v1/payroll/runs/generate', [
            'vessel_id' => $mekong->id,
            'period_month' => $period,
            'war_risk_days' => 5,
        ])->assertCreated();

        $runId = $gen->json('data.id');
        $items = collect($gen->json('data.items'));
        $this->assertCount(2, $items);

        $masterItem = $items->first(fn ($i) => $i['rank']['code'] === 'MST');
        $this->assertNotNull($masterItem);
        $this->assertSame(5, $masterItem['war_risk_days']);
        $this->assertGreaterThan(0, $masterItem['war_risk_bonus']);
        $this->assertGreaterThan(0, $masterItem['allotment_deduction']); // 70%
        $this->assertEquals(300.0, $masterItem['ctm_deduction']);

        // Approve makes run immutable
        $this->postJson("/api/v1/payroll/runs/{$runId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->postJson('/api/v1/payroll/runs/generate', [
            'vessel_id' => $mekong->id,
            'period_month' => $period,
            'war_risk_days' => 10,
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['period_month']);
    }

    public function test_mlc_sliding_window_detects_split_periods_and_77h_7day_violations(): void
    {
        $mlc = app(MlcRestHoursService::class);

        // 1. Fragmented rest: 4h rest + 4h work + 4h rest + 4h work + 4h rest + 4h work (12h total, but 3 periods & no 6h block!)
        $fragmented = array_merge(
            array_fill(0, 8, 1),
            array_fill(8, 8, 0),
            array_fill(16, 8, 1),
            array_fill(24, 8, 0),
            array_fill(32, 8, 1),
            array_fill(40, 8, 0)
        );

        $res = $mlc->evaluate($fragmented);
        $this->assertFalse($res['is_compliant']);
        $rules = collect($res['violations'])->pluck('rule')->all();
        $this->assertContains('MAX_2_PERIODS_24H', $rules);
        $this->assertContains('MIN_6H_BLOCK_24H', $rules);

        // 2. 7-day rolling check: 10.5h rest/day (compliant daily) * 7 days = 73.5h < 77h -> triggers MIN_77H_7D
        $tenPointFiveHourDay = array_merge(
            array_fill(0, 14, 1),  // 7h rest
            array_fill(14, 14, 0), // 7h work
            array_fill(28, 7, 1),  // 3.5h rest
            array_fill(35, 13, 0)  // 6.5h work
        );
        $pastSix = array_fill(0, 6, $tenPointFiveHourDay);

        $sevenDayRes = $mlc->evaluate($tenPointFiveHourDay, $tenPointFiveHourDay, $pastSix);
        $this->assertFalse($sevenDayRes['is_compliant']);
        $this->assertContains('MIN_77H_7D', collect($sevenDayRes['violations'])->pluck('rule')->all());
    }

    public function test_rest_hours_api_records_and_master_lock_prevents_overwrite(): void
    {
        $mekong = Vessel::where('imo_number', '9788021')->firstOrFail();
        $ab = Seafarer::where('seafarer_code', 'OG-SF-0005')->firstOrFail();

        // Compliant 14h rest day (7h + 7h)
        $slots = array_merge(
            array_fill(0, 14, 1),
            array_fill(14, 20, 0),
            array_fill(34, 14, 1)
        );

        $created = $this->postJson('/api/v1/payroll/rest-hours', [
            'vessel_id' => $mekong->id,
            'seafarer_id' => $ab->id,
            'record_date' => now()->toDateString(),
            'slots' => $slots,
        ])->assertCreated()
          ->assertJsonPath('data.is_compliant', true)
          ->assertJsonPath('data.total_rest_hours', 14);

        $recordId = $created->json('data.id');

        // Master locks the record
        $this->postJson("/api/v1/payroll/rest-hours/{$recordId}/lock")
            ->assertOk();

        // Subsequent edit blocked
        $this->postJson('/api/v1/payroll/rest-hours', [
            'vessel_id' => $mekong->id,
            'seafarer_id' => $ab->id,
            'record_date' => now()->toDateString(),
            'slots' => $slots,
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['record_date']);
    }
}
