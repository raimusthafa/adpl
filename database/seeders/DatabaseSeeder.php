<?php

namespace Database\Seeders;

use App\Modules\IdentityAccess\Models\User;
use App\Modules\ItemCatalog\Models\Item;
use App\Modules\ItemCatalog\Models\Wishlist;
use App\Modules\ReviewReputation\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with:
     * - 1 local admin account (bcrypt password via Hash::make)
     * - 5 civitas accounts
     * - 500 dummy marketplace items for pagination & response time testing (< 3s)
     */
    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@telu-marketplace.test'],
            [
                'nim' => null,
                'name' => 'Administrator TelU-Marketplace',
                'password' => Hash::make('AdminTelU123!'),
                'role' => User::ROLE_ADMIN,
                'reputation_badge' => 'administrator',
                'email_verified_at' => now(),
            ],
        );

        $civitasProfiles = [
            ['nim' => '103022530025', 'name' => 'Raihan Musthafa Kamal', 'email' => 'raihan@student.telkomuniversity.ac.id'],
            ['nim' => '103022500055', 'name' => 'Muhamad Atsal Siraj Al Farabi', 'email' => 'atsal@student.telkomuniversity.ac.id'],
            ['nim' => '103022500030', 'name' => 'Muhammad Fakhry Ardiansyah', 'email' => 'fakhry@student.telkomuniversity.ac.id'],
            ['nim' => '103022500044', 'name' => 'Randu Suluh Ilalang', 'email' => 'randu@student.telkomuniversity.ac.id'],
            ['nim' => '103022500007', 'name' => 'Damar Syahada Kusuma', 'email' => 'damar@student.telkomuniversity.ac.id'],
        ];

        $civitasUsers = collect($civitasProfiles)->map(function (array $profile): User {
            return User::query()->firstOrCreate(
                ['nim' => $profile['nim']],
                [
                    'name' => $profile['name'],
                    'email' => $profile['email'],
                    'password' => Hash::make('Civitas123!'),
                    'role' => User::ROLE_CIVITAS,
                    'reputation_badge' => 'trusted_seller',
                    'email_verified_at' => now(),
                ],
            );
        });

        $categories = [
            'Elektronik' => ['Mouse Wireless Logitech', 'Keyboard Mechanical', 'Headset Gaming', 'Monitor 24 Inch', 'Webcam Full HD', 'Powerbank 20000mAh'],
            'Buku Perkuliahan' => ['Buku Software Architecture', 'Buku Algoritma & Struktur Data', 'Buku Kalkulus Purcell', 'Buku Basis Data', 'Buku Jaringan Komputer', 'Modul RKPL Tel-U'],
            'Peralatan Asrama' => ['Kipas Angin Mini', 'Lampu Meja Belajar LED', 'Rak Sepatu Lipat', 'Ketel Listrik Portable', 'Dispenser Galon Mini', 'Meja Lipat Laptop'],
            'Gadget' => ['Charger GaN 65W', 'Earbuds Bluetooth', 'Stand HP Aluminium', 'Smartwatch Preloved', 'Kabel USB-C Braided', 'Holder Tablet'],
            'Komponen PC/Laptop' => ['RAM DDR4 16GB', 'SSD NVMe 512GB', 'Cooling Pad Laptop', 'Hub USB-C 7-in-1', 'Adapter HDMI ke VGA', 'Tas Laptop 15.6 Inch'],
            'Fashion' => ['Jaket Hoodie Tel-U', 'Kemeja Flanel Preloved', 'Totebag Kanvas Kuliah', 'Sepatu Sneakers Casual', 'Topi Baseball', 'Jas Almamater M'],
        ];

        $conditions = ['baru', 'bekas_seperti_baru', 'bekas_baik', 'bekas_layak'];
        $now = now();
        $rows = [];
        $sellerIds = $civitasUsers->pluck('id')->all();

        for ($i = 1; $i <= 500; $i++) {
            $category = array_keys($categories)[($i - 1) % count($categories)];
            $baseNames = $categories[$category];
            $baseName = $baseNames[($i - 1) % count($baseNames)];
            $name = "{$baseName} #{$i}";
            $condition = $conditions[($i - 1) % count($conditions)];

            $rows[] = [
                'user_id' => $sellerIds[($i - 1) % count($sellerIds)],
                'name' => $name,
                'slug' => Str::slug($name).'-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'category' => $category,
                'condition' => $condition,
                'description' => "Barang {$condition} siap COD di area kampus Telkom University (GKU / TULT / Asrama). Dijual karena sudah tidak terpakai.",
                'price' => 15000 + (($i * 7500) % 750000),
                'photo_path' => null,
                'status' => 'available',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (Item::query()->count() === 0) {
            foreach (array_chunk($rows, 100) as $chunk) {
                Item::query()->insert($chunk);
            }
        }

        $firstItem = Item::query()->first();
        if ($firstItem && $civitasUsers->count() >= 2) {
            Wishlist::query()->firstOrCreate([
                'user_id' => $civitasUsers[1]->id,
                'item_id' => $firstItem->id,
            ]);

            Review::query()->firstOrCreate(
                [
                    'reviewer_id' => $civitasUsers[1]->id,
                    'reviewed_user_id' => $civitasUsers[0]->id,
                    'item_id' => $firstItem->id,
                ],
                [
                    'rating' => 5,
                    'comment' => 'Penjual ramah dan COD tepat waktu di area TULT.',
                ],
            );
        }

        unset($admin);
    }
}
