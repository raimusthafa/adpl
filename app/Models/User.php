<?php

namespace App\Models;

use App\Modules\IdentityAccess\Models\User as IdentityUser;

/**
 * Backwards-compatible alias pointing to the IdentityAccess module's User model.
 */
class User extends IdentityUser
{
}
