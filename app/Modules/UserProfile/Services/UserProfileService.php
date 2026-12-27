<?php

namespace App\Modules\UserProfile\Services;

use App\Modules\IdentityAccess\Models\User;
use App\Modules\UserProfile\Contracts\UserProfileServiceContract;
use App\Modules\UserProfile\Models\UserProfileView;

/**
 * Stub service for UserProfile module (FR-004, FR-005, FR-014).
 */
class UserProfileService implements UserProfileServiceContract
{
    public function getPublicProfile(int $userId): ?UserProfileView
    {
        $user = User::query()
            ->select(['id', 'nim', 'name', 'reputation_badge'])
            ->find($userId);

        if (! $user) {
            return null;
        }

        return new UserProfileView(
            id: $user->id,
            nim: $user->nim,
            name: $user->name,
            reputationBadge: $user->reputation_badge,
        );
    }
}
