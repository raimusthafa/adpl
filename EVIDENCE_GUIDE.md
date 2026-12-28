# TelU-Marketplace PoC — Evidence Guide (Sesuai Laporan Tugas Software Framework)

Panduan ini disusun **selaras 1-to-1** dengan struktur laporan `Dukungan Software Framework pada Penerapan ASR TelU-Marketplace.pdf` — mencakup referensi **R1–R9**, mitigasi *trade-off* (**Tabel 2**), serta bagian bukti **4.1–4.5**.

> **Catatan Kesesuaian Versi pada Tabel 3 Laporan (R1–R5, R7):**
> Di draf laporan tertulis **Laravel 11.x Official Docs**, sedangkan proyek lokal ter-bootstrap pada **Laravel 13 (`^13.17`)** (lihat `composer.json` baris 11). Semua API yang dikutip (`Middleware`, `Hash::make`, `RateLimiter`, `FormRequest`, `Events/Listeners`, `DB::transaction`, `Cache::remember`/`forget`, `paginate()`, `Http::timeout()`) bekerja sama. Disarankan mengganti label **"Laravel 11.x"** di draf laporan menjadi **"Laravel 13.x"** (atau menyesuaikan PDF referensi yang diunduh) agar konsisten 100% dengan screenshot `composer.json`.

---

## 0. Struktur Modular Monolith (6 Modul)

```text
app/Modules/
├── IdentityAccess/         # Inti — Tidak bergantung pada modul lain
│   ├── Adapters/TeluSsoAdapter.php
│   ├── Contracts/SsoAuthContract.php
│   ├── Exceptions/SsoIntegrationException.php
│   ├── Http/Controllers/AuthController.php
│   ├── Http/Requests/{LoginRequest,SsoLoginRequest}.php
│   ├── Middleware/EnsureUserHasRole.php
│   ├── Models/User.php
│   └── Services/AuthService.php
├── UserProfile/            # Stub — Bergantung ke IdentityAccess
│   ├── Contracts/UserProfileServiceContract.php
│   ├── Models/UserProfileView.php
│   └── Services/UserProfileService.php
├── ReviewReputation/       # Stub — Bergantung ke IdentityAccess
│   ├── Contracts/ReviewReputationServiceContract.php
│   ├── Models/Review.php
│   └── Services/ReviewReputationService.php
├── ItemCatalog/            # Inti — Bergantung ke IdentityAccess
│   ├── Contracts/ItemCatalogReadContract.php
│   ├── Http/Controllers/{ItemCatalogController,ItemWebController}.php
│   ├── Http/Requests/{StoreItemRequest,UpdateItemRequest}.php
│   ├── Http/Resources/ItemResource.php
│   ├── Models/{Item,Wishlist}.php
│   └── Services/ItemCatalogService.php
├── Search/                 # Inti — Read-only via kontrak ItemCatalog & UserProfile
│   ├── Http/Controllers/SearchController.php
│   └── Services/SearchService.php
└── AdministrationAudit/    # Inti — Bergantung ke IdentityAccess & ItemCatalogService
    ├── Events/AdminActionOccurred.php
    ├── Http/Controllers/AdminController.php
    ├── Http/Resources/AuditLogResource.php
    ├── Listeners/RecordAdminAuditLog.php
    ├── Models/AuditLog.php
    └── Services/AdministrationService.php
```

---

## 4.1 Bukti Dukungan Security & Auditability *(Ref: R1, R2, R3 — Prioritas 5 & 3)*

- **Configuration Evidence:**
  - `config/hashing.php` **L16, L24–L27** — driver `bcrypt` & `rounds => env('BCRYPT_ROUNDS', 12)`
  - `.env.example` **L16** — `BCRYPT_ROUNDS=12`
  - `bootstrap/app.php` **L3, L12, L17–L18** — registrasi route API & alias middleware `'role' => EnsureUserHasRole::class`
  - `app/Providers/AppServiceProvider.php` **L40–L43, L53** — `RateLimiter::for('login', ...)` (`Limit::perMinute(5)`) & `Event::listen(AdminActionOccurred::class, RecordAdminAuditLog::class)`
- **Implementation Evidence:**
  - `app/Modules/IdentityAccess/Middleware/EnsureUserHasRole.php` **L12–L27** — `401` (`HTTP_UNAUTHORIZED`) & `403` (`HTTP_FORBIDDEN`)
  - `routes/api.php` **L17–L18, L36** — `throttle:login` & `middleware('role:admin')`
  - `app/Modules/ItemCatalog/Http/Requests/StoreItemRequest.php` **L8–L18** & `UpdateItemRequest.php` **L8–L25** — validasi ketat sisi server
  - `database/seeders/DatabaseSeeder.php` **L28, L49** — `Hash::make(...)`
  - `app/Modules/AdministrationAudit/Services/AdministrationService.php` **L38–L51** — trigger `AdminActionOccurred`
  - `app/Modules/AdministrationAudit/Listeners/RecordAdminAuditLog.php` **L12** — tulis otomatis ke `audit_logs`
- **Validation Evidence:**
  ```powershell
  php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit --filter=SecurityTest --testdox
  ```
  Membuktikan `401` guest, `403` civitas, `429 Too Many Requests` setelah 5 percobaan login, password tersimpan hash `bcrypt` (`$2y$`), pencatatan otomatis ke `audit_logs`, dan validasi `422` `StoreItemRequest`.

---

## 4.2 Bukti Dukungan Reliability *(Ref: R4, R5 — Prioritas 5)*

- **Configuration Evidence (Migrations & Constraints):**
  - `database/migrations/0001_01_01_000000_create_users_table.php` **L16, L18, L21** (`unique()` pada `nim` & `email`)
  - `database/migrations/2026_12_27_000001_create_items_table.php` **L16, L18** (`foreignId()->constrained('users')->cascadeOnDelete()`, `unique()` pada `slug`)
  - `database/migrations/2026_12_27_000002_create_wishlists_table.php` **L16–L17, L21** (`cascadeOnDelete()` & `unique(['user_id', 'item_id'])`)
  - `database/migrations/2026_12_27_000003_create_reviews_table.php` **L16–L18, L24** (`cascadeOnDelete()` & `unique(['reviewer_id', 'reviewed_user_id', 'item_id'])`)
  - `database/migrations/2026_12_27_000004_create_audit_logs_table.php` **L16–L18, L25** (`unique()` pada `event_uuid` & `cascadeOnDelete()`)
- **Implementation Evidence:**
  - `app/Modules/ItemCatalog/Services/ItemCatalogService.php` **L79, L113, L132, L146** — `DB::transaction()` (ACID & auto rollback)
  - `app/Modules/ItemCatalog/Services/ItemCatalogService.php` **L101, L120, L136, L182–L188** — `invalidateCache()` memanggil `Cache::forget(...)` + bump `catalog:version`
- **Validation Evidence:**
  ```powershell
  php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit --filter=ReliabilityTest --testdox
  ```
  Membuktikan rollback utuh saat exception di tengah transaksi, invalidasi cache saat update/delete barang, serta constraint `unique` & `cascadeOnDelete` pada wishlist.

---

## 4.3 Bukti Dukungan Performance & Scalability *(Ref: R5, R6 — Prioritas 4)*

- **Configuration Evidence:**
  - `composer.json` **L13** — `"predis/predis": "^3.8"`
  - `.env.example` **L30, L40, L45** — `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `REDIS_CLIENT=predis`
  - `config/cache.php` **L18, L81–L84, L134** — default store `redis` & `serializable_classes => false`
  - `config/database.php` **L148** — `'client' => env('REDIS_CLIENT', 'predis')`
  - `config/session.php` **L21** — `'driver' => env('SESSION_DRIVER', 'redis')` (stateless session)
  - `database/migrations/2026_12_27_000001_create_items_table.php` **L28–L31** — `$table->index('name')`, `category`, `user_id`, dan komposit `['category', 'status']`
- **Implementation Evidence:**
  - `app/Modules/ItemCatalog/Services/ItemCatalogService.php` **L22, L34–L38** — `CACHE_TTL_SECONDS = 60`, `Cache::remember(...)`, dan `paginate(12)` (disimpan sebagai array aman)
  - `app/Modules/Search/Services/SearchService.php` **L5, L22, L42–L43** — `Cache::remember(...)` melalui `ItemCatalogReadContract`
  - `database/seeders/DatabaseSeeder.php` **L17–L19, L71, L95** — 500 data dummy barang
- **Validation Evidence:**
  ```powershell
  php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit --filter=PerformanceTest --testdox
  ```
  Untuk uji waktu respons (`< 3 detik`) di Postman/JMeter/cURL dengan 500 barang hasil seeder:
  - `GET http://127.0.0.1:8000/api/catalog?page=1` *(cold → cached)*
  - `GET http://127.0.0.1:8000/api/search?q=Laptop`
  ```powershell
  curl.exe -s -o NUL -w "Catalog HTTP %{http_code} | Time: %{time_total}s\n" "http://127.0.0.1:8000/api/catalog?page=1"
  curl.exe -s -o NUL -w "Search HTTP %{http_code} | Time: %{time_total}s\n" "http://127.0.0.1:8000/api/search?q=Laptop"
  ```

> **Catatan Lokal:** `.env` lokal disetel `CACHE_STORE=file` dan `SESSION_DRIVER=file` agar berjalan tanpa server Redis aktif. Untuk demo Redis langsung, cukup ubah ke `redis` sesuai `.env.example`.

---

## 4.4 Bukti Dukungan Interoperability & Availability *(Ref: R7 — Prioritas 4)*

- **Configuration Evidence:**
  - `config/services.php` **L44–L46** — `telu_sso.base_url` dan `telu_sso.timeout` dari `.env` (*defer binding*)
  - `.env.example` **L68–L69** — `TELU_SSO_BASE_URL` dan `TELU_SSO_TIMEOUT=3`
  - `bootstrap/app.php` **L14** — health check endpoint bawaan `/up`
- **Implementation Evidence:**
  - `app/Modules/IdentityAccess/Adapters/TeluSsoAdapter.php` **L19, L23–L24, L27, L31, L49, L72, L80** — `Http::timeout($timeout)`, blok `try-catch` (`ConnectionException`), penanganan `serverError()`, dan `mapToInternalUser()`
  - `app/Modules/IdentityAccess/Http/Controllers/AuthController.php` **L57–L61** — tangkapan `SsoIntegrationException`
  - `app/Providers/AppServiceProvider.php` **L28** — binding `SsoAuthContract::class => TeluSsoAdapter::class`
- **Validation Evidence:**
  ```powershell
  php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit --filter=InteroperabilityTest --testdox
  ```
  Membuktikan: mapping SSO sukses (`200`), simulasi timeout (`504`), server error SSO (`503`), serta sesi aktif tetap terlayani & health check `/up` tetap `200 OK` saat SSO gangguan (*graceful degradation*).

---

## 4.5 Bukti Dukungan Maintainability, Modifiability, & Usability *(Ref: R1, R8, R9 — Prioritas 3 & 4)*

- **Configuration Evidence:**
  - `composer.json` **L10** — `"dedoc/scramble": "^0.13.55"`
  - `package.json` **L10, L13** — `"@tailwindcss/vite": "^4.0.0"`, `"tailwindcss": "^4.0.0"`
- **Implementation Evidence *(termasuk mitigasi trade-off Tabel 2 Laporan)*:**
  - **Struktur 6 Modul MVC:** `app/Modules/` (screenshot Explorer folder) + binding kontrak di `app/Providers/AppServiceProvider.php` **L28–L31**
  - **Mitigasi Trade-off Scramble (`JsonResource` bertipe jelas):**
    - `app/Modules/ItemCatalog/Http/Resources/ItemResource.php` **L24–L29** (dipakai di `ItemCatalogController.php` **L8, L48, L64, L77**)
    - `app/Modules/AdministrationAudit/Http/Resources/AuditLogResource.php` **L20–L25** (dipakai di `AdminController.php` **L6, L54**)
  - **Mitigasi Trade-off Tailwind CSS (Komponen Blade reusable `<x-item-card>`):**
    - `resources/views/catalog/index.blade.php` **L101, L111, L113, L126** (`<x-loading-skeleton>`, `<x-item-card>`, `<x-confirm-delete-modal>`, grid `grid-cols-1 sm:grid-cols-2 lg:grid-cols-4`)
    - `resources/views/components/item-card.blade.php` **L1, L53**
    - `resources/views/components/loading-skeleton.blade.php` **L1, L3–L4**
    - `resources/views/components/confirm-delete-modal.blade.php` **L2, L5, L9, L14, L27**
- **Validation Evidence:**
  Jalankan server lokal:
  ```powershell
  php -d extension=pdo_sqlite -d extension=sqlite3 artisan serve
  ```
  - Buka **`http://127.0.0.1:8000/docs/api`** (OpenAPI 3.1.0 UI) dan **`/docs/api.json`** (`57,889 bytes`, skema `ItemResource` & `AuditLogResource` ter-generate otomatis).
  - Buka **`http://127.0.0.1:8000/catalog`**, gunakan Chrome DevTools (**F12 → Toggle Device Toolbar**) untuk screenshot Mobile (`1` kolom), Tablet (`2` kolom), dan Desktop (`4` kolom), klik **Preview Skeleton** untuk loading skeleton, serta klik **Hapus** untuk modal konfirmasi.

---

## Ringkasan Hasil Pengujian Terbaru

```powershell
# Menjalankan seluruh test suite (SQLite :memory: & cache array)
php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit --testdox
```
- **PHPUnit:** `OK (17 tests, 64 assertions)` — lulus 100%
- **Build Frontend (`npm run build`):** berhasil (`246 ms`)
- **Smoke Test Endpoint (500 data dummy):**
  | Endpoint | HTTP | Waktu | Ukuran |
  | :--- | :---: | :---: | :---: |
  | `GET /up` *(health check)* | `200` | `2,262 ms` *(boot awal)* | `1,757 bytes` |
  | `GET /api/catalog` *(cold)* | `200` | `75.45 ms` | `7,909 bytes` |
  | `GET /api/catalog` *(cached)* | `200` | **`0.84 ms`** | `7,909 bytes` |
  | `GET /api/catalog/1` *(`ItemResource`)* | `200` | `146.13 ms` | `524 bytes` |
  | `GET /api/search?q=Laptop` | `200` | `6.68 ms` | `7,472 bytes` |
  | `GET /docs/api.json` *(OpenAPI 3.1.0)* | `200` | `65.11 ms` | `57,889 bytes` |

> **Agar `php artisan test --filter=...` di laporan berjalan langsung tanpa flag `-d`:**
> Hapus tanda `;` di `C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.ini` baris **938** (`extension=pdo_sqlite`) dan baris **949** (`extension=sqlite3`).

**Akun Uji Lokal:**
- Admin: `admin@telu-marketplace.test` / `AdminTelU123!`
- Civitas: `raihan@student.telkomuniversity.ac.id` / `Civitas123!`
