<?php

namespace App\Modules\IdentityAccess\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Exceptions\SsoIntegrationException;
use App\Modules\IdentityAccess\Http\Requests\LoginRequest;
use App\Modules\IdentityAccess\Http\Requests\SsoLoginRequest;
use App\Modules\IdentityAccess\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {
    }

    /**
     * Login Lokal (Admin / Akun Lokal)
     *
     * Memverifikasi kredensial lokal dengan hash bcrypt. Dibatasi maksimal 5 percobaan per menit (rate limiting).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = $this->authService->attemptLocalLogin($credentials['email'], $credentials['password']);

        if (! $user) {
            return response()->json([
                'message' => 'Email atau kata sandi salah.',
            ], 401);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'message' => 'Login berhasil.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    /**
     * Login SSO Telkom University
     *
     * Mengisolasi validasi token ke layanan SSO eksternal melalui TeluSsoAdapter dan memetakannya ke identitas internal.
     */
    public function loginSso(SsoLoginRequest $request): JsonResponse
    {
        try {
            $user = $this->authService->loginWithSso($request->validated('sso_token'));
        } catch (SsoIntegrationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error' => 'sso_unavailable',
            ], $e->statusCode);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'message' => 'Autentikasi SSO berhasil.',
            'user' => [
                'id' => $user->id,
                'nim' => $user->nim,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request): JsonResponse
    {
        Auth::logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }
}
