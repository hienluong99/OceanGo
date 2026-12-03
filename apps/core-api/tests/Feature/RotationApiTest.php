<?php

namespace Tests\Feature;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\Vessel;
use App\Domains\MasterData\Models\Rank;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RotationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::where('email', 'admin@oceango.local')->firstOrFail());
    }

    public function test_mlc_2006_enforces_max_11_months_sea_contract_duration(): void
    {
        $seafarer = Seafarer::where('seafarer_code', 'OG-SF-0004')->firstOrFail();
        $vessel = Vessel::where('imo_number', '9451234')->firstOrFail();
        $rank = Rank::where('code', '2E')->firstOrFail();

        // 12 months violates MLC 2006 max continuous sea service
        $this->postJson('/api/v1/rotation/contracts', [
            'seafarer_id' => $seafarer->id,
            'vessel_id' => $vessel->id,
            'rank_id' => $rank->id,
            'contract_start_date' => now()->addDays(10)->toDateString(),
            'duration_months' => 12,
            'basic_wage' => 3800,
            'currency_code' => 'USD',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['duration_months']);

        $created = $this->postJson('/api/v1/rotation/contracts', [
            'seafarer_id' => $seafarer->id,
            'vessel_id' => $vessel->id,
            'rank_id' => $rank->id,
            'contract_start_date' => now()->addDays(10)->toDateString(),
            'duration_months' => 6,
            'basic_wage' => 3800,
            'currency_code' => 'USD',
            'repatriation_port_unlocode' => 'VNDAD',
        ])->assertCreated();

        $contractId = $created->json('data.id');
        $this->postJson("/api/v1/rotation/contracts/{$contractId}/sign")
            ->assertOk()
            ->assertJsonPath('data.status', 'signed');
    }

    public function test_key_rank_handover_rule_blocks_simultaneous_master_and_co_relief(): void
    {
        $phoenix = Vessel::where('imo_number', '9451234')->firstOrFail(); // Has CO relief at +14 days
        $mstRank = Rank::where('code', 'MST')->firstOrFail();
        $joining = Seafarer::where('seafarer_code', 'OG-SF-0004')->firstOrFail();

        // Within 3 days of CO relief -> must be blocked
        $this->postJson('/api/v1/rotation/rotations', [
            'vessel_id' => $phoenix->id,
            'rank_id' => $mstRank->id,
            'port_unlocode' => 'SGSIN',
            'planned_date' => now()->addDays(15)->toDateString(),
            'joining_seafarer_id' => $joining->id,
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['planned_date']);

        // 5 days apart -> allowed, and auto-creates 5 pre-joining checklist items
        $ok = $this->postJson('/api/v1/rotation/rotations', [
            'vessel_id' => $phoenix->id,
            'rank_id' => $mstRank->id,
            'port_unlocode' => 'SGSIN',
            'planned_date' => now()->addDays(20)->toDateString(),
            'joining_seafarer_id' => $joining->id,
        ])->assertCreated();

        $this->assertCount(5, $ok->json('data.checklists'));
    }

    public function test_execute_rotation_signs_off_old_crew_logs_sea_service_and_exports_fal5(): void
    {
        $mekong = Vessel::where('imo_number', '9788021')->firstOrFail();
        $mstRank = Rank::where('code', 'MST')->firstOrFail();
        $offMaster = Seafarer::where('seafarer_code', 'OG-SF-0001')->firstOrFail(); // Currently onboard Mekong
        $newMaster = Seafarer::where('seafarer_code', 'OG-SF-0004')->firstOrFail();

        $beforeSeaServices = $offMaster->seaServices()->count();

        $rot = $this->postJson('/api/v1/rotation/rotations', [
            'vessel_id' => $mekong->id,
            'rank_id' => $mstRank->id,
            'port_unlocode' => 'VNHPH',
            'planned_date' => now()->toDateString(),
            'joining_seafarer_id' => $newMaster->id,
            'off_signing_seafarer_id' => $offMaster->id,
        ])->assertCreated();

        $rotId = $rot->json('data.id');

        $this->postJson("/api/v1/rotation/rotations/{$rotId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->postJson("/api/v1/rotation/rotations/{$rotId}/execute")
            ->assertOk()
            ->assertJsonPath('data.status', 'executed');

        $this->assertSame('on_leave', $offMaster->fresh()->status);
        $this->assertSame('onboard', $newMaster->fresh()->status);
        $this->assertSame($beforeSeaServices + 1, $offMaster->seaServices()->count());

        // IMO FAL Form 5 JSON & CSV
        $fal = $this->getJson("/api/v1/rotation/vessels/{$mekong->id}/imo-crew-list")
            ->assertOk()
            ->assertJsonPath('data.form', 'IMO FAL Form 5 — Crew List');

        $this->assertGreaterThanOrEqual(2, $fal->json('data.crew_count'));

        $this->get("/api/v1/rotation/vessels/{$mekong->id}/imo-crew-list/csv")
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
