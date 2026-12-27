<?php

namespace Tests\Feature;

use App\Modules\AdministrationAudit\Models\AuditLog;
use App\Modules\IdentityAccess\Models\User;
use App\Modules\ItemCatalog\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_admin_endpoints(): void
    {
        $seller = User::factory()->civitas()->create();
        $item = $this->createSampleItem($seller);

        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $this->deleteJson("/api/admin/items/{$item->id}")->assertUnauthorized();
    }

    public function test_civitas_user_is_forbidden_from_accessing_admin_endpoints(): void
    {
        $civitas = User::factory()->civitas()->create();
        $item = $this->createSampleItem($civitas);

        $this->actingAs($civitas)
            ->getJson('/api/admin/dashboard')
            ->assertForbidden();

        $this->actingAs($civitas)
            ->deleteJson("/api/admin/items/{$item->id}")
            ->assertForbidden();
    }

    public function test_login_endpoint_is_rate_limited_after_five_attempts(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@telu-marketplace.test',
            'password' => Hash::make('AdminTelU123!'),
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'admin@telu-marketplace.test',
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        $this->postJson('/api/auth/login', [
            'email' => 'admin@telu-marketplace.test',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_admin_password_is_stored_using_bcrypt_hash(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@telu-marketplace.test',
            'password' => Hash::make('AdminTelU123!'),
        ]);

        $this->assertStringStartsWith('$2y$', (string) $admin->password);
        $this->assertSame('bcrypt', Hash::info((string) $admin->password)['algoName']);
        $this->assertTrue(Hash::check('AdminTelU123!', (string) $admin->password));
    }

    public function test_admin_deleting_item_automatically_creates_audit_log_record(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->civitas()->create();
        $item = $this->createSampleItem($seller);

        $this->actingAs($admin)
            ->deleteJson("/api/admin/items/{$item->id}", [
                'reason' => 'Melanggar kebijakan barang terlarang',
            ])
            ->assertOk();

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'item.deleted_by_admin',
            'target_type' => 'items',
            'target_id' => $item->id,
        ]);
        $this->assertSame(1, AuditLog::query()->count());
    }

    public function test_store_item_request_validates_input_strictly(): void
    {
        $civitas = User::factory()->civitas()->create();

        $this->actingAs($civitas)
            ->postJson('/api/items', [
                'name' => 'A',
                'price' => -500,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'category', 'description', 'price']);
    }

    private function createSampleItem(User $seller): Item
    {
        return Item::query()->create([
            'user_id' => $seller->id,
            'name' => 'Laptop Bekas Uji Keamanan',
            'slug' => 'laptop-bekas-uji-'.uniqid(),
            'category' => 'Elektronik',
            'condition' => 'bekas_baik',
            'description' => 'Barang dummy untuk pengujian skenario keamanan RBAC dan audit trail.',
            'price' => 3500000,
            'status' => 'available',
        ]);
    }
}
