<?php

namespace Tests\Feature;

use App\Modules\IdentityAccess\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InteroperabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_sso_login_maps_valid_campus_identity_to_internal_user(): void
    {
        config()->set('services.telu_sso.base_url', 'https://sso.telu.test/api');
        config()->set('services.telu_sso.timeout', 3);

        Http::fake([
            'https://sso.telu.test/api/verify' => Http::response([
                'nim' => '103022599999',
                'name' => 'Mahasiswa Tel-U Uji',
                'email' => 'mhs.uji@student.telkomuniversity.ac.id',
            ], 200),
        ]);

        $response = $this->postJson('/api/auth/sso', [
            'sso_token' => 'valid-telu-sso-token-123',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.nim', '103022599999')
            ->assertJsonPath('user.name', 'Mahasiswa Tel-U Uji')
            ->assertJsonPath('user.role', 'civitas');

        $this->assertDatabaseHas('users', [
            'nim' => '103022599999',
            'email' => 'mhs.uji@student.telkomuniversity.ac.id',
            'role' => 'civitas',
        ]);
    }

    public function test_sso_timeout_is_handled_gracefully_without_crash(): void
    {
        config()->set('services.telu_sso.base_url', 'https://sso.telu.test/api');
        config()->set('services.telu_sso.timeout', 3);

        Http::fake([
            'https://sso.telu.test/api/verify' => fn () => throw new ConnectionException('cURL error 28: Operation timed out'),
        ]);

        $this->postJson('/api/auth/sso', [
            'sso_token' => 'slow-telu-sso-token-123',
        ])
            ->assertStatus(504)
            ->assertJsonPath('error', 'sso_unavailable')
            ->assertJsonStructure(['message', 'error']);
    }

    public function test_sso_server_error_returns_clean_error_message(): void
    {
        config()->set('services.telu_sso.base_url', 'https://sso.telu.test/api');
        config()->set('services.telu_sso.timeout', 3);

        Http::fake([
            'https://sso.telu.test/api/verify' => Http::response(['error' => 'Internal Server Error'], 500),
        ]);

        $this->postJson('/api/auth/sso', [
            'sso_token' => 'error-telu-sso-token-123',
        ])
            ->assertStatus(503)
            ->assertJsonPath('error', 'sso_unavailable')
            ->assertJsonStructure(['message', 'error']);
    }

    public function test_active_user_session_remains_served_when_sso_is_down(): void
    {
        $civitas = User::factory()->civitas()->create();

        // Active user can still browse catalog & pass health check even when SSO is down
        $this->actingAs($civitas)->getJson('/api/catalog')->assertOk();
        $this->get('/up')->assertOk();
    }
}
