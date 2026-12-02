<?php

namespace Tests\Feature;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Fleet\Models\Vessel;
use App\Domains\MasterData\Models\Rank;
use App\Domains\MasterData\Models\VesselType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FleetComplianceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::where('email', 'admin@oceango.local')->firstOrFail());
    }

    public function test_fleet_readiness_evaluates_msmc_safe_to_sail_accurately(): void
    {
        $response = $this->getJson('/api/v1/fleet/readiness')->assertOk();

        $this->assertGreaterThanOrEqual(3, $response->json('summary.total_vessels'));
        $this->assertGreaterThanOrEqual(1, $response->json('summary.safe_to_sail'));
        $this->assertGreaterThanOrEqual(2, $response->json('summary.with_shortfalls'));

        $vessels = collect($response->json('data'))->keyBy('imo_number');
        $this->assertTrue($vessels['9788021']['is_safe_to_sail']); // MV MEKONG HARMONY
        $this->assertFalse($vessels['9520911']['is_safe_to_sail']); // MT PACIFIC STAR
    }

    public function test_compliance_matrix_detects_oil_tanker_and_foreign_flag_gaps(): void
    {
        $ce = Seafarer::where('seafarer_code', 'OG-SF-0002')->firstOrFail(); // VN C/E with expired COP_ADV_OIL
        $tanker = Vessel::where('imo_number', '9520911')->firstOrFail(); // SG Flag Oil Tanker
        $mekong = Vessel::where('imo_number', '9788021')->firstOrFail(); // VN Flag General Cargo
        $ceRank = Rank::where('code', 'CE')->firstOrFail();

        // 1. Check against Singapore Oil Tanker -> requires COP_ADV_OIL & SG FLAG_ENDORSEMENT
        $tankerCheck = $this->postJson('/api/v1/fleet/compliance-check', [
            'seafarer_id' => $ce->id,
            'vessel_id' => $tanker->id,
            'rank_id' => $ceRank->id,
        ])->assertOk();

        $this->assertFalse($tankerCheck->json('data.is_compliant'));
        $reqs = collect($tankerCheck->json('data.requirements'))->keyBy('code');

        $this->assertSame('expired', $reqs['COP_ADV_OIL']['status']);
        $this->assertSame('missing', $reqs['FLAG_ENDORSEMENT']['status']);
        $this->assertSame('satisfied', $reqs['COC_CE']['status']);

        // 2. Check against Vietnam Flag General Cargo -> skips FLAG_ENDORSEMENT & skips COP_ADV_OIL
        $vnCheck = $this->postJson('/api/v1/fleet/compliance-check', [
            'seafarer_id' => $ce->id,
            'vessel_id' => $mekong->id,
            'rank_id' => $ceRank->id,
        ])->assertOk();

        $vnReqs = collect($vnCheck->json('data.requirements'))->keyBy('code');
        $this->assertFalse($vnReqs->has('FLAG_ENDORSEMENT'));
        $this->assertFalse($vnReqs->has('COP_ADV_OIL'));
    }

    public function test_can_create_vessel_and_enforce_crew_assignment_guards(): void
    {
        $contType = VesselType::where('code', 'CONT')->firstOrFail();

        $created = $this->postJson('/api/v1/fleet/vessels', [
            'imo_number' => '9812345',
            'name' => 'MV HAI PHONG STAR',
            'vessel_type_id' => $contType->id,
            'flag_iso2' => 'VN',
            'class_society' => 'VR',
            'year_built' => 2023,
            'dwt' => 24000,
            'gross_tonnage' => 18500,
            'main_engine_kw' => 7200,
        ])->assertCreated();

        $vesselId = $created->json('data.id');
        $mstRank = Rank::where('code', 'MST')->firstOrFail();
        $ceRank = Rank::where('code', 'CE')->firstOrFail();

        // Already onboard Master cannot be double-booked
        $onboardMaster = Seafarer::where('seafarer_code', 'OG-SF-0001')->firstOrFail();
        $this->postJson("/api/v1/fleet/vessels/{$vesselId}/assign-crew", [
            'seafarer_id' => $onboardMaster->id,
            'rank_id' => $mstRank->id,
            'sign_on_date' => now()->toDateString(),
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['seafarer_id']);

        // Non-compliant C/E (missing Medical/BST) blocked unless bypass_compliance = true
        $poolCe = Seafarer::where('seafarer_code', 'OG-SF-0002')->firstOrFail();
        $this->postJson("/api/v1/fleet/vessels/{$vesselId}/assign-crew", [
            'seafarer_id' => $poolCe->id,
            'rank_id' => $ceRank->id,
            'sign_on_date' => now()->toDateString(),
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['compliance']);

        // Allowed with dispensation / bypass_compliance = true
        $this->postJson("/api/v1/fleet/vessels/{$vesselId}/assign-crew", [
            'seafarer_id' => $poolCe->id,
            'rank_id' => $ceRank->id,
            'sign_on_date' => now()->toDateString(),
            'bypass_compliance' => true,
        ])->assertCreated();
    }
}
