<?php

namespace App\Modules\IdentityAccess\Adapters;

use App\Modules\IdentityAccess\Contracts\SsoAuthContract;
use App\Modules\IdentityAccess\Exceptions\SsoIntegrationException;
use App\Modules\IdentityAccess\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Adapter Pattern (Use an Intermediary) - Interoperability (Priority 4).
 *
 * Isolates all HTTP communication with the external Telkom University SSO service.
 * Other modules only depend on the internal User identity model.
 */
class TeluSsoAdapter implements SsoAuthContract
{
    public function authenticateByToken(string $ssoToken): User
    {
        $baseUrl = rtrim((string) config('services.telu_sso.base_url'), '/');
        $timeout = (int) config('services.telu_sso.timeout', 3);

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->withToken($ssoToken)
                ->get("{$baseUrl}/verify");
        } catch (ConnectionException $e) {
            Log::warning('Tel-U SSO timeout/connection failure', ['error' => $e->getMessage()]);

            throw new SsoIntegrationException(
                'Layanan SSO Telkom University sedang lambat atau tidak dapat dijangkau. Silakan coba beberapa saat lagi.',
                504,
                $e,
            );
        } catch (Throwable $e) {
            Log::error('Tel-U SSO unexpected error', ['error' => $e->getMessage()]);

            throw new SsoIntegrationException(
                'Terjadi gangguan saat menghubungi layanan SSO Telkom University.',
                503,
                $e,
            );
        }

        if ($response->serverError()) {
            throw new SsoIntegrationException(
                'Layanan SSO Telkom University sedang mengalami gangguan internal. Sesi aktif tetap berjalan normal.',
                503,
            );
        }

        if ($response->clientError()) {
            throw new SsoIntegrationException(
                'Token atau kredensial SSO Telkom University tidak valid.',
                401,
            );
        }

        $payload = $response->json();

        if (! is_array($payload) || empty($payload['nim']) || empty($payload['name'])) {
            throw new SsoIntegrationException(
                'Format respons dari layanan SSO Telkom University tidak sesuai.',
                502,
            );
        }

        return $this->mapToInternalUser($payload);
    }

    /**
     * Map external campus identity (NIM, name, email) to internal User entity.
     *
     * @param  array<string, mixed>  $payload
     */
    private function mapToInternalUser(array $payload): User
    {
        $nim = (string) $payload['nim'];
        $name = (string) $payload['name'];
        $email = (string) ($payload['email'] ?? "{$nim}@student.telkomuniversity.ac.id");

        return User::query()->updateOrCreate(
            ['nim' => $nim],
            [
                'name' => $name,
                'email' => $email,
                'role' => User::ROLE_CIVITAS,
            ],
        );
    }
}
