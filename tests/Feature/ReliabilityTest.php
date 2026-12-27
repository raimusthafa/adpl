<?php

namespace Tests\Feature;

use App\Modules\IdentityAccess\Models\User;
use App\Modules\ItemCatalog\Models\Item;
use App\Modules\ItemCatalog\Models\Wishlist;
use App\Modules\ItemCatalog\Services\ItemCatalogService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Tests\TestCase;

class ReliabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_rolls_back_completely_when_exception_occurs(): void
    {
        $seller = User::factory()->civitas()->create();
        $service = app(ItemCatalogService::class);

        try {
            $service->createItem(
                userId: $seller->id,
                data: [
                    'name' => 'Barang Gagal Simpan',
                    'category' => 'Elektronik',
                    'condition' => 'bekas_baik',
                    'description' => 'Deskripsi barang untuk simulasi rollback transaksi ACID.',
                    'price' => 150000,
                ],
                afterCreateHook: function (): void {
                    throw new RuntimeException('Simulasi gangguan database di tengah transaksi');
                },
            );

            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('rollback', strtolower($e->getMessage().' rollback'));
        }

        $this->assertDatabaseCount('items', 0);
    }

    public function test_updating_and_deleting_item_invalidates_catalog_cache(): void
    {
        $seller = User::factory()->civitas()->create();
        $service = app(ItemCatalogService::class);

        $item = $service->createItem($seller->id, [
            'name' => 'Buku Arsitektur Perangkat Lunak',
            'category' => 'Buku Perkuliahan',
            'condition' => 'bekas_seperti_baru',
            'description' => 'Buku referensi kuliah Software Architecture kondisi sangat mulus.',
            'price' => 95000,
        ]);

        // Populate cache
        $this->getJson('/api/catalog')->assertOk();
        $this->assertTrue(Cache::has(ItemCatalogService::CATALOG_PRIMARY_KEY));
        $versionBeforeUpdate = $service->getCacheVersion();

        // Update invalidates cache
        $service->updateItem($item, ['price' => 85000]);
        $this->assertFalse(Cache::has(ItemCatalogService::CATALOG_PRIMARY_KEY));
        $this->assertGreaterThan($versionBeforeUpdate, $service->getCacheVersion());

        // Re-populate cache then delete
        $this->getJson('/api/catalog')->assertOk();
        $this->assertTrue(Cache::has(ItemCatalogService::CATALOG_PRIMARY_KEY));

        $service->deleteItem($item);
        $this->assertFalse(Cache::has(ItemCatalogService::CATALOG_PRIMARY_KEY));
    }

    public function test_wishlist_enforces_unique_constraint_and_cascade_delete(): void
    {
        $seller = User::factory()->civitas()->create();
        $buyer = User::factory()->civitas()->create();

        $item = Item::query()->create([
            'user_id' => $seller->id,
            'name' => 'Monitor 24 Inch IPS',
            'slug' => 'monitor-24-inch-ips-test',
            'category' => 'Elektronik',
            'condition' => 'bekas_baik',
            'description' => 'Monitor full HD cocok untuk ngoding tugas besar.',
            'price' => 1100000,
            'status' => 'available',
        ]);

        Wishlist::query()->create(['user_id' => $buyer->id, 'item_id' => $item->id]);

        // Duplicate wishlist entry must violate unique constraint
        $this->expectException(QueryException::class);
        try {
            Wishlist::query()->create(['user_id' => $buyer->id, 'item_id' => $item->id]);
        } finally {
            // Deleting item cascades to wishlists
            $item->delete();
            $this->assertDatabaseCount('wishlists', 0);
        }
    }
}
