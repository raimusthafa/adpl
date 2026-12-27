# TelU-Marketplace PoC — Evidence Guide (Tugas Software Framework)

Dokumen ini berisi panduan pengambilan **Configuration Evidence**, **Implementation Evidence**, dan **Validation Evidence** untuk tugas mata kuliah Arsitektur dan Desain Perangkat Lunak (TelU-Marketplace) menggunakan **Laravel 13 (`^13.17`)**, **Predis (`^3.8`)**, **Dedoc Scramble (`^0.13.55`)**, dan **Tailwind CSS (`^4.0.0`)**.

---

## 0. Ringkasan Struktur Modular Monolith

Seluruh kode fitur dipisah menjadi 6 modul sesuai **Tabel 1** pada Proposal Tugas Besar, tanpa *circular dependency*:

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
│   ├── Models/{Item,Wishlist}.php
│   └── Services/ItemCatalogService.php
├── Search/                 # Inti — Read-only via kontrak ItemCatalog & UserProfile
│   ├── Http/Controllers/SearchController.php
│   └── Services/SearchService.php
└── AdministrationAudit/    # Inti — Bergantung ke IdentityAccess & ItemCatalogService
    ├── Events/AdminActionOccurred.php
    ├── Http/Controllers/AdminController.php
    ├── Listeners/RecordAdminAuditLog.php
    ├── Models/AuditLog.php
    └── Services/AdministrationService.php
```

**Arah Dependensi (Acyclic):**
- `IdentityAccess` → *(tidak ada)*
- `UserProfile` → `IdentityAccess`
- `ReviewReputation` → `IdentityAccess`
- `ItemCatalog` → `IdentityAccess`
- `Search` → `ItemCatalogReadContract`, `UserProfileServiceContract`
- `AdministrationAudit` → `IdentityAccess`, `ItemCatalogService` *(via event internal `AdminActionOccurred`)*

---

## 1. Configuration Evidence (Daftar File & Baris untuk Screenshot)

| Quality Attribute | File | Baris | Bukti Konfigurasi |
| :--- | :--- | :--- | :--- |
| **Performance & Scalability** | `composer.json` | L10–L13 | Dependency `predis/predis: ^3.8`, `dedoc/scramble: ^0.13.55`, `laravel/framework: ^13.17` |
| **Performance & Scalability** | `.env.example` | L30, L40, L45 | `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `REDIS_CLIENT=predis` |
| **Performance & Scalability** | `config/cache.php` | L18, L81–L84, L134 | Default store `redis`, koneksi Redis cache, serta `serializable_classes => false` |
| **Performance & Scalability** | `config/database.php` | L148 | `'client' => env('REDIS_CLIENT', 'predis')` |
| **Performance & Scalability** | `config/session.php` | L21 | `'driver' => env('SESSION_DRIVER', 'redis')` (stateless session siap load balancer) |
| **Security** | `config/hashing.php` | L16, L24–L27 | Default hashing driver `bcrypt` dengan `rounds => env('BCRYPT_ROUNDS', 12)` |
| **Security** | `.env.example` | L16 | `BCRYPT_ROUNDS=12` |
| **Security** | `bootstrap/app.php` | L3, L12, L17–L18 | Registrasi route API dan alias middleware `'role' => EnsureUserHasRole::class` |
| **Interoperability** | `config/services.php` | L44–L46 | Defer binding `telu_sso.base_url` dan `telu_sso.timeout` dari `.env` |
| **Interoperability** | `.env.example` | L68–L69 | `TELU_SSO_BASE_URL` dan `TELU_SSO_TIMEOUT=3` |
| **Maintainability** | `composer.json` | L10 | Package `dedoc/scramble` untuk dokumentasi OpenAPI/Swagger otomatis di `/docs/api` |
| **Usability & Compatibility** | `package.json` | L10, L13 | `@tailwindcss/vite: ^4.0.0` dan `tailwindcss: ^4.0.0` |

> **Catatan Lokal:** File `.env` lokal saat ini disetel `CACHE_STORE=file` dan `SESSION_DRIVER=file` agar aplikasi dapat langsung dijalankan tanpa menyalakan server Redis terlebih dahulu. Untuk demo dengan Redis aktif, cukup ubah kembali menjadi `redis` sesuai `.env.example`.

---

## 2. Implementation Evidence (Daftar File & Baris untuk Screenshot)

### A. Security (Prioritas 5)
- **Hashing `bcrypt` akun admin & civitas:** `database/seeders/DatabaseSeeder.php` (L28, L49) — penggunaan `Hash::make(...)`.
- **RBAC Middleware di sisi server:** `app/Modules/IdentityAccess/Middleware/EnsureUserHasRole.php` (L12–L27) — mengembalikan `401` (`HTTP_UNAUTHORIZED`) jika belum login dan `403` (`HTTP_FORBIDDEN`) jika peran tidak sesuai.
- **Proteksi endpoint `/api/admin/*`:** `routes/api.php` (L36) — `Route::prefix('admin')->middleware('role:admin')`.
- **Validasi input ketat (`FormRequest`):**
  - `app/Modules/ItemCatalog/Http/Requests/StoreItemRequest.php` (L8–L18)
  - `app/Modules/ItemCatalog/Http/Requests/UpdateItemRequest.php` (L8–L25)
- **Rate Limiting login (maks. 5 percobaan/menit):**
  - `app/Providers/AppServiceProvider.php` (L40–L43) — `RateLimiter::for('login', ...)` dengan `Limit::perMinute(5)`.
  - `routes/api.php` (L17–L18) — `->middleware('throttle:login')`.
- **Audit Trail via Event & Listener internal:**
  - Registrasi listener: `app/Providers/AppServiceProvider.php` (L53) — `Event::listen(AdminActionOccurred::class, RecordAdminAuditLog::class)`.
  - Pemicu event saat hapus barang admin: `app/Modules/AdministrationAudit/Services/AdministrationService.php` (L38–L51).
  - Penyimpanan ke `audit_logs`: `app/Modules/AdministrationAudit/Listeners/RecordAdminAuditLog.php` (L12).

### B. Reliability (Prioritas 5)
- **Constraint relasional (`foreignId()->constrained()->cascadeOnDelete()` & `unique()`):**
  - `database/migrations/0001_01_01_000000_create_users_table.php` (L16, L18, L21)
  - `database/migrations/2026_12_27_000001_create_items_table.php` (L16, L18)
  - `database/migrations/2026_12_27_000002_create_wishlists_table.php` (L16–L17, L21)
  - `database/migrations/2026_12_27_000003_create_reviews_table.php` (L16–L18, L24)
  - `database/migrations/2026_12_27_000004_create_audit_logs_table.php` (L16–L18, L25)
- **Transaksi ACID & Rollback otomatis (`DB::transaction()`):**
  - `app/Modules/ItemCatalog/Services/ItemCatalogService.php` — L79 (create), L113 (update), L132 (delete), L146 (wishlist).
- **Cache Invalidation otomatis setelah tulis/ubah/hapus:**
  - `app/Modules/ItemCatalog/Services/ItemCatalogService.php` — L101, L120, L136, L182–L188 (`Cache::forget(...)` + increment `catalog:version`).

### C. Performance & Scalability (Prioritas 4)
- **Database Indexing kolom pencarian utama (`name`, `category`, `user_id`):**
  - `database/migrations/2026_12_27_000001_create_items_table.php` (L28–L31).
- **Caching short-lived TTL (60 detik) + `paginate(12)`:**
  - `app/Modules/ItemCatalog/Services/ItemCatalogService.php` (L22, L34–L38) — `CACHE_TTL_SECONDS = 60`, `Cache::remember(...)`, dan penyimpanan array aman (kompatibel dengan `serializable_classes => false`).
  - `app/Modules/Search/Services/SearchService.php` (L5, L22, L42–L43) — membaca data via `ItemCatalogReadContract` dengan `Cache::remember(...)`.
- **Seeder data uji (1 admin, 5 civitas, 500 barang):**
  - `database/seeders/DatabaseSeeder.php` (L17–L19, L28, L49, L71, L95).

### D. Interoperability (Prioritas 4)
- **Adapter SSO terisolasi (`TeluSsoAdapter`):**
  - `app/Modules/IdentityAccess/Adapters/TeluSsoAdapter.php` — L19 (class), L23–L24 (`config()`), L27 (`Http::timeout($timeout)`), L31 (`ConnectionException`), L49 (`serverError()`), L72 & L80 (`mapToInternalUser`).
- **Binding kontrak di IoC container:**
  - `app/Providers/AppServiceProvider.php` (L28) — `SsoAuthContract::class => TeluSsoAdapter::class`.
- **Penanganan galat elegan (graceful degradation):**
  - `app/Modules/IdentityAccess/Http/Controllers/AuthController.php` (L57–L61).

### E. Maintainability (Prioritas 3)
- **Binding kontrak lintas modul & tanpa circular dependency:** `app/Providers/AppServiceProvider.php` (L28–L31).
- **Routing API yang dibaca otomatis Scramble:** `routes/api.php` (L17–L36).

### F. Usability & Compatibility (Prioritas 4 & 3)
- **Grid responsif (`grid-cols-1 sm:grid-cols-2 lg:grid-cols-4`):** `resources/views/catalog/index.blade.php` (L102, L126).
- **Komponen loading skeleton:** `resources/views/catalog/index.blade.php` (L101, L225). *(Tersedia tombol **Preview Skeleton** di header untuk memudahkan screenshot!)*
- **Modal dialog konfirmasi sebelum hapus barang:** `resources/views/catalog/index.blade.php` (L168, L188–L200, L229–L230, L271).

---

## 3. Validation Evidence (Perintah Terminal & Cara Pengujian)

### 3.1 Catatan Penting Ekstensi SQLite di Laragon PHP 8.4
Saat pengujian awal, ekstensi `pdo_sqlite` dan `sqlite3` di `C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.ini` masih diberi komentar (`;`).

- **Opsi A (Langsung tanpa ubah `php.ini`):**
  ```powershell
  php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit --testdox
  ```
- **Opsi B (Agar `php artisan test` & `php artisan serve` jalan normal tanpa flag `-d`):**
  Hapus tanda `;` di awal dua baris berikut pada `C:\laragon\bin\php\php-8.4.24-Win32-vs17-x64\php.ini`:
  - Baris 938: `extension=pdo_sqlite`
  - Baris 949: `extension=sqlite3`
  Setelah itu jalankan:
  ```powershell
  php artisan test
  ```

### 3.2 Hasil Automated Testing (PHPUnit — SQLite `:memory:` & Cache `array`)
Keempat test suite yang telah lulus 100% (**16 tests, 62 assertions**):
- `tests/Feature/SecurityTest.php` — `401` guest, `403` civitas, `429` rate limit login, hash `bcrypt`, auto `audit_logs`, validasi `FormRequest`
- `tests/Feature/ReliabilityTest.php` — rollback utuh `DB::transaction()`, invalidasi cache setelah update/delete, constraint `unique` & `cascadeOnDelete` wishlist
- `tests/Feature/PerformanceTest.php` — pagination 12 item, caching catalog (0 query ulang ke `items`), filter pencarian
- `tests/Feature/InteroperabilityTest.php` — `Http::fake()` sukses mapping NIM/nama, timeout (`504`), server error (`503`)
- `tests/Feature/ExampleTest.php` — halaman `/catalog` mengembalikan `200 OK`

Perintah untuk screenshot Validation Evidence:
```powershell
php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit --testdox
```

### 3.3 Daftar Route & Cek Jumlah Data Seeder
```powershell
php -d extension=pdo_sqlite -d extension=sqlite3 artisan route:list
php -d extension=pdo_sqlite -d extension=sqlite3 artisan migrate:fresh --seed
```
Hasil seed yang sudah diverifikasi: `users=6` (`admin=1`, `civitas=5`), `items=500`.

### 3.4 Menjalankan Server Lokal & Akses Halaman Web
```powershell
php -d extension=pdo_sqlite -d extension=sqlite3 artisan serve
```
Buka di browser:
1. **Halaman Katalog Responsif (`/catalog`):** `http://127.0.0.1:8000/catalog`
   - Tekan **F12** → aktifkan **Toggle Device Toolbar** untuk screenshot tampilan Mobile (`1` kolom), Tablet (`2` kolom), dan Desktop (`4` kolom).
   - Klik tombol **Preview Skeleton** untuk mengambil screenshot loading skeleton.
   - Klik tombol **Hapus** pada salah satu kartu barang untuk mengambil screenshot modal dialog konfirmasi.
2. **Dokumentasi API OpenAPI/Swagger (`/docs/api`):** `http://127.0.0.1:8000/docs/api`
   - Spesifikasi JSON mentah: `http://127.0.0.1:8000/docs/api.json`

### 3.5 Pengujian Waktu Respons (Postman / JMeter / cURL — Target `< 3 detik`)
Gunakan endpoint berikut dengan 500 data barang hasil seeder:
- `GET http://127.0.0.1:8000/api/catalog?page=1` *(cached, TTL 60 detik)*
- `GET http://127.0.0.1:8000/api/catalog?page=2` *(uji pagination halaman berikutnya)*
- `GET http://127.0.0.1:8000/api/search?q=Laptop` *(uji query terindeks + caching)*
- `GET http://127.0.0.1:8000/api/admin/dashboard` *(harus `401` tanpa login)*

Contoh uji cepat menggunakan `curl` di PowerShell:
```powershell
curl.exe -s -o NUL -w "Catalog HTTP %{http_code} | Time: %{time_total}s\n" "http://127.0.0.1:8000/api/catalog?page=1"
curl.exe -s -o NUL -w "Search HTTP %{http_code} | Time: %{time_total}s\n" "http://127.0.0.1:8000/api/search?q=Laptop"
```

**Akun Uji Lokal (hasil `DatabaseSeeder`):**
- **Admin:** `admin@telu-marketplace.test` / `AdminTelU123!`
- **Civitas:** `raihan@student.telkomuniversity.ac.id` / `Civitas123!`

### 3.6 Hasil Pengukuran Smoke Test Lokal (500 Data Barang)
| Endpoint | HTTP Status | Waktu Respons | Ukuran Respons |
| :--- | :---: | :---: | :---: |
| `GET /catalog` | `200` | `372.24 ms` | `64,560 bytes` |
| `GET /api/catalog` *(cold)* | `200` | `5.27 ms` | `7,909 bytes` |
| `GET /api/catalog` *(cached)* | `200` | `1.10 ms` | `7,909 bytes` |
| `GET /api/search?q=Laptop` | `200` | `6.36 ms` | `7,472 bytes` |
| `GET /docs/api` | `200` | `397.44 ms` | `17,610 bytes` |
| `GET /docs/api.json` | `200` | `45.23 ms` | `52,687 bytes` |

Seluruh endpoint katalog dan pencarian merespons jauh di bawah target NFR-002 (`< 3.000 ms`).

---

## 4. Build Aset Frontend (Tailwind CSS v4 + Vite)
Perintah build yang sudah dijalankan dan berhasil (`public/build/manifest.json` + CSS/font ter-compile dalam `572 ms`):
```powershell
npm run build
```
