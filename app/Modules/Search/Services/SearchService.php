<?php

namespace App\Modules\Search\Services;

use App\Modules\ItemCatalog\Contracts\ItemCatalogReadContract;
use App\Modules\ItemCatalog\Services\ItemCatalogService;
use App\Modules\UserProfile\Contracts\UserProfileServiceContract;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Search module service (FR-010, FR-013 / Performance, Priority 4).
 *
 * Strictly uses read-only contracts from ItemCatalog and UserProfile without
 * directly writing to other modules' database tables (no circular dependency).
 */
class SearchService
{
    public const CACHE_TTL_SECONDS = 60;

    public function __construct(
        private readonly ItemCatalogReadContract $catalogReader,
        private readonly UserProfileServiceContract $profileReader,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function search(?string $keyword, ?string $category = null, int $page = 1, int $perPage = 12): array
    {
        $version = (int) Cache::get(ItemCatalogService::CATALOG_VERSION_KEY, 1);
        $hash = md5(json_encode([
            'q' => Str::lower(trim((string) $keyword)),
            'category' => Str::lower(trim((string) $category)),
            'page' => $page,
            'per_page' => $perPage,
        ]));

        $cacheKey = "search:v{$version}:{$hash}";

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($keyword, $category, $page, $perPage): array {
            return $this->catalogReader->searchAvailableItems(
                keyword: $keyword,
                category: $category,
                page: $page,
                perPage: $perPage,
            );
        });
    }

    /**
     * Example cross-module read-only call to UserProfile stub contract.
     *
     * @return array{id: int, nim: string|null, name: string, reputation_badge: string}|null
     */
    public function findSellerSummary(int $userId): ?array
    {
        return $this->profileReader->getPublicProfile($userId)?->toArray();
    }
}
