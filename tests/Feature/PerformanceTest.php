<?php

namespace Tests\Feature;

use App\Modules\IdentityAccess\Models\User;
use App\Modules\ItemCatalog\Models\Item;
use App\Modules\ItemCatalog\Services\ItemCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_endpoint_paginates_twelve_items_and_caches_response(): void
    {
        $seller = User::factory()->civitas()->create();
        $this->seedItems($seller, 25);

        Cache::flush();

        $response = $this->getJson('/api/catalog?page=1');

        $response->assertOk()
            ->assertJsonPath('per_page', 12)
            ->assertJsonPath('total', 25)
            ->assertJsonCount(12, 'data');

        $this->assertTrue(Cache::has(ItemCatalogService::CATALOG_PRIMARY_KEY));

        // Second request must be served from cache without hitting the items table
        DB::enableQueryLog();
        DB::flushQueryLog();

        $cachedResponse = $this->getJson('/api/catalog?page=1');
        $cachedResponse->assertOk()->assertJsonCount(12, 'data');

        $queries = collect(DB::getQueryLog())
            ->pluck('query')
            ->filter(fn (string $sql) => str_contains(strtolower($sql), 'from "items"'));

        $this->assertCount(0, $queries);
    }

    public function test_search_endpoint_returns_filtered_paginated_results(): void
    {
        $seller = User::factory()->civitas()->create();
        $this->seedItems($seller, 5, 'Keyboard Mechanical');
        $this->seedItems($seller, 15, 'Buku Kalkulus');

        $response = $this->getJson('/api/search?q=Buku');

        $response->assertOk()
            ->assertJsonPath('per_page', 12)
            ->assertJsonPath('total', 15)
            ->assertJsonCount(12, 'data');
    }

    private function seedItems(User $seller, int $count, string $prefix = 'Barang Katalog'): void
    {
        $now = now();
        $rows = [];

        for ($i = 1; $i <= $count; $i++) {
            $name = "{$prefix} #{$i}";
            $rows[] = [
                'user_id' => $seller->id,
                'name' => $name,
                'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
                'category' => 'Elektronik',
                'condition' => 'bekas_baik',
                'description' => 'Barang dummy untuk pengujian performa pagination dan caching.',
                'price' => 50000 + ($i * 1000),
                'status' => 'available',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        Item::query()->insert($rows);
    }
}
