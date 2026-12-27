<?php

namespace App\Modules\UserProfile\Contracts;

use App\Modules\UserProfile\Models\UserProfileView;

interface UserProfileServiceContract
{
    /**
     * Read-only contract to fetch public profile summary for cross-module consumers (e.g. Search).
     */
    public function getPublicProfile(int $userId): ?UserProfileView;
}
