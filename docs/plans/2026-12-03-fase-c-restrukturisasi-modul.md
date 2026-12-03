# Fase C — Restrukturisasi ke `app/Modules` Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Memindahkan seluruh kode Laravel yang ada ke struktur modular `app/Modules/<Modul>` (CLAUDE.md §2) **tanpa mengubah perilaku aplikasi**, ditambah tiga perubahan yang sudah diputuskan: akun demo standar (K-06), penghapusan view lama (K-08), dan `.env.testing`.

**Architecture:** Setiap modul punya `<Modul>ServiceProvider` turunan `App\Modules\Shared\Providers\ModuleServiceProvider`, yang memuat `routes/web.php`, `routes/api.php` (prefix `api`), view ber-namespace, dan migrasi modul tersebut. File dipindah dengan `git mv` agar riwayat git tetap ada. Nama rute, URL, nama tabel, dan nama file migrasi **tidak berubah** (K-07).

**Tech Stack:** Laravel 12.41, PHP 8.2, PHPUnit 11, Pint, MySQL lokal (`teman_arsitek_samuel`), SQLite `:memory:` untuk test.

**Spec:** `CLAUDE.md` §2, §3, §3a · `docs/audit.md` §B (peta file → modul), §E · `docs/decisions.md` K-06, K-07, K-08.

## Global Constraints

- Kerjakan di branch `samuel`. Jangan membuat branch atau worktree lain (CLAUDE.md §6).
- Pindahkan file dengan `git mv`, jangan hapus lalu buat ulang.
- Nama rute, URI, method HTTP, dan middleware setiap rute **identik** sebelum dan sesudah (K-07).
- Nama file dan timestamp migrasi **tidak berubah**. Isi migrasi **tidak diedit**, termasuk untuk perbaikan format.
- Namespace: `App\Modules\<Modul>\...`. Folder di dalam modul mengikuti CLAUDE.md §2 (huruf kecil untuk `routes/`, `resources/views/`, `database/...`; StudlyCase untuk folder kelas seperti `Http/`, `Models/`).
- Namespace kelas di `database/factories` dan `database/seeders` milik modul adalah `App\Modules\<Modul>\Database\Factories` dan `...\Database\Seeders`, dipetakan eksplisit di `composer.json` (psr-4) agar aman di filesystem Linux yang case-sensitive.
- Namespace view adalah nama modul dalam kebab-case: `shared`, `auth`, `architect`, `portfolio`, `admin-dashboard`, `catalog`, `search`, `consultation`, `engagement`, `booking`, `payment`, `project-progress`.
- Komponen Blade anonim tetap dipanggil tanpa prefiks (`<x-alert>`, `<x-form.input>`), tetapi berkasnya pindah ke `app/Modules/Shared/resources/views/components`.
- `resources/views/errors/*` **tetap** di `resources/views/errors` (lokasi yang dicari Laravel), dimiliki `Shared`.
- Jangan menjalankan artisan yang menyentuh database kecuali setelah memeriksa `.env` berisi `DB_HOST=127.0.0.1` dan `DB_DATABASE=teman_arsitek_samuel` (CLAUDE.md §3a.4). `migrate:fresh --seed` hanya boleh di database itu.
- Jangan mengedit `.env`. Jangan menambah dependensi composer.
- Pesan commit diawali tag modul, mis. `[Auth] pindahkan modul autentikasi ke app/Modules/Auth`, diakhiri `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Setelah setiap task: `php artisan test` hijau dengan jumlah test ≥ 179 (baseline), dan `composer dump-autoload` tanpa peringatan "does not comply with psr-4".

## Review Focus

- **Linux case-sensitivity:** kelas factory/seeder di folder `database/` huruf kecil harus tetap ter-autoload. Bukti: `composer dump-autoload -o` tanpa peringatan psr-4 (Task 1, Task 3, Task 4).
- **Rute ter-cache:** `php artisan route:cache` lalu `route:list` harus menampilkan 37 rute yang sama. Provider modul wajib melewati pemuatan rute saat rute sudah di-cache (Task 1, langkah verifikasi Task 7).
- **View yang tidak tercakup test** (halaman publik `user/*`, `errors/*`, slot sidebar): referensi `@extends`/`@include` lama yang tertinggal hanya ketahuan saat dirender. Bukti: `php artisan view:cache` sukses dan grep referensi lama kosong (Task 6, Task 9).
- **Migrasi di MySQL:** migrasi enum `->change()` dan FK harus tetap berurutan setelah dipindah ke beberapa folder. Bukti: `migrate:fresh --seed` di DB lokal (Task 9).
- **Seeder dijalankan ulang:** `db:seed` dua kali tidak menggandakan akun atau menimpa profil (Task 8, test idempotensi).

---

### Task 1: Infrastruktur modul dan kerangka 11 modul

**Files:**
- Create: `app/Modules/Shared/Providers/ModuleServiceProvider.php`
- Create: `app/Modules/<Modul>/<Modul>ServiceProvider.php` untuk 12 folder: `Shared`, `Auth`, `Architect`, `Portfolio`, `AdminDashboard`, `Catalog`, `Search`, `Consultation`, `Engagement`, `Booking`, `Payment`, `ProjectProgress`
- Modify: `bootstrap/providers.php`, `composer.json`
- Test: `tests/Feature/Shared/ModuleRegistrationTest.php`

**Interfaces:**
- Produces: `abstract class ModuleServiceProvider extends ServiceProvider` dengan `abstract protected function modulePath(): string` (path absolut folder modul) dan `abstract protected function viewNamespace(): string`. Method `boot()` memanggil method protected `loadModuleRoutes()`, `loadModuleViews()`, `loadModuleMigrations()`, masing-masing hanya jika folder/berkasnya ada:
  - `routes/web.php` → `Route::middleware('web')->group(...)`
  - `routes/api.php` → `Route::prefix('api')->middleware('api')->group(...)`
  - Kedua pemuatan rute dilewati jika `$this->app->routesAreCached()`.
  - `resources/views` → `loadViewsFrom(..., viewNamespace())`
  - `database/migrations` → `loadMigrationsFrom(...)`
- Produces: setiap `<Modul>ServiceProvider` (namespace `App\Modules\<Modul>`) mengisi kedua method abstrak; terdaftar di `bootstrap/providers.php` setelah `AppServiceProvider`, urutan: Shared, Auth, Architect, Portfolio, AdminDashboard, Catalog, Search, Consultation, Engagement, Booking, Payment, ProjectProgress.
- Produces: entri psr-4 di `composer.json` untuk `Auth` dan `Architect` (yang punya factory/seeder):
  `"App\\Modules\\Auth\\Database\\Factories\\": "app/Modules/Auth/database/factories/"`, `"App\\Modules\\Auth\\Database\\Seeders\\": "app/Modules/Auth/database/seeders/"`, dan pasangan yang sama untuk `Architect`. Modul lain menambahkan entrinya sendiri saat membuat factory/seeder pertama (dicatat di `docs/MODULES.md` pada Task 9).

- [ ] **Step 1: Ambil baseline perilaku**

Run (simpan di scratchpad, bukan di repo):
`php artisan test 2>&1 | tail -3` → catat `Tests: 179 passed (739 assertions)`
`php artisan route:list --json > <scratchpad>/routes-before.json`
Expected: 37 entri.

- [ ] **Step 2: Tulis test yang gagal**

`tests/Feature/Shared/ModuleRegistrationTest.php`, namespace `Tests\Feature\Shared`:
- `test_every_module_provider_is_registered()`: untuk tiap kelas dari 12 provider di atas, `assertNotNull($this->app->getProvider($class), $class)`.
- `test_every_provider_extends_module_service_provider()`: `assertTrue(is_subclass_of($class, ModuleServiceProvider::class))`.

- [ ] **Step 3: Jalankan, pastikan gagal**

Run: `php artisan test --filter=ModuleRegistrationTest`
Expected: FAIL (kelas tidak ditemukan).

- [ ] **Step 4: Implementasikan base provider, 12 provider, pendaftaran, entri composer**

Folder modul yang belum punya isi hanya berisi provider-nya (README ditulis di Task 9).

- [ ] **Step 5: Verifikasi**

Run: `composer dump-autoload -o` → tanpa peringatan psr-4.
Run: `php artisan test` → semua lulus, jumlah = 181.

- [ ] **Step 6: Commit**

```bash
git add app/Modules bootstrap/providers.php composer.json tests/Feature/Shared
git commit -m "[Shared] kerangka modul dan ModuleServiceProvider"
```

---

### Task 2: Modul Shared

**Files (git mv):**
- `app/Enums/UserRole.php` → `app/Modules/Shared/Enums/UserRole.php`
- `app/Http/Middleware/EnsureUserHasRole.php` → `app/Modules/Shared/Http/Middleware/EnsureUserHasRole.php`
- `app/Http/Controllers/Controller.php` → `app/Modules/Shared/Http/Controllers/Controller.php`
- `app/Support/LikePattern.php` → `app/Modules/Shared/Support/LikePattern.php`
- `resources/views/layouts/*`, `resources/views/partials/{admin-sidebar,panel-head,auth-nav}.blade.php`, `resources/views/components/**` → `app/Modules/Shared/resources/views/{layouts,partials,components}/...`
- Tests: `tests/Feature/Ui/PanelLayoutTest.php`, `tests/Feature/FinalReviewFixesTest.php`, `tests/Feature/ExampleTest.php` → `tests/Feature/Shared/`; `tests/Unit/Enums/UserRoleTest.php`, `tests/Unit/ExampleTest.php` → `tests/Unit/Shared/`
- Modify: semua `use App\Enums\UserRole`, `use App\Http\Controllers\Controller`, `use App\Support\LikePattern`, `use App\Http\Middleware\EnsureUserHasRole` di seluruh repo (`app/`, `routes/`, `bootstrap/app.php`, `database/`, `tests/`), serta semua string view `layouts.*`, `partials.*`, `components.*`.
- Modify: `app/Modules/Shared/SharedServiceProvider.php`

**Interfaces:**
- Produces: `App\Modules\Shared\Enums\UserRole`, `App\Modules\Shared\Http\Middleware\EnsureUserHasRole`, `App\Modules\Shared\Http\Controllers\Controller`, `App\Modules\Shared\Support\LikePattern`.
- Produces: view `shared::layouts.{app,admin,architect,auth}`, `shared::partials.{admin-sidebar,panel-head,auth-nav}`, `shared::components.{header,footer}` (untuk `@include`), serta komponen anonim `<x-*>` yang tetap tanpa prefiks.
- `SharedServiceProvider::boot()` tambahan: `Blade::anonymousComponentPath(<modulePath>/resources/views/components)`.

- [ ] **Step 1:** Pindahkan berkas dan test dengan `git mv`, lalu perbarui namespace di setiap berkas yang dipindah. Namespace test mengikuti foldernya (`Tests\Feature\Shared`, `Tests\Unit\Shared`).
- [ ] **Step 2:** Perbarui semua referensi:
  - `@extends('layouts.X')` → `@extends('shared::layouts.X')`
  - `@include('partials.X')` → `@include('shared::partials.X')`
  - `@include('components.header'|'components.footer')` → `@include('shared::components.header'|'shared::components.footer')`
  - `resources/views/errors/*.blade.php` ikut diperbarui.
- [ ] **Step 3: Verifikasi**
  - `grep -rnE "App\\\\(Enums\\\\UserRole|Support\\\\LikePattern|Http\\\\Controllers\\\\Controller|Http\\\\Middleware\\\\EnsureUserHasRole)" app routes bootstrap database tests` → kosong.
  - `grep -rnE "'(layouts|partials|components)\." app resources routes` → kosong.
  - `php artisan test` → jumlah lulus = 181.
- [ ] **Step 4: Commit:** `[Shared] pindahkan enum peran, middleware peran, layout, dan komponen ke modul Shared`

---

### Task 3: Modul Auth

**Files (git mv), tujuan di `app/Modules/Auth/`:**
- `app/Models/User.php` → `Models/User.php`
- `app/Enums/UserStatus.php` → `Enums/UserStatus.php`
- `app/Exceptions/Auth/*` → `Exceptions/*`
- `app/Http/Middleware/{AuthenticateWithApiToken,EnsureAccountIsActive}.php` → `Http/Middleware/`
- `app/Http/Requests/Auth/*` → `Http/Requests/`
- `app/Http/Resources/UserResource.php` → `Http/Resources/`
- `app/Http/Controllers/Web/AuthController.php` → `Http/Controllers/Web/`; `app/Http/Controllers/Api/AuthController.php` → `Http/Controllers/Api/`
- `app/Services/{AuthService,UserAccountService}.php` → `Services/`
- `app/Policies/UserPolicy.php` → `Policies/`
- `resources/views/auth/{login,register}.blade.php` → `resources/views/`
- Migrasi: `0001_01_01_000000_create_users_table.php`, `0001_01_02_add_profile_fields_to_users.php`, `2025_12_16_065209_create_personal_access_tokens_table.php`, `2026_11_24_000001_normalize_user_roles_and_add_status.php` → `database/migrations/` (nama file sama persis)
- `database/factories/UserFactory.php` → `database/factories/UserFactory.php`
- `database/seeders/AdminUserSeeder.php` → `database/seeders/AdminUserSeeder.php`
- Tests: `tests/Feature/Api/AuthApiTest.php`, `tests/Feature/Web/{WebAuthTest,AuthPagesTest}.php` → `tests/Feature/Auth/` (`tests/Feature/Auth/*` yang sudah ada tetap di sana)
- Modify: `config/auth.php` (`App\Models\User` → `App\Modules\Auth\Models\User`), `bootstrap/app.php` (import middleware), `app/Providers/AppServiceProvider.php`, `AuthServiceProvider`, `routes/web.php`, `routes/api.php`, `database/seeders/DatabaseSeeder.php`, semua pemakai kelas-kelas di atas.
- Create: `app/Modules/Auth/routes/web.php`, `app/Modules/Auth/routes/api.php`

**Interfaces:**
- Produces: `App\Modules\Auth\Models\User` (dengan `#[UseFactory(UserFactory::class)]`, `#[UsePolicy(UserPolicy::class)]`), `App\Modules\Auth\Enums\UserStatus`, `App\Modules\Auth\Services\{AuthService,UserAccountService}`, `App\Modules\Auth\Http\Resources\UserResource`, `App\Modules\Auth\Http\Middleware\{AuthenticateWithApiToken,EnsureAccountIsActive}`, `App\Modules\Auth\Database\Factories\UserFactory`, `App\Modules\Auth\Database\Seeders\AdminUserSeeder`.
- Produces: view `auth::login`, `auth::register`.
- Rute yang dipindah ke `Auth/routes/web.php` (persis seperti sekarang): grup `guest` (`login`, `login.store`, `register`, `register.store` dengan throttle) dan `logout`. Ke `Auth/routes/api.php`: `register`, `login`, grup `auth.token` (`logout`, `me`). Prefiks `api` ditambahkan oleh provider, bukan di berkas rute.
- Rate limiter `login` dan `register` pindah dari `AppServiceProvider` ke `AuthServiceProvider::boot()`. `AppServiceProvider` hanya menyisakan `Carbon::setLocale`.

- [ ] **Step 1:** Pindahkan semua berkas dengan `git mv` dan perbarui namespace. `UserFactory` mendapat `protected $model = User::class;`.
- [ ] **Step 2:** Potong rute Auth dari `routes/web.php`/`routes/api.php` ke berkas rute modul. Perbarui `view('auth.login')` → `view('auth::login')`, begitu juga `register`.
- [ ] **Step 3:** Perbarui semua `use` lama di repo:
  - `grep -rnE "App\\\\(Models\\\\User|Enums\\\\UserStatus|Services\\\\(AuthService|UserAccountService)|Http\\\\Resources\\\\UserResource|Exceptions\\\\Auth|Policies\\\\UserPolicy)|Database\\\\Factories\\\\UserFactory|Database\\\\Seeders\\\\AdminUserSeeder" app bootstrap config database routes tests` → kosong.
- [ ] **Step 4: Verifikasi**
  - `composer dump-autoload -o` → tanpa peringatan psr-4.
  - `php artisan route:list --except-vendor` → tetap 37 rute.
  - `php artisan test` → 181 lulus.
- [ ] **Step 5: Commit:** `[Auth] pindahkan autentikasi, akun, dan migrasi users ke modul Auth`

---

### Task 4: Modul Architect

**Files (git mv), tujuan di `app/Modules/Architect/`:**
- `app/Models/{ArchitectProfile,VerificationLog}.php` → `Models/`
- `app/Enums/{VerificationStatus,VerificationDecision}.php` → `Enums/`
- `app/Services/{ArchitectProfileService,VerificationService}.php` → `Services/`
- `app/Policies/ArchitectProfilePolicy.php` → `Policies/`
- `app/Http/Requests/Architect/UpdateArchitectProfileRequest.php` → `Http/Requests/`
- `app/Http/Resources/{ArchitectProfileResource,VerificationLogResource}.php` → `Http/Resources/`
- `app/Http/Controllers/Web/Architect/ProfileController.php` → `Http/Controllers/Web/`; `app/Http/Controllers/Api/Architect/ProfileController.php` → `Http/Controllers/Api/`
- `resources/views/architect/{profile.blade.php,partials/verification-steps.blade.php}` → `resources/views/`
- Migrasi `2026_12_03_00000{1,2,3}_*.php` → `database/migrations/`
- `database/factories/{ArchitectProfileFactory,VerificationLogFactory}.php` → `database/factories/`
- `database/seeders/ArchitectProfileSeeder.php` → `database/seeders/`
- Tests: `tests/Feature/Architect/*` tetap; `tests/Unit/Enums/VerificationStatusTest.php` → `tests/Unit/Architect/`
- Create: `app/Modules/Architect/routes/web.php`, `app/Modules/Architect/routes/api.php`

**Interfaces:**
- Consumes: `App\Modules\Auth\Models\User` (Task 3), `App\Modules\Shared\Support\LikePattern` (Task 2).
- Produces: `App\Modules\Architect\Models\{ArchitectProfile,VerificationLog}` (dengan `#[UseFactory]`; `ArchitectProfile` juga `#[UsePolicy(ArchitectProfilePolicy::class)]`), `App\Modules\Architect\Enums\{VerificationStatus,VerificationDecision}`, `App\Modules\Architect\Services\{ArchitectProfileService,VerificationService}`, `App\Modules\Architect\Http\Requests\UpdateArchitectProfileRequest`, `App\Modules\Architect\Http\Resources\{ArchitectProfileResource,VerificationLogResource}`, `App\Modules\Architect\Database\Seeders\ArchitectProfileSeeder`.
- `VerificationService` berada di Architect (menulis `architect_profiles` + `verification_logs`, audit §B); controller admin yang memanggilnya ada di AdminDashboard (Task 5).
- Produces: view `architect::profile`, `architect::partials.verification-steps`.
- Rute yang dipindah: grup `auth`+`active`+`role:architect` prefix `arsitek` name `architect.` (4 rute web), dan grup API `auth.token`+`role:architect` prefix `architect` (3 rute).

- [ ] **Step 1:** Pindahkan semua berkas dengan `git mv` dan perbarui namespace. Factory mendapat `protected $model`.
- [ ] **Step 2:** Potong rute Architect ke berkas rute modul. Ganti string view menjadi `architect::...`.
- [ ] **Step 3:** Perbarui semua `use` lama. Grep untuk `App\\Models\\(ArchitectProfile|VerificationLog)`, `App\\Enums\\Verification`, `App\\Services\\(ArchitectProfileService|VerificationService)`, `App\\Http\\Resources\\(ArchitectProfile|VerificationLog)Resource`, `App\\Policies\\ArchitectProfilePolicy`, `Database\\(Factories|Seeders)\\(ArchitectProfile|VerificationLog)` → kosong.
- [ ] **Step 4: Verifikasi:** `composer dump-autoload -o` bersih, 37 rute, `php artisan test` 181 lulus.
- [ ] **Step 5: Commit:** `[Architect] pindahkan profil dan verifikasi arsitek ke modul Architect`

---

### Task 5: Modul AdminDashboard

**Files (git mv), tujuan di `app/Modules/AdminDashboard/`:**
- `app/Http/Controllers/Web/Admin/{ArchitectController,UserController}.php` → `Http/Controllers/Web/`
- `app/Http/Controllers/Api/Admin/{ArchitectController,UserController}.php` → `Http/Controllers/Api/`
- `app/Http/Requests/Admin/*` → `Http/Requests/`
- `resources/views/admin/{dashboard,portofolio}.blade.php`, `resources/views/admin/architects/*`, `resources/views/admin/users/index.blade.php`, `resources/views/admin/partials/reject-form.blade.php` → `resources/views/` (struktur subfolder sama)
- Tests: `tests/Feature/Admin/*` → `tests/Feature/AdminDashboard/`
- Create: `app/Modules/AdminDashboard/routes/web.php`, `app/Modules/AdminDashboard/routes/api.php`

**Interfaces:**
- Consumes: `VerificationService` (Task 4), `UserAccountService`, `UserPolicy` (Task 3).
- Produces: view `admin-dashboard::dashboard`, `admin-dashboard::portofolio`, `admin-dashboard::architects.{index,show}`, `admin-dashboard::users.index`, `admin-dashboard::partials.reject-form`.
- Rute yang dipindah: grup web `auth`+`active`+`role:admin` prefix `admin` name `admin.` (8 rute, termasuk `Route::view` dashboard dan portofolio dengan view baru), dan grup API `auth.token`+`role:admin` prefix `admin` (7 rute, termasuk `ping`).

- [ ] **Step 1:** Pindahkan berkas dan test, perbarui namespace (test: `Tests\Feature\AdminDashboard`).
- [ ] **Step 2:** Potong rute admin ke berkas rute modul. Perbarui string view (`admin.architects.index` → `admin-dashboard::architects.index`, `@include('admin.partials.reject-form')` → `@include('admin-dashboard::partials.reject-form')`, dst.).
- [ ] **Step 3: Verifikasi:** grep `App\\Http\\(Controllers|Requests)\\.*Admin` → kosong; 37 rute; `php artisan test` 181 lulus.
- [ ] **Step 4: Commit:** `[AdminDashboard] pindahkan kelola arsitek dan pengguna ke modul AdminDashboard`

---

### Task 6: Halaman publik ke Catalog dan pembersihan struktur lama

**Files:**
- git mv: `resources/views/user/{home,gallery,rumah,denah,desaininterior,tentangkami}.blade.php` → `app/Modules/Catalog/resources/views/`
- Create: `app/Modules/Catalog/routes/web.php` (6 rute closure: `home`, `gallery`, `rumah`, `desaininterior`, `denah`, `tentangkami`, dengan URI dan nama yang sama; view `catalog::home`, dst.)
- Delete: `routes/web.php`, `routes/api.php` (setelah kosong)
- Modify: `bootstrap/app.php` → `withRouting(commands: ..., health: '/up')` tanpa `web:`/`api:`
- Delete: folder kosong `app/Http`, `app/Models`, `app/Enums`, `app/Services`, `app/Policies`, `app/Support`, `app/Exceptions`, `resources/views/{auth,architect,admin/architects,admin/users,admin/partials,user,layouts,partials,components}` (yang sudah kosong saja; view lama K-08 masih ada sampai Task 7)

- [ ] **Step 1:** Pindahkan view dan rute publik.
- [ ] **Step 2:** Hapus `routes/web.php` dan `routes/api.php`, perbarui `bootstrap/app.php`.
- [ ] **Step 3: Verifikasi perilaku rute**
  - `php artisan route:list --json > <scratchpad>/routes-after.json`, lalu bandingkan dengan `routes-before.json` pada kunci `method`, `uri`, `name`, `middleware` (abaikan urutan dan `action`) → identik.
  - `php artisan route:cache && php artisan route:list --except-vendor | tail -1 && php artisan route:clear` → "Showing [37] routes".
  - `php artisan view:cache && php artisan view:clear` → sukses.
- [ ] **Step 4:** `php artisan test` → 181 lulus.
- [ ] **Step 5: Commit:** `[Catalog] pindahkan halaman publik ke modul Catalog; rute dimuat dari modul`

---

### Task 7: Hapus view lama (K-08) dan Pint bersih

**Files:**
- Delete (`git rm`): `resources/views/layout/` (seluruh isi), `resources/views/admin/{manajemenuser,manajemenArsitek,manajemenpemesanan,manajemenpembayaran,paketjasa,laporan}.blade.php`, `resources/views/arsitek/{dashboard,arsitek}.blade.php`, `resources/views/welcome.blade.php`
- Create: `pint.json` → `{"preset": "laravel", "notPath": ["app/Modules/Auth/database/migrations/0001_01_02_add_profile_fields_to_users.php"]}` (migrasi lama tidak boleh diedit)
- Modify: `docs/decisions.md` K-08, baris "Commit penghapusan" diisi hash commit ini (dilakukan di commit berikutnya atau di Task 9)

- [ ] **Step 1:** Sebelum menghapus, pastikan tidak ada yang merujuk view lama: `grep -rnE "manajemen|paketjasa|laporan|'welcome'|arsitek\.(dashboard|arsitek)|layout\." app resources/views tests` → kosong (kecuali teks UI biasa).
- [ ] **Step 2:** `git rm` berkas di atas, buat `pint.json`.
- [ ] **Step 3: Verifikasi:** `./vendor/bin/pint --test` → PASS. `php artisan test` → 181 lulus. `ls resources/views` → hanya `errors`.
- [ ] **Step 4: Commit:** `[Shared] hapus view lama yang tidak dipakai (K-08)`

---

### Task 8: Seeder per modul dan akun demo standar (K-06)

**Files:**
- Create: `app/Modules/Auth/database/seeders/AuthSeeder.php` (memanggil `AdminUserSeeder`, lalu membuat akun demo yang sebelumnya dibuat `DatabaseSeeder::seedUser`)
- Modify: `app/Modules/Auth/database/seeders/AdminUserSeeder.php`, `app/Modules/Architect/database/seeders/ArchitectProfileSeeder.php`, `database/seeders/DatabaseSeeder.php`, `config/teman_arsitek.php`, `.env.example`
- Test: `tests/Feature/Auth/SeederTest.php`

**Interfaces:**
- Produces: `App\Modules\Auth\Database\Seeders\AuthSeeder`. `DatabaseSeeder::run()` hanya memanggil, berurutan: `AuthSeeder`, `ArchitectProfileSeeder` (seeder modul lain ditambahkan pemiliknya sesuai urutan CLAUDE.md §3a).
- Config: `teman_arsitek.demo.password = 'password123'`; `teman_arsitek.admin.email = 'admin@temanarsitek.test'` (tanpa `env()`, karena akun demo tetap untuk ketiga anggota); `teman_arsitek.admin.name = 'Admin'`. Kunci `admin.password` dihapus; admin memakai `demo.password`. Hapus `ADMIN_EMAIL`/`ADMIN_PASSWORD` dari `.env.example`.
- Akun yang dihasilkan, semuanya bersandi `password123` dan aktif kecuali yang bernama nonaktif: `admin@temanarsitek.test` (admin), `arsitek@temanarsitek.test` + `arsitek1–5@` + `arsitek.nonaktif@` (architect), `klien@temanarsitek.test` + `klien1–5@` + `klien.nonaktif@` (client). `test@example.com` tidak lagi dibuat.
- `ArchitectProfileSeeder::DEMO_PROFILES` mendapat entri `arsitek@temanarsitek.test` → `Verified`, `COMPLETE`, dengan data lengkap (kota `Bandung`) dan log keputusan disetujui.

- [ ] **Step 1: Ubah test yang ada dan tambah test baru di `SeederTest`**
  - `test_seeder_is_idempotent_and_creates_expected_counts`: admin 1, architect **7**, client **7**, inactive 2, dan `Hash::check('password123', ...)` untuk `klien1@temanarsitek.test`.
  - `test_seeder_creates_standard_demo_accounts` (baru): untuk `admin@`, `arsitek@`, `klien@temanarsitek.test` → peran sesuai, status `Active`, `Hash::check('password123', $user->password)`.
  - `test_standard_architect_is_verified_and_complete` (baru): profil `arsitek@temanarsitek.test` berstatus `Verified`, `app(ArchitectProfileService::class)->missingRequiredFields($profile) === []`, `photo_url` tidak null, dan punya satu `VerificationLog` dengan keputusan `Approved`.
  - `test_seeder_no_longer_creates_legacy_accounts` (baru): `User::whereIn('email', ['admin@example.com', 'test@example.com'])->doesntExist()`.
  - Test yang memakai `config('teman_arsitek.admin.email')` tetap memakai config.
- [ ] **Step 2:** `php artisan test --filter=SeederTest` → FAIL pada empat test di atas.
- [ ] **Step 3:** Implementasikan `AuthSeeder`, perubahan config, `AdminUserSeeder` (sandi akun admin baru dari `demo.password`; akun yang sudah ada tetap tidak diubah sandinya), entri profil `arsitek@`, dan `DatabaseSeeder`.
- [ ] **Step 4:** `php artisan test` → semua lulus (184).
- [ ] **Step 5: Commit:** `[Auth] seeder per modul dan akun demo standar password123 (K-06)`

---

### Task 9: `.env.testing`, dokumentasi modul, dan verifikasi akhir

**Files:**
- Create: `.env.testing`: `APP_NAME="Teman Arsitek"`, `APP_ENV=testing`, `APP_KEY=<base64 acak baru, khusus test>`, `APP_DEBUG=true`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`, dengan baris komentar bahwa berkas ini hanya untuk test dan tidak berisi rahasia.
- Modify: `phpunit.xml`: tambahkan `force="true"` pada `<env name="DB_CONNECTION">` dan `<env name="DB_DATABASE">`
- Test: `tests/Feature/Shared/TestEnvironmentTest.php`
- Create: `app/Modules/<Modul>/README.md` untuk 12 modul; `docs/MODULES.md`
- Modify: `docs/PANDUAN-TIM.md`, `README.md` (path dan struktur baru), `docs/decisions.md` (hash commit K-08)

**Interfaces:**
- README modul memuat: pemilik + NIM, FR (dari CLAUDE.md §1.1), rute (nama + URI dari `route:list`), tabel milik modul (CLAUDE.md §3a), event (CLAUDE.md §3.6), tabel status FR (FR | Status | Bukti test) yang diisi dari `docs/audit.md` §A, dan catatan keputusan terkait (K-xx).
- `docs/MODULES.md`: tabel Modul | Pemilik | Folder | README | Namespace view | Prefiks rute web/API | Tabel database, ditambah resep "membuat modul berisi factory/seeder" (entri psr-4 di `composer.json`, lalu `composer dump-autoload`) dan resep menambah seeder ke `DatabaseSeeder` sesuai urutan §3a.

- [ ] **Step 1: Test yang gagal:** `TestEnvironmentTest`:
  - `test_tests_use_dedicated_env_file()`: `assertSame('.env.testing', $this->app->environmentFile())`
  - `test_tests_use_in_memory_sqlite()`: `assertSame('sqlite', config('database.default'))` dan `assertSame(':memory:', config('database.connections.sqlite.database'))`
- [ ] **Step 2:** Jalankan → test pertama FAIL.
- [ ] **Step 3:** Buat `.env.testing`, ubah `phpunit.xml`.
- [ ] **Step 4:** `php artisan config:clear && php artisan test` → 186 lulus.
- [ ] **Step 5:** Tulis 12 README, `docs/MODULES.md`, perbarui `PANDUAN-TIM.md`, `README.md`, dan hash K-08.
- [ ] **Step 6: Verifikasi akhir**
  - Cek `.env`: `DB_HOST=127.0.0.1`, `DB_DATABASE=teman_arsitek_samuel`. Jika MySQL mati, berhenti dan minta Samuel menyalakannya.
  - `php artisan migrate:fresh --seed` → sukses, urutan migrasi sama dengan audit §E.3.
  - `php artisan migrate:status` → semua `Ran`, nama migrasi sama dengan sebelum restrukturisasi.
  - `php artisan test` → ≥ 186 lulus, 0 gagal.
  - `./vendor/bin/pint --test` → PASS.
  - `composer dump-autoload -o` → tanpa peringatan psr-4.
  - `php artisan view:cache && php artisan view:clear` → sukses.
  - `grep -rnE "App\\\\(Models|Enums|Services|Policies|Support|Exceptions)\\\\|App\\\\Http\\\\" app bootstrap config database tests` → kosong.
- [ ] **Step 7: Commit:** `[Shared] .env.testing, README per modul, docs/MODULES.md, panduan tim`
