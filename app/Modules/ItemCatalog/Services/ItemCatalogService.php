<?php

namespace App\Modules\ItemCatalog\Services;

use App\Modules\ItemCatalog\Contracts\ItemCatalogReadContract;
use App\Modules\ItemCatalog\Models\Item;
use App\Modules\ItemCatalog\Models\Wishlist;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Core service for ItemCatalog module (FR-006..FR-009, FR-011, FR-012).
 *
 * Implements:
 * - ACID transactions with automatic rollback on exception (Reliability, Priority 5)
 * - Short-lived TTL caching with explicit cache invalidation on write (Performance & Reliability)
 */
class ItemCatalogService implements ItemCatalogReadContract
{
    public const CACHE_TTL_SECONDS = 60;
    public const CATALOG_PRIMARY_KEY = 'catalog:items:page:1';
    public const CATALOG_VERSION_KEY = 'catalog:version';

    public function getCacheVersion(): int
    {
        return (int) Cache::get(self::CATALOG_VERSION_KEY, 1);
    }

    /**
     * @return array<string, mixed>
     */
    public function paginateCatalog(?string $category = null, int $page = 1, int $perPage = 12): array
    {
        $cacheKey = $this->catalogCacheKey($category, $page, $perPage);

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($category, $page, $perPage): array {
            return Item::query()
                ->with('seller:id,name,nim,reputation_badge')
                ->where('status', 'available')
                ->when($category, fn($q) => $q->where('category', $category))
                ->latest('id')
                ->paginate($perPage, ['*'], 'page', $page)
                ->toArray();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function searchAvailableItems(?string $keyword, ?string $category = null, int $page = 1, int $perPage = 12): array
    {
        return Item::query()
            ->with('seller:id,name,nim,reputation_badge')
            ->where('status', 'available')
            ->when($keyword, function ($q) use ($keyword): void {
                $like = '%' . trim($keyword) . '%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('category', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->when($category, fn($q) => $q->where('category', $category))
            ->latest('id')
            ->paginate($perPage, ['*'], 'page', $page)
            ->toArray();
    }

    /**
     * Store a new item inside an ACID transaction and invalidate catalog caches.
     *
     * @param  array<string, mixed>  $data
     * @param  (Closure(Item): void)|null  $afterCreateHook
     */
    public function createItem(int $userId, array $data, ?Closure $afterCreateHook = null): Item
    {
        $item = DB::transaction(function () use ($userId, $data, $afterCreateHook): Item {
            $slug = Str::slug((string) $data['name']) . '-' . Str::lower(Str::random(6));
            $item = Item::query()->create([
                'user_id' => $userId,
                'name' => $data['name'],
                'slug' => $slug,
                'category' => $data['category'],
                'condition' => $data['condition'] ?? 'bekas_baik',
                'description' => $data['description'],
                'price' => (int) $data['price'],
                'photo_path' => $data['photo_path'] ?? null,
                'status' => $data['status'] ?? 'available',
            ]);
            if ($afterCreateHook !== null) {
                $afterCreateHook($item);
            }
            return $item;
        });
        $this->invalidateCache($item->id);
        return $item;
    }

    /**
     * Update an existing item inside an ACID transaction and invalidate catalog caches.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateItem(Item $item, array $data): Item
    {
        $updated = DB::transaction(function () use ($item, $data): Item {
            $item->fill($data);
            $item->save();

            return $item->fresh();
        });

        $this->invalidateCache($updated->id);

        return $updated;
    }

    /**
     * Delete an item inside an ACID transaction and invalidate catalog caches.
     */
    public function deleteItem(Item $item): bool
    {
        $itemId = $item->id;

        $deleted = DB::transaction(function () use ($item): bool {
            return (bool) $item->delete();
        });

        $this->invalidateCache($itemId);

        return $deleted;
    }

    /**
     * Add or remove an item from a user's wishlist atomically.
     */
    public function toggleWishlist(int $userId, int $itemId): array
    {
        return DB::transaction(function () use ($userId, $itemId): array {
            $existing = Wishlist::query()
                ->where('user_id', $userId)
                ->where('item_id', $itemId)
                ->first();

            if ($existing) {
                $existing->delete();

                return ['wishlisted' => false, 'item_id' => $itemId];
            }

            Wishlist::query()->create([
                'user_id' => $userId,
                'item_id' => $itemId,
            ]);

            return ['wishlisted' => true, 'item_id' => $itemId];
        });
    }

    public function catalogCacheKey(?string $category = null, int $page = 1, int $perPage = 12): string
    {
        if ($category === null && $page === 1 && $perPage === 12) {
            return self::CATALOG_PRIMARY_KEY;
        }

        $version = $this->getCacheVersion();
        $catSegment = $category ? Str::slug($category) : 'all';

        return "catalog:v{$version}:items:{$catSegment}:page:{$page}:per:{$perPage}";
    }

    /**
     * Explicit cache invalidation after any write to prevent stale reads (Reliability > Performance).
     */
    public function invalidateCache(?int $itemId = null): void
    {
        Cache::forget(self::CATALOG_PRIMARY_KEY);
        Cache::forget('catalog:items:all');

        if ($itemId !== null) {
            Cache::forget("catalog:item:{$itemId}");
        }

        $nextVersion = $this->getCacheVersion() + 1;
        Cache::forever(self::CATALOG_VERSION_KEY, $nextVersion);
    }
}
