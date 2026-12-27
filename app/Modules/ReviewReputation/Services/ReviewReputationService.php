<?php

namespace App\Modules\ReviewReputation\Services;

use App\Modules\ReviewReputation\Contracts\ReviewReputationServiceContract;
use App\Modules\ReviewReputation\Models\Review;

/**
 * Stub service for ReviewReputation module (FR-015, FR-016).
 */
class ReviewReputationService implements ReviewReputationServiceContract
{
    public function getUserReputation(int $userId): array
    {
        $query = Review::query()->where('reviewed_user_id', $userId);

        return [
            'average_rating' => round((float) ($query->avg('rating') ?? 0), 2),
            'review_count' => $query->count(),
        ];
    }
}
