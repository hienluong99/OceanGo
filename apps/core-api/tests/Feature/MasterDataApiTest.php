<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MasterDataApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJson([
                'service' => 'oceango-core-api',
                'status' => 'ok',
            ]);
    }

    public function test_master_data_requires_authentication(): void
    {
        $this->getJson('/api/v1/master-data/summary')->assertUnauthorized();
    }

    public function test_master_data_summary_returns_seeded_collections(): void
    {
        Sanctum::actingAs(User::where('email', 'admin@oceango.local')->firstOrFail());

        $response = $this->getJson('/api/v1/master-data/summary')->assertOk();

        $this->assertGreaterThanOrEqual(20, count($response->json('countries')));
        $this->assertGreaterThanOrEqual(20, count($response->json('ports')));
        $this->assertGreaterThanOrEqual(15, count($response->json('ranks')));
        $this->assertGreaterThanOrEqual(8, count($response->json('vessel_types')));
        $this->assertGreaterThanOrEqual(15, count($response->json('certificate_types')));
        $this->assertGreaterThanOrEqual(5, count($response->json('currencies')));
    }

    public function test_ports_endpoint_supports_search_and_eca_filter(): void
    {
        Sanctum::actingAs(User::where('email', 'admin@oceango.local')->firstOrFail());

        $this->getJson('/api/v1/master-data/ports?q=SGSIN')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['unlocode' => 'SGSIN', 'name' => 'Singapore']);

        $ecaResponse = $this->getJson('/api/v1/master-data/ports?eca=1')->assertOk();
        $this->assertNotEmpty($ecaResponse->json('data'));
        foreach ($ecaResponse->json('data') as $port) {
            $this->assertTrue($port['is_eca_zone']);
        }
    }

    public function test_ranks_endpoint_filters_by_department(): void
    {
        Sanctum::actingAs(User::where('email', 'admin@oceango.local')->firstOrFail());

        $response = $this->getJson('/api/v1/master-data/ranks?department=deck')->assertOk();
        $this->assertNotEmpty($response->json('data'));

        foreach ($response->json('data') as $rank) {
            $this->assertSame('deck', $rank['department']);
        }
    }

    public function test_seeded_admin_has_super_admin_role_and_permissions(): void
    {
        $admin = User::where('email', 'admin@oceango.local')->firstOrFail();

        $this->assertTrue($admin->hasRole('super_admin'));
        $this->assertTrue($admin->hasPermission('crewing.manage'));
        $this->assertTrue($admin->hasPermission('voyage.manage'));
        $this->assertFalse($admin->hasRole('seafarer'));
    }
}
