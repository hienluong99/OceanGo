<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_can_login_and_fetch_profile_and_logout(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@oceango.local',
            'password' => 'password',
            'device_name' => 'phpunit-web',
        ])->assertOk()
          ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email', 'roles']]);

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@oceango.local')
            ->assertJsonPath('user.roles.0.slug', 'super_admin');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@oceango.local',
            'password' => 'wrong-password',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['email']);
    }
}
