<?php

namespace App\Modules\IdentityAccess\Services;

use App\Modules\IdentityAccess\Contracts\SsoAuthContract;
use App\Modules\IdentityAccess\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function __construct(
        private readonly SsoAuthContract $ssoAdapter,
    ) {
    }

    /**
     * Authenticate a local administrator account using bcrypt-hashed credentials.
     */
    public function attemptLocalLogin(string $email, string $password): ?User
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            return null;
        }

        Auth::login($user);

        return $user;
    }

    /**
     * Authenticate a civitas user through the isolated Tel-U SSO adapter.
     */
    public function loginWithSso(string $ssoToken): User
    {
        $user = $this->ssoAdapter->authenticateByToken($ssoToken);
        Auth::login($user);

        return $user;
    }
}
