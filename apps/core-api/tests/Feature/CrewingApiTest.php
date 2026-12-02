<?php

namespace Tests\Feature;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Crewing\Models\SeafarerCertificate;
use App\Domains\MasterData\Models\CertificateType;
use App\Domains\MasterData\Models\Rank;
use App\Domains\MasterData\Models\VesselType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CrewingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::where('email', 'admin@oceango.local')->firstOrFail());
    }

    public function test_can_create_seafarer_and_transition_lifecycle_states(): void
    {
        $rank = Rank::where('code', '3O')->firstOrFail();

        $create = $this->postJson('/api/v1/crewing/seafarers', [
            'first_name' => 'Quoc Bao',
            'last_name' => 'Ho',
            'date_of_birth' => '1995-08-20',
            'nationality_iso2' => 'VN',
            'rank_id' => $rank->id,
            'seaman_book_number' => 'VN-SB-999001',
        ])->assertCreated();

        $seafarerId = $create->json('data.id');
        $this->assertStringStartsWith('OG-SF-', $create->json('data.seafarer_code'));
        $this->assertSame('applicant', $create->json('data.status'));

        // Invalid direct jump applicant -> onboard must fail
        $this->postJson("/api/v1/crewing/seafarers/{$seafarerId}/transition", [
            'status' => 'onboard',
        ])->assertStatus(422);

        // Valid transition applicant -> pool -> planned -> onboard
        $this->postJson("/api/v1/crewing/seafarers/{$seafarerId}/transition", ['status' => 'pool'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pool');

        $this->postJson("/api/v1/crewing/seafarers/{$seafarerId}/transition", ['status' => 'planned'])
            ->assertOk();

        $this->postJson("/api/v1/crewing/seafarers/{$seafarerId}/transition", ['status' => 'onboard'])
            ->assertOk()
            ->assertJsonPath('data.status', 'onboard');
    }

    public function test_can_presign_upload_create_and_renew_certificate_with_versioning(): void
    {
        $seafarer = Seafarer::firstOrFail();
        $certType = CertificateType::where('code', 'COP_PSCRB')->firstOrFail();

        $presign = $this->postJson("/api/v1/crewing/seafarers/{$seafarer->id}/certificates/presign-upload", [
            'certificate_type_id' => $certType->id,
            'file_name' => 'pscrb-scan.pdf',
            'mime_type' => 'application/pdf',
        ])->assertOk();

        $s3Key = $presign->json('data.s3_key');
        $this->assertStringContainsString("seafarers/{$seafarer->id}/certificates/cop_pscrb/", $s3Key);
        $this->assertStringContainsString('X-Amz-Signature', $presign->json('data.upload_url'));

        // Store v1
        $v1 = $this->postJson("/api/v1/crewing/seafarers/{$seafarer->id}/certificates", [
            'certificate_type_id' => $certType->id,
            'certificate_number' => 'PSCRB-2022-100',
            'issuing_country_iso2' => 'VN',
            'issue_date' => now()->subYears(4)->toDateString(),
            'expiry_date' => now()->addDays(15)->toDateString(),
            's3_key' => $s3Key,
            'file_name' => 'pscrb-scan.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 245000,
        ])->assertCreated();

        $v1Id = $v1->json('data.id');
        $this->assertSame(1, $v1->json('data.version'));
        $this->assertSame('expiring_soon', $v1->json('data.status'));
        $this->assertSame('red', $v1->json('data.alert_level'));

        // Download presigned URL
        $this->getJson("/api/v1/crewing/certificates/{$v1Id}/download-url")
            ->assertOk()
            ->assertJsonStructure(['data' => ['download_url', 'file_name', 'expires_in_seconds']]);

        // Renew to v2
        $v2 = $this->postJson("/api/v1/crewing/certificates/{$v1Id}/renew", [
            'certificate_number' => 'PSCRB-2026-999',
            'issue_date' => now()->toDateString(),
            'expiry_date' => now()->addYears(5)->toDateString(),
        ])->assertCreated();

        $this->assertSame(2, $v2->json('data.version'));
        $this->assertTrue($v2->json('data.is_current'));
        $this->assertSame('valid', $v2->json('data.status'));

        $oldCert = SeafarerCertificate::findOrFail($v1Id);
        $this->assertFalse($oldCert->is_current);
        $this->assertSame($v2->json('data.id'), $oldCert->replaced_by_id);
    }

    public function test_can_add_sea_service_and_query_expiring_certificates_radar(): void
    {
        $seafarer = Seafarer::firstOrFail();
        $vesselType = VesselType::where('code', 'CONT')->firstOrFail();
        $rank = Rank::where('code', 'CO')->firstOrFail();

        $this->postJson("/api/v1/crewing/seafarers/{$seafarer->id}/sea-services", [
            'vessel_name' => 'MV SAIGON EXPRESS',
            'imo_number' => '9701122',
            'vessel_type_id' => $vesselType->id,
            'rank_id' => $rank->id,
            'flag_iso2' => 'SG',
            'gross_tonnage' => 28000,
            'engine_kw' => 9500,
            'sign_on_date' => '2024-01-01',
            'sign_off_date' => '2024-07-01',
            'sign_off_reason' => 'contract_completed',
        ])->assertCreated()
          ->assertJsonPath('data.duration_days', 182);

        $expiring = $this->getJson('/api/v1/crewing/certificates/expiring?days=90')->assertOk();
        $this->assertGreaterThanOrEqual(1, $expiring->json('summary.expired'));
        $this->assertGreaterThanOrEqual(1, $expiring->json('summary.red_30d'));
        $this->assertGreaterThanOrEqual(1, $expiring->json('summary.amber_90d'));

        $this->artisan('oceango:check-expiring-certs')->assertExitCode(0);
    }
}
