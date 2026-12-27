<?php

namespace App\Modules\IdentityAccess\Contracts;

use App\Modules\IdentityAccess\Models\User;

interface SsoAuthContract
{
    /**
     * Validate a Telkom University SSO token and map the campus identity to an internal User.
     *
     * @throws \App\Modules\IdentityAccess\Exceptions\SsoIntegrationException
     */
    public function authenticateByToken(string $ssoToken): User;
}
