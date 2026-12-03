# Iterasi 3 — Portofolio, Profil Publik, dan Dashboard Admin Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyelesaikan FR Samuel yang tersisa: CRUD portofolio arsitek + gambar (FR-10–FR-13), moderasi portofolio oleh admin (FR-14), profil publik arsitek terverifikasi (FR-15), dan dashboard statistik admin (FR-16), ditambah penghapusan kolom lama `users` (K-09), event verifikasi arsitek (CLAUDE.md §3.6), dan item tertunda iterasi 1–2.

**Architecture:** Modul `Portfolio` memiliki tabel `portfolios` + `portfolio_images`, seluruh aturan bisnis portofolio (`PortfolioService`, `PortfolioReviewService`), dan event `PortfolioApproved/Rejected`. `AdminDashboard` hanya controller/request/view yang memanggil service modul pemilik. `Architect` menambah scope `publiclyVisible()`, halaman/API publik, dan kontrak slot `PublicProfileSlots` agar `Catalog`/`Booking`/`Consultation` bisa menyisipkan bagian ke profil publik tanpa mengubah modul Samuel. Rute baru mengikuti CLAUDE.md §2 (K-07.2); rute lama Samuel tidak diubah.

**Tech Stack:** Laravel 12.41, PHP 8.2, Blade + `public/style/panel.css`, PHPUnit 11, Pint, MySQL lokal (`teman_arsitek_samuel`), SQLite `:memory:` untuk test.

**Spec:** `docs/ta/TA_Samuel_Akun-Arsitek-Portofolio-Admin.pdf` (Tabel 3.7 FR-10–FR-16, Tabel 3.8 NFR, Tabel 3.10 UC-07, Tabel 3.13–3.14 skema `portfolios`/`portfolio_images`, Gambar 3.17–3.18) · `docs/ui-profil-arsitek.md` · `docs/desain/1-Prototype-HiFi/{D1,D4,R2,R3,R3b,R4,P1,P2,P3}-*.svg` · `docs/decisions.md` K-04, K-05, K-07, K-09 · `docs/audit.md` §A.1, §C.

---

## Keputusan perencana

Dicatat di sini dan, pada Task 12, di `docs/decisions.md` sebagai **K-13** (status Final, modul milik Samuel).

| # | Keputusan | Alasan |
|---|---|---|
| P-01 | Arsitek **berperan `architect` dan akun aktif** boleh menambah portofolio, apa pun status verifikasinya. Portofolio baru tampil publik jika portofolio `approved` **dan** arsiteknya `publiclyVisible()`. | UC-07 hanya mensyaratkan "login sebagai arsitek"; R4 (pratinjau) menampilkan arsitek Draft yang sudah punya portofolio; UC-13 admin meninjau profil *dan* portofolionya sebelum verifikasi. |
| P-02 | Portofolio bisa diubah/dihapus pada status apa pun. **Setiap perubahan** (data atau gambar) mengembalikan status ke `pending`, mengosongkan `rejection_reason`, `reviewed_at`, `reviewed_by`, dan mengisi ulang `submitted_at`. | Sama dengan aturan profil (profil verified yang diubah → pending). Konten yang tampil publik selalu konten yang sudah ditinjau. |
| P-03 | Alasan penolakan disimpan di kolom `portfolios.rejection_reason` (+ `reviewed_at`, `reviewed_by`, `submitted_at`), bukan tabel log terpisah. | ERD TA (Tabel 3.13) tidak punya log portofolio; R2 hanya menampilkan alasan terakhir. Kolom tambahan dicatat di README. |
| P-04 | Nama kolom mengikuti ERD TA: `portfolios.architect_id` (FK `architect_profiles.id`, sama seperti `verification_logs.architect_id`), `portfolio_images.image_url` (path relatif di disk `public`, sama seperti `photo_url`), `caption`, `sort_order`. | Konsisten dengan TA dan tabel Samuel yang sudah ada. |
| P-05 | `building_type` = enum PHP `BuildingType` (disimpan sebagai `string(80)`, bukan enum DB) dengan 6 nilai. Deskripsi opsional. | R3 memakai pilihan "Pilih jenis" dan deskripsi tanpa tanda wajib; kolom string supaya nilai baru tidak butuh migrasi. |
| P-06 | Gambar: minimal 1, maksimal `teman_arsitek.portfolio.max_images` (10). Gambar pertama (`sort_order` terkecil) = sampul. Ubah portofolio = pertahankan gambar lama, hapus yang dicentang (`remove_image_ids[]`), tambah gambar baru di akhir. Tidak ada pengurutan ulang. | YAGNI; R3 "Foto pertama dipakai sebagai sampul". |
| P-07 | Hanya portofolio `pending` yang bisa diputuskan admin; keputusan memakai `lockForUpdate` seperti `VerificationService`. Admin boleh menyetujui portofolio milik arsitek yang belum terverifikasi. | Mencegah keputusan ganda; publikasi tetap dijaga P-01. |
| P-08 | Moderasi admin: daftar (tab + cari) → halaman tinjau → Setujui/Tolak (modal alasan). Tidak ada tombol setujui langsung di daftar. | Admin melihat semua gambar sebelum memutuskan; pola sama dengan Kelola Arsitek. |
| P-09 | Rute baru: nama `<modul-kebab>.<sumber>.<aksi>` dan API `/api/v1/<modul-kebab>/...`. Rute API **tidak diberi nama** (sama seperti API lama). `admin.dashboard` (rute lama) tetap; placeholder `admin.portfolios` diganti `admin-dashboard.portfolios.index` dengan URI sama `/admin/portofolio`. | K-07.1–2. |
| P-10 | Penggantian nama rute lama Samuel (K-07.3) **ditunda** ke iterasi terpisah; iterasi ini tidak mengubah URL/nama rute lama. | Di luar lingkup yang diminta; memisahkan penyebab kegagalan (alasan K-07). |
| P-11 | Profil publik: daftar `/arsitek` + profil `/arsitek/{id}` + detail portofolio `/portofolio/{id}` + pratinjau milik sendiri `/arsitek/halaman-publik`. Tanpa cari/filter/urut (milik Sandro). Urutan daftar: jumlah portofolio disetujui terbanyak, lalu nama. | `docs/ui-profil-arsitek.md`; TA "katalog publik". |
| P-12 | Galeri publik memakai CSS `scroll-snap` tanpa JavaScript carousel. | Tanpa dependensi baru; cukup untuk 360 px. |
| P-13 | Titik perluasan profil publik = kontrak `Architect\Contracts\PublicProfileSlots` (registry view per slot: `layanan-harga`, `ulasan`, `profil-aksi`, `kartu-harga`), bukan `@stack` (stack tidak bisa diisi dari modul lain yang tidak ikut dirender). Slot `profil-aksi` kosong → tombol nonaktif "Segera hadir"; slot lain kosong → bagian disembunyikan. | `docs/ui-profil-arsitek.md` + K-05; Catalog cukup mendaftar view di provider-nya. |
| P-14 | Telepon arsitek tampil di profil publik web hanya untuk pengguna yang sudah masuk; API publik tidak pernah mengirim `phone`. | PANDUAN-TIM §4, `ui-profil-arsitek.md`. |
| P-15 | Dashboard: kartu ringkasan + grafik batang CSS pendaftaran 6 bulan (`admin_dashboard.registration_months`) + arsitek per status + antrean gabungan (arsitek & portofolio menunggu, **terlama diajukan dulu**, maks `admin_dashboard.queue_limit` = 6). Tanpa library grafik. | Gambar 3.18 + D1; tanpa dependensi baru. |
| P-16 | Generator PNG demo dipindah dari `ArchitectProfileSeeder` ke `Shared\Support\DemoPng` agar dipakai ulang `PortfolioSeeder`. Layout publik baru `shared::layouts.public`. Keduanya perubahan `Shared` → PR wajib di-review ketiga pemilik. | DRY; halaman publik butuh token/komponen panel tanpa bentrok dengan `style/style.css` lama. |
| P-17 | `docs/testing/<Modul>.md` dibuat untuk `Portfolio`, `AdminDashboard`, `Architect` (baris FR iterasi ini saja). Baris black-box FR-01–FR-09 tidak di-backfill di iterasi ini. | DoD berlaku per FR yang dikerjakan. |

## Global Constraints

- Kerjakan di branch `samuel`. Jangan membuat branch/worktree lain (CLAUDE.md §6).
- **Migrasi yang sudah ada tidak diedit.** Hanya migrasi baru, masing-masing dengan `down()` yang benar. Nama berkas baru:
  - `app/Modules/Auth/database/migrations/2026_12_03_100000_drop_legacy_profile_columns_from_users.php`
  - `app/Modules/Portfolio/database/migrations/2026_12_03_200000_create_portfolios_table.php`
  - `app/Modules/Portfolio/database/migrations/2026_12_03_200001_create_portfolio_images_table.php`
- Tanpa dependensi composer/npm baru.
- Sebelum artisan yang menyentuh DB (selain `php artisan test`): cek `.env` berisi `DB_HOST=127.0.0.1` dan `DB_DATABASE=teman_arsitek_samuel`; jika tidak, berhenti. `migrate:fresh` **hanya** di Task 12 pada DB itu.
- Unggah gambar portofolio: disk `public`, folder `config('teman_arsitek.uploads.portfolio_image_dir')` = `portfolio-images`; aturan per berkas `['required', 'file', 'mimes:'.config('teman_arsitek.uploads.image_mimes'), 'max:'.config('teman_arsitek.uploads.max_image_kb')]` (= `mimes:jpg,jpeg,png|max:5120`). Berkas fisik dihapus saat gambar/portofolio dihapus dan saat transaksi gagal.
- Kunci config baru di `config/teman_arsitek.php` (tanpa `env()`):
  ```php
  'uploads' => [/* yang ada */, 'portfolio_image_dir' => 'portfolio-images'],
  'portfolio' => ['max_images' => 10, 'min_year' => 1900],
  'public_profile' => ['per_page' => 12, 'other_works_limit' => 4],
  'admin_dashboard' => ['queue_limit' => 6, 'registration_months' => 6],
  ```
- Enum (namespace `App\Modules\Portfolio\Enums`):
  - `PortfolioStatus`: `Pending='pending'` (label "Menunggu tinjauan", shortLabel "Menunggu", badge `warning`), `Approved='approved'` ("Disetujui", `success`), `Rejected='rejected'` ("Ditolak", `danger`).
  - `BuildingType`: `Residential='residential'` "Rumah tinggal", `Rental='rental'` "Hunian sewa", `Commercial='commercial'` "Komersial", `Interior='interior'` "Interior", `Renovation='renovation'` "Renovasi", `Other='other'` "Lainnya".
- Rute web baru (nama → method URI → middleware):
  | Nama | Method & URI | Middleware |
  |---|---|---|
  | `portfolio.index` | GET `/arsitek/portofolio` | `auth`, `role:architect` |
  | `portfolio.create` | GET `/arsitek/portofolio/tambah` | sama |
  | `portfolio.store` | POST `/arsitek/portofolio` | sama |
  | `portfolio.edit` | GET `/arsitek/portofolio/{portfolio}/ubah` | sama |
  | `portfolio.update` | PUT `/arsitek/portofolio/{portfolio}` | sama |
  | `portfolio.destroy` | DELETE `/arsitek/portofolio/{portfolio}` | sama |
  | `portfolio.public.show` | GET `/portofolio/{portfolio}` | publik |
  | `architect.public.index` | GET `/arsitek` | publik |
  | `architect.public.show` | GET `/arsitek/{architectProfile}` | publik |
  | `architect.public.preview` | GET `/arsitek/halaman-publik` | `auth`, `role:architect` |
  | `admin-dashboard.portfolios.index` | GET `/admin/portofolio` | `auth`, `role:admin` |
  | `admin-dashboard.portfolios.show` | GET `/admin/portofolio/{portfolio}` | sama |
  | `admin-dashboard.portfolios.approve` | POST `/admin/portofolio/{portfolio}/setujui` | sama |
  | `admin-dashboard.portfolios.reject` | POST `/admin/portofolio/{portfolio}/tolak` | sama |
  Semua parameter `{portfolio}`/`{architectProfile}` memakai `->whereNumber(...)`. `admin.dashboard` (GET `/admin/dashboard`) tetap, kini ke `DashboardController@index`.
- Rute API baru (tanpa nama; prefix `api` dari provider, berkas rute menulis `v1/<modul>`):
  - `auth.token` + `role:architect`: GET/POST `/api/v1/portfolio/portfolios`; GET/PUT/DELETE `/api/v1/portfolio/portfolios/{portfolio}` (PUT multipart dikirim sebagai POST + `_method=PUT`).
  - `auth.token` + `role:admin`: GET `/api/v1/admin-dashboard/stats`; GET `/api/v1/admin-dashboard/portfolios`; GET `/api/v1/admin-dashboard/portfolios/{portfolio}`; POST `.../{portfolio}/approve`; POST `.../{portfolio}/reject`.
  - publik: GET `/api/v1/architect/architects`; GET `/api/v1/architect/architects/{architectProfile}`.
- Bentuk respons API mengikuti pola yang ada: `{"message": ..., "data": ...}`; koleksi = `Resource::collection($paginator)->additional(['message' => 'OK'])`; buat = 201; hapus = 200 `{"message": "Portofolio dihapus."}`.
- Pesan 403 kebijakan: `'Anda tidak memiliki akses ke fitur ini.'` (sama dengan `ArchitectProfilePolicy`).
- Middleware `active` **tidak** ditulis di grup rute baru (sudah terpasang di seluruh grup web; API memakai `auth.token`).
- Event: kelas `final` dengan properti `public readonly`, `implements Illuminate\Contracts\Events\ShouldDispatchAfterCommit`, dipancarkan dengan `event(...)` di dalam transaksi service.
- Model memakai `#[UseFactory]` dan `#[UsePolicy]`; factory/seeder `Portfolio` didaftarkan di `composer.json` psr-4 (`App\\Modules\\Portfolio\\Database\\Factories\\` dan `...\\Seeders\\`).
- Teks UI & pesan galat Bahasa Indonesia; teks dari hi-fi dipakai apa adanya bila disebut di task.
- Setiap task: `php artisan test` hijau (jumlah ≥ jumlah task sebelumnya; baseline **186**), `./vendor/bin/pint --test` bersih, lalu commit. Pesan commit diawali tag modul dan diakhiri baris kosong + `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`, contoh:
  `git commit -m "[Portfolio] ..." -m "Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"`
- DoD per FR (CLAUDE.md §5): feature test berhasil + validasi gagal + 401 (API) / redirect login (web) + 403; README modul diperbarui (FR → Selesai + nama berkas test); baris black-box di `docs/testing/<Modul>.md` dengan kolom `| ID | FR | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil aktual | Status |`. Kolom "Hasil aktual" diisi `Sesuai (otomatis: \`KelasTest::test_x\`)` dan Status `Lulus` setelah test lulus; cek manual peramban ditandai Status `Menunggu cek manual` (dilakukan Samuel, lihat Task 12).

## Review Focus

- **Unggahan melebihi batas PHP** (`post_max_size`/`upload_max_filesize` di php.ini XAMPP lebih kecil dari 10 × 5 MB): pengguna harus melihat pesan Indonesia di form (web) atau JSON 413/422 Indonesia (API), bukan halaman 413 kosong atau "The images.0 failed to upload." → test di Task 6 dan Task 7.
- **`remove_image_ids` milik portofolio lain atau menghapus semua gambar**: ID asing diabaikan (berkas portofolio lain utuh); sisa 0 gambar → galat validasi dan tidak ada yang terhapus → test di Task 5.
- **Arsitek dinonaktifkan/berubah status setelah portofolio disetujui**: profil publik, detail portofolio, dan API publik langsung 404/tidak tercantum → test di Task 10.
- **Keputusan ganda/terlambat** (dua admin memutus portofolio yang sama, atau portofolio diubah arsitek lalu admin memutus versi lama): hanya `pending` yang bisa diputus, galat `status` Indonesia, event hanya sekali → test di Task 8.
- **Halaman paginasi di luar jangkauan** (`?page=99`) pada semua daftar (portofolio saya, moderasi, kelola arsitek, kelola pengguna, daftar arsitek publik): tampil "Halaman ini kosong." + tautan ke halaman 1, bukan empty state "belum ada data" yang menyesatkan → test di Task 6, 9, 10, 11.

---

## Struktur berkas (ringkas)

```
app/Modules/Auth/database/migrations/2026_12_03_100000_drop_legacy_profile_columns_from_users.php   (T1)
app/Modules/Shared/resources/views/layouts/public.blade.php, Support/DemoPng.php                     (T2)
public/style/public.css                                                                               (T2)
app/Modules/Architect/Events/{ArchitectVerified,ArchitectRejected}.php                                (T3)
app/Modules/Architect/Contracts/PublicProfileSlots.php, Support/PublicProfileSlotRegistry.php        (T10)
app/Modules/Architect/Services/PublicArchitectService.php, Http/Controllers/{Web,Api}/PublicProfileController.php,
  Http/Resources/PublicArchitectResource.php, resources/views/public/{index,show}.blade.php,
  resources/views/components/architect-card.blade.php                                                (T10)
app/Modules/Portfolio/
  Enums/{PortfolioStatus,BuildingType}.php, Models/{Portfolio,PortfolioImage}.php,
  database/{migrations,factories,seeders}/...                                                         (T4, T12)
  Support/PortfolioImageStorage.php, Services/PortfolioService.php, Policies/PortfolioPolicy.php     (T5)
  Http/Requests/{StorePortfolioRequest,UpdatePortfolioRequest,PortfolioIndexRequest}.php,
  Http/Controllers/Web/PortfolioController.php, resources/views/{index,form}.blade.php               (T6)
  Http/Controllers/Api/PortfolioController.php, Http/Resources/{PortfolioResource,PortfolioImageResource}.php (T7)
  Services/PortfolioReviewService.php, Events/{PortfolioApproved,PortfolioRejected}.php              (T8)
  Services/PublicPortfolioService.php, Http/Controllers/Web/PublicPortfolioController.php,
  Http/Resources/PublicPortfolioResource.php, resources/views/public/show.blade.php,
  resources/views/components/portfolio-card.blade.php                                                (T10)
  routes/{web,api}.php
app/Modules/AdminDashboard/
  Http/Controllers/{Web,Api}/PortfolioReviewController.php, Http/Requests/{PortfolioReviewIndexRequest,RejectPortfolioRequest}.php,
  resources/views/portfolios/{index,show}.blade.php                                                   (T9)
  Services/{DashboardService,DashboardQueueItem}.php, Http/Controllers/{Web,Api}/DashboardController.php (T11)
docs/testing/{Portfolio,AdminDashboard,Architect}.md
```

---

### Task 1: [Auth] Hapus kolom lama `users` (K-09) dan hash dummy untuk email tak dikenal

**Files:**
- Create: `app/Modules/Auth/database/migrations/2026_12_03_100000_drop_legacy_profile_columns_from_users.php`
- Modify: `app/Modules/Auth/Models/User.php` (hapus cast `skills`, `hourly_rate`), `app/Modules/Auth/Services/AuthService.php`, `app/Modules/Auth/README.md`
- Test: `tests/Feature/Auth/UserSchemaTest.php`, `tests/Feature/Auth/AuthServiceTest.php`

**Interfaces:**
- Produces: tabel `users` tanpa `phone`, `address`, `skills`, `portfolio`, `hourly_rate`, `experience_years`, `certifications`, `bio`. `down()` menambahkannya kembali, semua nullable: `phone` string, `address` text, `skills` json, `portfolio` text, `hourly_rate` decimal(10,2), `experience_years` integer, `certifications` text, `bio` text.
- `AuthService::attemptLogin()` tetap bersignatur sama; untuk email tak dikenal tetap menjalankan `Hash::check` terhadap hash dummy (`private static ?string $dummyHash`, dibuat sekali dengan `Hash::make(Str::random(32))`).

- [ ] **Step 1: Pastikan kolom tidak dipakai**
  Run: `grep -rnE "\b(skills|hourly_rate|certifications|address)\b|->portfolio\b|users\.(phone|bio|experience_years)" app config database routes tests --include=*.php | grep -v "database/migrations/0001_01_02"`
  Expected: hanya cast di `User.php` (yang akan dihapus). Kolom `phone`/`bio`/`experience_years` milik `architect_profiles` bukan temuan.
- [ ] **Step 2: Tulis test yang gagal**
  - `UserSchemaTest::test_legacy_profile_columns_are_dropped`: untuk tiap 8 kolom `assertFalse(Schema::hasColumn('users', $col))`; `assertTrue(Schema::hasColumns('users', ['role', 'status', 'api_token']))`.
  - `UserSchemaTest::test_drop_legacy_columns_migration_is_reversible`: `$m = require base_path('app/Modules/Auth/database/migrations/2026_12_03_100000_drop_legacy_profile_columns_from_users.php'); $m->down();` → 8 kolom ada; `$m->up();` → hilang lagi.
  - `AuthServiceTest::test_unknown_email_still_runs_hash_check`: `Hash::spy();` panggil `attemptLogin('tidak-ada@contoh.test', 'rahasia123')` → `InvalidCredentialsException`; `Hash::shouldHaveReceived('check')->once()`.
- [ ] **Step 3:** `php artisan test --filter="UserSchemaTest|AuthServiceTest"` → 3 test baru FAIL.
- [ ] **Step 4:** Tulis migrasi, hapus dua cast, tambahkan hash dummy di `attemptLogin`.
- [ ] **Step 5:** `php artisan test` → semua lulus (≥ 189). `./vendor/bin/pint --test` → PASS.
- [ ] **Step 6: Cek data lokal sebelum migrasi** (cek `.env` dulu): `php artisan tinker --execute="echo DB::table('users')->where(fn(\$q)=>\$q->whereNotNull('phone')->orWhereNotNull('address')->orWhereNotNull('skills')->orWhereNotNull('portfolio')->orWhereNotNull('hourly_rate')->orWhereNotNull('experience_years')->orWhereNotNull('certifications')->orWhereNotNull('bio'))->count();"` → catat angkanya di README Auth (bagian K-09: "berisi data di DB lokal: N baris"). Lalu `php artisan migrate` → migrasi baru `Ran`.
- [ ] **Step 7:** README Auth: catat migrasi K-09 dan pengingat "cek data sebelum `migrate` di DB bersama".
- [ ] **Step 8: Commit:** `[Auth] hapus 8 kolom lama users (K-09) dan hash dummy saat email tak dikenal`

---

### Task 2: [Shared] Layout publik, slot menu arsitek, dan `DemoPng`

Perubahan `Shared` → PR wajib di-review Samuel, Sandro, Azra (CLAUDE.md §3.5). Tulis di deskripsi PR.

**Files:**
- Create: `app/Modules/Shared/resources/views/layouts/public.blade.php`, `public/style/public.css`, `app/Modules/Shared/Support/DemoPng.php`
- Modify: `app/Modules/Shared/resources/views/layouts/architect.blade.php`, `app/Modules/Architect/database/seeders/ArchitectProfileSeeder.php` (pakai `DemoPng`, bungkus pengisian tiap profil dalam `DB::transaction` — item tertunda), `app/Modules/Shared/README.md`
- Test: `tests/Feature/Shared/PublicLayoutTest.php`, `tests/Unit/Shared/DemoPngTest.php`

**Interfaces:**
- Produces: `App\Modules\Shared\Support\DemoPng::gradient(int $width, int $height, int $seed): string` (byte PNG; isi = method `gradientPng` lama, dipindah utuh).
- Produces: `shared::layouts.public` — `<body class="panel public">`, `@include('shared::partials.panel-head')` lalu `<link rel="stylesheet" href="{{ asset('style/public.css') }}">` langsung sesudahnya, `@yield('title')`, `@yield('content')`, `@stack('scripts')`, flash `session('status')` dengan `<x-alert>`. Topbar: brand → `route('home')`; tautan **Beranda** (`home`), **Arsitek** (`architect.public.index`, hanya jika `Route::has`), **Galeri Desain** (`gallery`), **Tentang Kami** (`tentangkami`); tamu: tombol "Masuk" (`login`) dan "Daftar" (`register`); pengguna masuk: nama, "Dasbor" (`role->homeRoute()`, kecuali klien), form POST "Keluar". Footer `© {tahun} Teman Arsitek`. Menu mobile memakai pola `data-nav-toggle` yang sudah ada di `panel.js`.
- `public.css` hanya memakai token `var(--...)` dari `panel.css`; berisi gaya topbar publik, grid kartu (4/2/1 kolom pada ≥1024/≥640/<640 px), galeri `scroll-snap` rasio 4:3, dan kartu ringkasan sticky (desktop).
- Menu `layouts/architect`: elemen menjadi `[label, routeName, icon, activePattern]`:
  `['Profil Saya', 'architect.profile.edit', 'user', 'architect.profile.*']`,
  `['Portofolio Saya', 'portfolio.index', 'image', 'portfolio.*']`,
  `['Lihat Halaman Publik', 'architect.public.preview', 'eye', 'architect.public.preview']`; aktif = `request()->routeIs($activePattern)`. Selama rute belum ada tetap "Segera hadir".

- [ ] **Step 1: Test yang gagal**
  - `DemoPngTest::test_gradient_is_valid_png`: `$png = DemoPng::gradient(40, 30, 7)`; `assertStringStartsWith("\x89PNG\r\n\x1a\n", $png)`; `getimagesizefromstring($png)` → `[0] === 40`, `[1] === 30`, `mime === 'image/png'`.
  - `PublicLayoutTest::test_guest_sees_login_and_register` : `$html = view('shared::layouts.public')->render()` (atau render view uji yang `@extends` layout) → berisi `style/public.css`, `route('login')`, `route('register')`, tidak berisi "Keluar".
  - `PublicLayoutTest::test_architect_sees_dashboard_and_logout`: `actingAs(User::factory()->architect()->create())`, render → berisi "Dasbor", "Keluar".
  - `PublicLayoutTest::test_client_has_no_dashboard_link`: klien → tidak berisi "Dasbor".
- [ ] **Step 2:** `php artisan test --filter="DemoPngTest|PublicLayoutTest"` → FAIL.
- [ ] **Step 3:** Implementasikan. `ArchitectProfileSeeder::storeDemoPhoto` memanggil `DemoPng::gradient(240, 240, $seed)`; `run()` membungkus `firstOrCreate` + `fill` per email dalam `DB::transaction`.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `SeederTest`, `ProfileWebTest` yang masih mengharapkan "Segera hadir"). Pint bersih.
- [ ] **Step 5:** README Shared: daftar `layouts/public`, `Support/DemoPng`, `public/style/public.css`.
- [ ] **Step 6: Commit:** `[Shared] layout publik, slot menu arsitek dengan pola aktif, dan DemoPng`

---

### Task 3: [Architect] Event verifikasi, scope `publiclyVisible()`, dan item tertunda profil

**Files:**
- Create: `app/Modules/Architect/Events/ArchitectVerified.php`, `app/Modules/Architect/Events/ArchitectRejected.php`
- Modify: `app/Modules/Architect/Services/VerificationService.php`, `app/Modules/Architect/Models/ArchitectProfile.php`, `app/Modules/Architect/Http/Controllers/Web/ProfileController.php`, `app/Modules/Architect/routes/web.php` (hapus `'active'` dari grup), `app/Modules/AdminDashboard/routes/web.php` (hapus `'active'` dari grup), `app/Modules/Architect/README.md`
- Test: `tests/Feature/Architect/VerificationEventsTest.php`, `tests/Feature/Architect/PubliclyVisibleScopeTest.php`, `tests/Feature/Architect/ProfileWebTest.php`

**Interfaces:**
- Produces: `final class ArchitectVerified implements ShouldDispatchAfterCommit { public function __construct(public readonly ArchitectProfile $profile, public readonly User $admin) }`; `final class ArchitectRejected implements ShouldDispatchAfterCommit { __construct(public readonly ArchitectProfile $profile, public readonly User $admin, public readonly string $reason) }`. Dipancarkan di `VerificationService::decide()` setelah log tersimpan, di dalam transaksi.
- Produces: `ArchitectProfile::scopePubliclyVisible(Builder $query): void` = `verification_status = verified` **dan** `whereHas('user', status = UserStatus::Active)`. `ArchitectProfile::isPubliclyVisible(): bool` (kondisi sama pada instance; memuat `user`).
- Web `ProfileController::update`: jika `intent=submit` dan pengajuan gagal validasi kelengkapan, perubahan tetap tersimpan dan redirect ke `architect.profile.edit` dengan error validasi **dan** flash `status` = `'Perubahan disimpan, tetapi profil belum bisa diajukan. Lengkapi kolom yang ditandai.'` (tangkap `ValidationException` dari `submit` di controller hanya untuk jalur intent; logika tetap di service).

- [ ] **Step 1: Test yang gagal**
  - `VerificationEventsTest::test_approve_dispatches_architect_verified`: `Event::fake([ArchitectVerified::class, ArchitectRejected::class])`; pending profile; `app(VerificationService::class)->approve($profile, $admin)`; `Event::assertDispatched(ArchitectVerified::class, fn ($e) => $e->profile->is($profile) && $e->admin->is($admin))`; `assertNotDispatched(ArchitectRejected::class)`.
  - `test_reject_dispatches_architect_rejected_with_reason`: reason `'Foto profil belum jelas.'` → `$e->reason === 'Foto profil belum jelas.'`.
  - `test_failed_decision_dispatches_nothing`: profil draft → `ValidationException`; `Event::assertNothingDispatched()`.
  - `test_web_approve_dispatches_event_once`: POST `/admin/arsitek/{id}/setujui` sebagai admin → `Event::assertDispatchedTimes(ArchitectVerified::class, 1)`.
  - `PubliclyVisibleScopeTest::test_scope_includes_only_verified_and_active`: buat verified+active (A), verified+inactive (`$p->user->forceFill(['status' => UserStatus::Inactive])->save()`) (B), pending, draft, rejected → `ArchitectProfile::publiclyVisible()->pluck('id')->all() === [A->id]`.
  - `test_is_publicly_visible_matches_scope`: A → true, B → false, pending → false.
  - `ProfileWebTest::test_submit_intent_on_incomplete_form_saves_and_explains`: profil draft tanpa foto; PUT `/arsitek/profil` dengan `completeData(['name' => 'Nama Baru'])` + `intent=submit` → redirect `/arsitek/profil`, `assertSessionHas('status', 'Perubahan disimpan, tetapi profil belum bisa diajukan. Lengkapi kolom yang ditandai.')`, `assertSessionHasErrors('photo')`, nama user = `'Nama Baru'`, status tetap `Draft`.
- [ ] **Step 2:** `php artisan test --filter="VerificationEventsTest|PubliclyVisibleScopeTest|ProfileWebTest"` → test baru FAIL.
- [ ] **Step 3:** Implementasikan event, scope, perbaikan controller, hapus alias `active` dari dua grup rute (alias tetap terdaftar di `bootstrap/app.php` karena PANDUAN menyebutnya boleh dipakai).
- [ ] **Step 4:** `php artisan route:list --path=arsitek` dan `--path=admin` → rute sama seperti sebelumnya. `php artisan test` → semua lulus, termasuk `RoleAccessTest::test_deactivated_user_is_logged_out_on_next_web_request`. Pint bersih.
- [ ] **Step 5:** README Architect: bagian Event → "Dipancarkan oleh `VerificationService` (after commit): `ArchitectVerified(profile, admin)`, `ArchitectRejected(profile, admin, reason)`"; tambahkan scope `publiclyVisible()` sebagai kontrak untuk modul lain.
- [ ] **Step 6: Commit:** `[Architect] event ArchitectVerified/Rejected, scope publiclyVisible, flash ajukan pada form belum lengkap`

---

### Task 4: [Portfolio] Skema, enum, model, dan factory

**Files:**
- Create: dua migrasi Portfolio (nama di Global Constraints), `app/Modules/Portfolio/Enums/{PortfolioStatus,BuildingType}.php`, `app/Modules/Portfolio/Models/{Portfolio,PortfolioImage}.php`, `app/Modules/Portfolio/database/factories/{PortfolioFactory,PortfolioImageFactory}.php`
- Modify: `composer.json` (psr-4 Portfolio factories + seeders), `config/teman_arsitek.php` (semua kunci baru dari Global Constraints), `app/Modules/Architect/Models/ArchitectProfile.php` (relasi), `app/Modules/Portfolio/README.md`
- Test: `tests/Feature/Portfolio/PortfolioSchemaTest.php`, `tests/Unit/Portfolio/PortfolioEnumsTest.php`

**Interfaces:**
- Tabel `portfolios`: `id`; `architect_id` FK `architect_profiles` `cascadeOnDelete`; `title` string(150); `description` text nullable; `building_type` string(80); `year` unsignedSmallInteger; `location` string(150); `status` enum(`pending`,`approved`,`rejected`) default `pending`; `rejection_reason` text nullable; `submitted_at` timestamp nullable; `reviewed_at` timestamp nullable; `reviewed_by` FK `users` nullable `nullOnDelete`; timestamps; index `['status', 'submitted_at']`, `['architect_id', 'status']`.
- Tabel `portfolio_images`: `id`; `portfolio_id` FK `portfolios` `cascadeOnDelete`; `image_url` string(255); `caption` string(200) nullable; `sort_order` unsignedSmallInteger default 0; timestamps; index `['portfolio_id', 'sort_order']`.
- `Portfolio` (`#[UseFactory(PortfolioFactory::class)]`; policy ditambahkan Task 5): `$fillable = ['title','description','building_type','year','location']`; `$attributes = ['status' => PortfolioStatus::Pending->value]`; casts `status` → `PortfolioStatus`, `building_type` → `BuildingType`, `year` → integer, `submitted_at`/`reviewed_at` → datetime. Relasi: `architectProfile(): BelongsTo` (`architect_id`), `images(): HasMany` (urut `sort_order`, `id`), `coverImage(): HasOne` (`ofMany(['sort_order' => 'min', 'id' => 'min'])`), `reviewer(): BelongsTo<User>` (`reviewed_by`). Scope: `scopeApproved(Builder)`, `scopeWithStatus(Builder, PortfolioStatus)`, `scopePubliclyVisible(Builder)` = approved + `whereHas('architectProfile', fn ($q) => $q->publiclyVisible())`. Method `coverUrl(): ?string`.
- `PortfolioImage` (`#[UseFactory]`): `$fillable = ['caption']`; `portfolio(): BelongsTo`; `publicUrl(): string` (`Storage::disk('public')->url($this->image_url)`).
- `ArchitectProfile` mendapat: `portfolios(): HasMany` (`Portfolio`, `architect_id`), `approvedPortfolios(): HasMany` (`portfolios()->approved()->latest('reviewed_at')->latest('id')`), `latestApprovedPortfolio(): HasOne` (`ofMany(['reviewed_at' => 'max', 'id' => 'max'], approved)`).
- Enum `PortfolioStatus`: `label()`, `shortLabel()`, `badgeVariant()` (nilai di Global Constraints). Enum `BuildingType`: `label()`, `static options(): array<string, string>` (value ⇒ label, urutan deklarasi).
- `PortfolioFactory`: default `architect_id => ArchitectProfile::factory()->verified()`, judul/lokasi `fake('id_ID')`, `building_type` acak, `year` 2015–2025, status `Pending`, `submitted_at => now()`. State: `pending()`, `approved()` (`reviewed_at => now()`, `reviewed_by => User::factory()->admin()`), `rejected(string $reason = 'Foto kurang jelas dan beberapa gambar buram.')`, `withImages(int $count = 1)` (gambar dengan `sort_order` 0..n-1, `image_url` `portfolio-images/fake-{i}.jpg`).

- [ ] **Step 1: Test yang gagal**
  - `PortfolioSchemaTest::test_tables_have_expected_columns`: `Schema::hasColumns('portfolios', [...semua kolom di atas])`, `Schema::hasColumns('portfolio_images', [...])`.
  - `test_deleting_portfolio_cascades_images`: `Portfolio::factory()->withImages(3)->create()->delete()` → `PortfolioImage::count() === 0`.
  - `test_deleting_architect_profile_cascades_portfolios`.
  - `test_casts_and_defaults`: portofolio baru via `new Portfolio([...])` + `architect_id` → `status === PortfolioStatus::Pending`, `building_type instanceof BuildingType`.
  - `test_cover_image_is_lowest_sort_order`: gambar sort_order 2, 0, 1 → `coverImage->sort_order === 0`.
  - `test_publicly_visible_requires_approved_and_visible_architect`: approved milik verified+active (A), approved milik arsitek pending (B), approved milik arsitek nonaktif (C), pending milik verified (D) → `Portfolio::publiclyVisible()->pluck('id')->all() === [A->id]`.
  - `test_architect_relations`: `approvedPortfolios` hanya approved; `latestApprovedPortfolio` = approved dengan `reviewed_at` terbaru.
  - `PortfolioEnumsTest`: label/badge semua case; `BuildingType::options()` punya 6 entri, `['residential' => 'Rumah tinggal', ...]`.
- [ ] **Step 2:** `composer dump-autoload` (tanpa peringatan psr-4), `php artisan test --filter="PortfolioSchemaTest|PortfolioEnumsTest"` → FAIL.
- [ ] **Step 3:** Implementasikan migrasi, enum, model, factory, relasi, config.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. Cek `.env`, lalu `php artisan migrate` (lokal) → dua migrasi `Ran`; `php artisan migrate:rollback --step=2 && php artisan migrate` di **DB lokal** untuk memastikan `down()` benar.
- [ ] **Step 5:** README Portfolio: tabel milik modul + kolom (termasuk kolom tambahan P-03), enum.
- [ ] **Step 6: Commit:** `[Portfolio] tabel portfolios dan portfolio_images, enum, model, factory`

---

### Task 5: [Portfolio] `PortfolioService`, penyimpanan gambar, dan policy (logika FR-10–FR-12)

**Files:**
- Create: `app/Modules/Portfolio/Support/PortfolioImageStorage.php`, `app/Modules/Portfolio/Services/PortfolioService.php`, `app/Modules/Portfolio/Policies/PortfolioPolicy.php`
- Modify: `app/Modules/Portfolio/Models/Portfolio.php` (`#[UsePolicy(PortfolioPolicy::class)]`)
- Test: `tests/Feature/Portfolio/PortfolioServiceTest.php`, `tests/Feature/Portfolio/PortfolioPolicyTest.php`

**Interfaces:**
- `PortfolioImageStorage`: `store(UploadedFile $file): string` (simpan ke `uploads.portfolio_image_dir` disk `public`; `false` → `ValidationException::withMessages(['images' => 'Foto gagal disimpan. Coba lagi.'])`); `deleteMany(array $paths): void`.
- `PortfolioService` (konstruktor menerima `PortfolioImageStorage`):
  - `create(ArchitectProfile $owner, array $data, array $images, array $captions = []): Portfolio` — `$data` = kunci `title, description, building_type, year, location`; `$images` = `list<UploadedFile>`; `$captions[$i]` caption untuk `$images[$i]`. Status `Pending`, `submitted_at = now()`. Mengembalikan portofolio dengan `images` termuat.
  - `update(Portfolio $portfolio, array $data, array $newImages = [], array $captions = [], array $removeImageIds = []): Portfolio` — P-02 & P-06. ID di `$removeImageIds` yang bukan milik `$portfolio` diabaikan. Jumlah akhir < 1 → `ValidationException(['images' => 'Portofolio harus memiliki minimal 1 foto.'])`; > `portfolio.max_images` → `['images' => 'Maksimal 10 foto per portofolio.']` (angka dari config). Gambar baru `sort_order` = max lama + 1, +2, ...
  - `delete(Portfolio $portfolio): void` — hapus baris dalam transaksi, lalu berkas semua gambarnya.
  - `paginateForOwner(ArchitectProfile $owner, ?PortfolioStatus $status): LengthAwarePaginator` — `with('coverImage')`, `withCount('images')`, urut `updated_at` desc, `id` desc, `pagination.per_page`, `withQueryString()`.
  - `countForOwner(ArchitectProfile $owner): array<string, int>` — kunci `pending`, `approved`, `rejected`, `all` (satu query GROUP BY, pola `VerificationService::countByStatus`).
  - Pola berkas: simpan berkas baru **sebelum** transaksi; jika transaksi melempar, hapus berkas baru lalu lempar ulang; berkas lama yang dihapus baru dihapus dari disk **setelah** commit (pola `ArchitectProfileService::update`).
- `PortfolioPolicy`: `view`, `update`, `delete` → `Response::allow()` jika `$user->architectProfile?->id === $portfolio->architect_id`, selain itu `Response::deny('Anda tidak memiliki akses ke fitur ini.')`.

- [ ] **Step 1: Test yang gagal** (`Storage::fake('public')`; gambar `UploadedFile::fake()->image('a.jpg')`)
  - `test_create_stores_files_and_pending_status`: 2 gambar + caption `['Fasad depan']` → status `Pending`, `submitted_at` terisi, 2 baris gambar `sort_order` 0 dan 1, caption gambar pertama `'Fasad depan'`, kedua null, kedua berkas ada di disk.
  - `test_update_resets_approved_to_pending_and_clears_review`: approved → `update(..., ['title' => 'Baru'])` → `Pending`, `rejection_reason`/`reviewed_at`/`reviewed_by` null.
  - `test_update_rejected_clears_reason`.
  - `test_update_adds_and_removes_images`: 2 gambar lama, hapus 1, tambah 1 → total 2; berkas yang dihapus hilang dari disk, berkas baru ada; `sort_order` gambar baru > sort_order lama.
  - `test_update_ignores_foreign_image_ids`: ID gambar milik portofolio lain di `removeImageIds` → gambar & berkas portofolio lain utuh.
  - `test_update_cannot_remove_all_images`: hapus satu-satunya gambar tanpa tambah → `ValidationException` key `images`; gambar & berkas tetap ada; status tidak berubah.
  - `test_update_rejects_more_than_max_images`: `config(['teman_arsitek.portfolio.max_images' => 2])`, 2 lama + 1 baru → `ValidationException`; berkas baru tidak tertinggal di disk.
  - `test_failed_transaction_removes_new_files`: daftarkan `Portfolio::saving(fn () => throw new RuntimeException('gagal'))` di test, panggil `create` dengan 1 gambar → `RuntimeException`; `Storage::disk('public')->allFiles('portfolio-images') === []`; tidak ada baris `portfolios`.
  - `test_delete_removes_rows_and_files`.
  - `test_paginate_and_count_for_owner_only_include_own`: portofolio arsitek lain tidak tercantum; `countForOwner` sesuai.
  - `PortfolioPolicyTest`: pemilik → allowed untuk `view/update/delete`; arsitek lain → denied dengan pesan; klien (tanpa profil) → denied.
- [ ] **Step 2:** `php artisan test --filter="PortfolioServiceTest|PortfolioPolicyTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 5: Commit:** `[Portfolio] PortfolioService, penyimpanan gambar, dan policy kepemilikan`

---

### Task 6: [Portfolio] Halaman web Portofolio Saya, tambah, ubah, hapus (FR-10–FR-13)

**Files:**
- Create: `app/Modules/Portfolio/Http/Requests/{StorePortfolioRequest,UpdatePortfolioRequest,PortfolioIndexRequest}.php`, `app/Modules/Portfolio/Http/Controllers/Web/PortfolioController.php`, `app/Modules/Portfolio/routes/web.php`, `app/Modules/Portfolio/resources/views/{index,form}.blade.php`, `docs/testing/Portfolio.md`
- Modify: `bootstrap/app.php` (render `PostTooLargeException`), `app/Modules/Portfolio/README.md`
- Test: `tests/Feature/Portfolio/PortfolioWebTest.php`

**Interfaces:**
- Consumes: `PortfolioService`, `PortfolioPolicy` (Task 5); enum (Task 4).
- `StorePortfolioRequest::rules()`:
  `title` required|string|max:150; `description` nullable|string|max:5000; `building_type` required + `Rule::enum(BuildingType::class)`; `year` required|integer|min:`portfolio.min_year`|max:`now()->year`; `location` required|string|max:150; `images` required|array|min:1|max:`portfolio.max_images`; `images.*` aturan unggah Global Constraints; `captions` nullable|array; `captions.*` nullable|string|max:200.
  Pesan (salin dari R3b bila ada): `title.required` "Judul karya wajib diisi.", `building_type.required`/`enum` "Pilih jenis bangunan.", `year.required` "Tahun wajib diisi.", `year.min`/`max` "Tahun harus antara :min dan :max.", `location.required` "Lokasi wajib diisi.", `images.required`/`min` "Pilih minimal satu foto karya.", `images.max` "Maksimal :max foto per portofolio.", `images.*.mimes` "Format harus JPG atau PNG.", `images.*.max` "Ukuran foto maksimal 5 MB." (angka dari config), `images.*.uploaded` "Foto gagal diunggah. Pastikan ukurannya maksimal 5 MB.".
  Method: `portfolioData(): array` (5 kolom), `images(): array`, `captions(): array`.
- `UpdatePortfolioRequest extends StorePortfolioRequest`: `images` nullable|array|max:`portfolio.max_images`; `remove_image_ids` nullable|array; `remove_image_ids.*` integer|distinct. Method tambahan `removeImageIds(): array<int>`.
- `PortfolioIndexRequest`: `status` nullable + `in:pending,approved,rejected,all`; `status(): ?PortfolioStatus`; `statusParam(): string` default `'all'`.
- Controller (tipis, `ownProfile` = `$request->user()->architectProfile()->firstOrFail()`): `index`, `create`, `store` (redirect `portfolio.index`, flash "Portofolio disimpan dan menunggu tinjauan admin."), `edit` (`Gate::authorize('update', $portfolio)`), `update` (flash "Portofolio diperbarui dan dikirim untuk ditinjau ulang."), `destroy` (`Gate::authorize('delete', ...)`, flash "Portofolio dihapus.").
- View `portfolio::index` (layout `shared::layouts.architect`, mengikuti R2): judul "Portofolio Saya", subjudul "Karya baru atau yang diubah akan ditinjau admin sebelum tampil ke calon klien.", tombol "Tambah Portofolio"; `<x-filter-tabs>` Semua/Menunggu/Disetujui/Ditolak + jumlah; kartu: sampul `loading="lazy"` rasio 4:3 (alt = judul), badge status, judul, "`{jenis} · {tahun} · {lokasi}`", "Diajukan {tgl}" untuk pending, "Alasan: {rejection_reason}" untuk rejected; tombol "Ubah" (rejected: "Perbaiki") dan form DELETE "Hapus" dengan `data-confirm="Hapus portofolio ini beserta semua fotonya?"`; `<x-pagination>`. Empty state "Belum ada portofolio. Tambahkan karya pertama Anda." Halaman di luar jangkauan (`$items->isEmpty() && $items->total() > 0`): "Halaman ini kosong." + tautan ke halaman 1.
- View `portfolio::form` (create & edit, mengikuti R3/R3b): `enctype="multipart/form-data"`, `<x-form.input>`/`<x-form.textarea>`, `<select name="building_type">` dari `BuildingType::options()` dengan opsi kosong "Pilih jenis", `<input type="file" name="images[]" multiple accept=".jpg,.jpeg,.png,image/jpeg,image/png">`, alert ringkas di atas form saat ada error: "Masih ada data yang perlu diperbaiki. Data yang sudah kamu isi tetap tersimpan di form.", kotak bantu "Sebelum menyimpan" (teks R3). Edit: daftar gambar lama dengan checkbox `remove_image_ids[]` label "Hapus foto ini". Breadcrumb "Portofolio Saya / Tambah portofolio" atau "/ Ubah portofolio".
- `bootstrap/app.php`: render `Illuminate\Http\Exceptions\PostTooLargeException` → JSON 413 `{"message": "Ukuran total berkas terlalu besar. Kurangi jumlah atau ukuran foto."}` untuk `$wantsJson`, selain itu `back()->withErrors(['images' => <pesan sama>])`.

- [ ] **Step 1: Test yang gagal** (`PortfolioWebTest`, `Storage::fake('public')`)
  - `test_index_lists_own_portfolios_with_status_and_counts`: milik sendiri 1 pending, 1 approved, 1 rejected (alasan `'Foto kurang jelas'`) + 1 milik arsitek lain → GET `/arsitek/portofolio` OK, `assertSee` ketiga judul + "Alasan:" + `'Foto kurang jelas'`, `assertDontSee` judul arsitek lain; `?status=rejected` hanya menampilkan yang ditolak.
  - `test_index_past_last_page_shows_back_link`: `?page=99` dengan 1 portofolio → `assertSee('Halaman ini kosong.')`, `assertDontSee('Belum ada portofolio')`.
  - `test_store_creates_pending_portfolio`: POST `/arsitek/portofolio` dengan data valid + 2 gambar → redirect `route('portfolio.index')`, flash di atas, 1 baris `Pending`, 2 berkas di disk.
  - `test_store_validation_errors_keep_old_input`: kirim judul `'Rumah Uji'`, tanpa jenis/tahun/lokasi, satu berkas `denah.pdf` (`UploadedFile::fake()->create('denah.pdf', 100, 'application/pdf')`) → `assertSessionHasErrors(['building_type', 'year', 'location', 'images.0'])`, `assertSessionHasInput('title', 'Rumah Uji')`, tidak ada baris dibuat.
  - `test_store_rejects_image_over_5mb`: berkas 5121 KB → error `images.0` "Ukuran foto maksimal 5 MB.".
  - `test_post_too_large_returns_friendly_error`: `$this->actingAs($arsitek)->from(route('portfolio.create'))->call('POST', route('portfolio.store'), [], [], [], ['CONTENT_LENGTH' => 1024 ** 4])` → redirect ke form, `assertSessionHasErrors('images')`.
  - `test_edit_and_update_reset_to_pending`: approved → GET edit OK; PUT dengan judul baru → `Pending`, flash ditinjau ulang.
  - `test_update_can_remove_and_add_images`.
  - `test_destroy_deletes_portfolio_and_files`.
  - `test_guest_is_redirected_to_login`: GET index/create, POST store, PUT, DELETE → `assertRedirect(route('login'))`.
  - `test_non_architect_gets_403`: klien dan admin → GET `/arsitek/portofolio` 403.
  - `test_other_architect_gets_403_on_edit_update_destroy`: arsitek B pada portofolio milik A → 403 pada GET edit, PUT, DELETE; data & berkas A utuh.
  - `test_menu_links_portfolio_page`: GET `/arsitek/profil` → `assertSee(route('portfolio.index'))`.
  `ProfileWebTest` yang meng-assert "Segera hadir" tidak diubah: slot "Lihat Halaman Publik" masih "Segera hadir" sampai Task 10.
- [ ] **Step 2:** `php artisan test --filter=PortfolioWebTest` → FAIL.
- [ ] **Step 3:** Implementasikan request, controller, rute, view, handler 413.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear` sukses.
- [ ] **Step 5:** README Portfolio: tabel rute web; status FR-10, FR-11, FR-12, FR-13 → "Selesai (web)" dengan `tests/Feature/Portfolio/PortfolioWebTest.php`, `PortfolioServiceTest.php`. `docs/testing/Portfolio.md`: judul + tabel kolom DoD, baris minimal `PF-01`…`PF-10` (tambah berhasil, validasi kolom wajib, format bukan JPG/PNG, ukuran > 5 MB, daftar + status + alasan, ubah → menunggu, hapus + berkas, tamu diarahkan ke login, klien 403, arsitek lain 403) plus satu baris `Menunggu cek manual` "Tampilan Portofolio Saya & form pada lebar 360 px".
- [ ] **Step 6: Commit:** `[Portfolio] halaman Portofolio Saya, tambah, ubah, dan hapus portofolio`

---

### Task 7: [Portfolio] REST API portofolio milik arsitek

**Files:**
- Create: `app/Modules/Portfolio/Http/Controllers/Api/PortfolioController.php`, `app/Modules/Portfolio/Http/Resources/{PortfolioResource,PortfolioImageResource}.php`, `app/Modules/Portfolio/routes/api.php`
- Modify: `app/Modules/Portfolio/README.md`, `docs/testing/Portfolio.md`
- Test: `tests/Feature/Portfolio/PortfolioApiTest.php`

**Interfaces:**
- Consumes: request & service dari Task 5–6.
- `PortfolioImageResource`: `id`, `url` (`publicUrl()`), `caption`, `sort_order`.
- `PortfolioResource` (`$wrap = null`): `id`, `title`, `description`, `building_type`, `building_type_label`, `year`, `location`, `status`, `status_label`, `rejection_reason`, `submitted_at`, `reviewed_at` (ISO 8601), `cover_url`, `images_count` (`whenCounted`), `images` (`whenLoaded`, koleksi `PortfolioImageResource`), `architect` (`whenLoaded('architectProfile')` → `{id, name}`; dipakai admin di Task 9).
- Endpoint (Global Constraints): `index` (query `status` lewat `PortfolioIndexRequest`), `store` 201 message "Portofolio disimpan dan menunggu tinjauan admin.", `show` (policy `view`), `update` message "Portofolio diperbarui dan dikirim untuk ditinjau ulang.", `destroy` message "Portofolio dihapus.".

- [ ] **Step 1: Test yang gagal** (token lewat `app(AuthService::class)->issueApiToken($user)`)
  - `test_index_returns_own_paginated_with_filter`: `meta.total`, `data.0.status`, filter `?status=approved`.
  - `test_store_multipart_returns_201`: `postJson` dengan `images` dua `UploadedFile` → 201, `data.status === 'pending'`, `count(data.images) === 2`, `data.images.0.url` berisi `/storage/portfolio-images/`.
  - `test_store_validation_returns_422_in_indonesian`: tanpa `images` → 422, `message === 'Data yang diberikan tidak valid.'`, `errors.images.0 === 'Pilih minimal satu foto karya.'`.
  - `test_update_via_post_method_override`: POST `.../{id}` + `_method=PUT` → 200, status `pending`.
  - `test_destroy_returns_message`.
  - `test_post_too_large_returns_413_json`: `call('POST', '/api/v1/portfolio/portfolios', [], [], [], ['CONTENT_LENGTH' => 1024 ** 4, 'HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token])` → 413 + pesan Indonesia.
  - `test_requires_token_401`: `getJson('/api/v1/portfolio/portfolios')` → 401 `'Anda belum masuk.'`.
  - `test_client_and_admin_get_403`.
  - `test_other_architect_gets_403_on_show_update_destroy`.
- [ ] **Step 2:** `php artisan test --filter=PortfolioApiTest` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 5:** README: rute API, FR-10–FR-13 → "Selesai" + `PortfolioApiTest.php`. `docs/testing/Portfolio.md`: baris `PF-11`…`PF-15` (API tambah 201, API validasi 422, API tanpa token 401, API peran salah 403, API pemilik lain 403).
- [ ] **Step 6: Commit:** `[Portfolio] REST API /api/v1/portfolio untuk portofolio milik arsitek`

---

### Task 8: [Portfolio] `PortfolioReviewService` dan event `PortfolioApproved`/`PortfolioRejected`

**Files:**
- Create: `app/Modules/Portfolio/Services/PortfolioReviewService.php`, `app/Modules/Portfolio/Events/{PortfolioApproved,PortfolioRejected}.php`
- Modify: `app/Modules/Architect/Services/VerificationService.php` (tambah `oldestPending`), `app/Modules/Portfolio/README.md`
- Test: `tests/Feature/Portfolio/PortfolioReviewServiceTest.php`, `tests/Feature/Architect/VerificationEventsTest.php` (tambah satu test `oldestPending`)

**Interfaces:**
- `PortfolioReviewService`:
  - `approve(Portfolio $portfolio, User $admin): Portfolio`
  - `reject(Portfolio $portfolio, User $admin, string $reason): Portfolio`
  - Keduanya: transaksi + `Portfolio::whereKey(...)->lockForUpdate()->firstOrFail()`; bukan `Pending` → `ValidationException::withMessages(['status' => 'Hanya portofolio yang menunggu tinjauan yang bisa diputuskan.'])`; isi `status`, `rejection_reason` (null jika setuju), `reviewed_at = now()`, `reviewed_by`; pancarkan `PortfolioApproved(Portfolio $portfolio, User $admin)` / `PortfolioRejected(Portfolio $portfolio, User $admin, string $reason)` (`final`, `ShouldDispatchAfterCommit`); kembalikan `$portfolio->refresh()`.
  - `paginateForAdmin(?string $search, ?PortfolioStatus $status): LengthAwarePaginator` — cari `title`, `location`, nama/email arsitek (pakai `LikePattern` seperti `VerificationService::searchQuery`); `with(['architectProfile.user', 'coverImage'])`, `withCount('images')`; urut: pending dulu (`submitted_at` asc), lalu `updated_at` desc, `id` desc; `pagination.per_page`; `withQueryString()`.
  - `countByStatus(?string $search): array<string, int>` — kunci `pending`, `approved`, `rejected`, `all`.
  - `oldestPending(int $limit): Collection<int, Portfolio>` — pending urut `submitted_at` asc, `with('architectProfile.user')`.
- `VerificationService::oldestPending(int $limit): Collection<int, ArchitectProfile>` — pending urut `submitted_at` asc, `with('user')`.

- [ ] **Step 1: Test yang gagal**
  - `test_approve_sets_review_fields_and_dispatches_event`: `Event::fake([...])`; `status === Approved`, `reviewed_by === $admin->id`, `reviewed_at` terisi, `rejection_reason` null; `assertDispatched(PortfolioApproved::class, fn ($e) => $e->portfolio->is($p))`.
  - `test_reject_stores_reason_and_dispatches_event`: reason `'Foto kurang jelas dan beberapa gambar buram.'`.
  - `test_only_pending_can_be_decided`: approved & rejected → `ValidationException` key `status`; `Event::assertNothingDispatched()`; `reviewed_at` tidak berubah.
  - `test_second_decision_on_same_portfolio_fails`: approve lalu reject objek **lama** yang sama (`$stale` diambil sebelum approve) → `ValidationException`; status tetap `Approved`; event `PortfolioApproved` 1 kali, `PortfolioRejected` 0.
  - `test_paginate_for_admin_orders_pending_first_and_searches`: pending lama, pending baru, approved → urutan `[pending lama, pending baru, approved]`; `search` nama arsitek & `%` literal (0 hasil).
  - `test_count_by_status`.
  - `test_oldest_pending_limits_and_orders` (portofolio) dan `VerificationEventsTest::test_oldest_pending_architects` (arsitek).
- [ ] **Step 2:** `php artisan test --filter="PortfolioReviewServiceTest|VerificationEventsTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 5:** README Portfolio: bagian Event → "`PortfolioApproved(portfolio, admin)`, `PortfolioRejected(portfolio, admin, reason)`; dipancarkan `PortfolioReviewService` setelah commit; belum ada listener".
- [ ] **Step 6: Commit:** `[Portfolio] PortfolioReviewService dan event PortfolioApproved/PortfolioRejected`

---

### Task 9: [AdminDashboard] Moderasi portofolio web + API (FR-14)

**Files:**
- Create: `app/Modules/AdminDashboard/Http/Controllers/Web/PortfolioReviewController.php`, `app/Modules/AdminDashboard/Http/Controllers/Api/PortfolioReviewController.php`, `app/Modules/AdminDashboard/Http/Requests/{PortfolioReviewIndexRequest,RejectPortfolioRequest}.php`, `app/Modules/AdminDashboard/resources/views/portfolios/{index,show}.blade.php`, `docs/testing/AdminDashboard.md`
- Modify: `app/Modules/AdminDashboard/routes/{web,api}.php` (hapus `Route::view('/portofolio', ...)`), `app/Modules/AdminDashboard/resources/views/partials/reject-form.blade.php` (parameter `$action`, `$intro`, `$placeholder`, `$submitLabel`; pemanggil lama di `architects/show` diperbarui), `app/Modules/AdminDashboard/resources/views/architects/index.blade.php` dan `users/index.blade.php` (keadaan halaman di luar jangkauan), `app/Modules/Shared/resources/views/partials/admin-sidebar.blade.php` (**Shared**: menu "Moderasi Portofolio" → `admin-dashboard.portfolios.index`, pola aktif `admin-dashboard.portfolios*`), `app/Modules/AdminDashboard/README.md`
- Delete: `app/Modules/AdminDashboard/resources/views/portofolio.blade.php`
- Test: `tests/Feature/AdminDashboard/PortfolioReviewWebTest.php`, `tests/Feature/AdminDashboard/PortfolioReviewApiTest.php`, `tests/Feature/Shared/PanelLayoutTest.php` (ganti `route('admin.portfolios')`), `tests/Feature/AdminDashboard/VerificationWebTest.php`, `UserManagementWebTest.php` (test halaman di luar jangkauan)

**Interfaces:**
- Consumes: `PortfolioReviewService` (Task 8), `PortfolioResource` (Task 7).
- `PortfolioReviewIndexRequest`: `search` nullable|string|max:100; `status` nullable + in (nilai `PortfolioStatus` + `'all'`); `search()`, `statusParam(string $default)`, `status(): ?PortfolioStatus` (pola `ArchitectIndexRequest`). Web default tab `pending`; API default tanpa filter.
- `RejectPortfolioRequest`: `reason` required|string|max:1000, pesan "Alasan penolakan wajib diisi." dst. (sama dengan `RejectArchitectRequest`).
- Web: `index` (tab Menunggu/Disetujui/Ditolak/Semua + jumlah, kotak cari "Cari judul, lokasi, atau nama arsitek…", tabel: sampul kecil + judul + "`{jenis} · {tahun} · {lokasi} · {n} foto`", arsitek (avatar + nama + badge status verifikasi), diajukan, status, tombol "Tinjau"); `show` (breadcrumb "Moderasi Portofolio / {judul}", galeri semua gambar + caption, detail, deskripsi, kartu arsitek dengan tautan `admin.architects.show`, kartu keputusan: Setujui (POST) / Tolak (modal `x-modal` + `partials.reject-form`), catatan status bila bukan pending, alasan bila ditolak); `approve` → redirect show + flash "Portofolio \"{judul}\" disetujui dan tampil ke publik jika arsiteknya terverifikasi."; `reject` → flash "Portofolio \"{judul}\" ditolak. Alasan dikirim ke arsitek.". Galat `status` tampil sebagai alert di show.
- API: `index`, `show` (`with images, architectProfile.user`), `approve` message "Portofolio disetujui.", `reject` message "Portofolio ditolak.".
- Subjudul halaman index: "Hanya portofolio yang disetujui yang tampil ke publik" (D4).
- Halaman di luar jangkauan pada `architects/index`, `users/index`, `portfolios/index`: jika `$items->isEmpty() && $items->total() > 0` tampilkan `<x-empty-state title="Halaman ini kosong.">` + tautan "Kembali ke halaman 1" (`$items->url(1)`).

- [ ] **Step 1: Test yang gagal**
  - Web: `test_index_defaults_to_pending_with_counts`, `test_all_tab_and_search`, `test_index_past_last_page_shows_back_link`, `test_show_displays_images_and_architect`, `test_approve_from_web` (status, flash, event 1×), `test_reject_without_reason_reopens_modal` (tanpa alasan → `assertSessionHasErrors('reason')`; GET ulang halaman show dengan error di sesi → modal tolak dirender terbuka, assert sama seperti `VerificationWebTest::test_reject_without_reason_reopens_modal`), `test_deciding_non_pending_shows_error` (`assertSessionHasErrors('status')`), `test_guest_redirected_to_login`, `test_client_and_architect_get_403` (index, show, approve, reject), `test_sidebar_marks_moderation_active` (GET `/admin/portofolio` → `assertSee('href="'.route('admin-dashboard.portfolios.index').'" class="admin-nav__link is-active" aria-current="page"', false)`).
  - API: `test_index_paginates_and_filters`, `test_show_includes_images_and_architect`, `test_approve_and_reject`, `test_reject_without_reason_422`, `test_non_pending_422_with_status_error`, `test_401_without_token`, `test_403_for_client_and_architect`, `test_list_has_no_n_plus_one` (`Model::preventLazyLoading()` seperti `VerificationApiTest`).
  - `VerificationWebTest::test_index_past_last_page_shows_back_link` dan `UserManagementWebTest::test_index_past_last_page_shows_back_link`: `?page=99` → `assertSee('Halaman ini kosong.')`, `assertDontSee` pesan empty state lama.
  - `PanelLayoutTest::test_admin_sidebar_marks_active_menu_and_team_slots`: ganti `route('admin.portfolios')` → `route('admin-dashboard.portfolios.index')`.
- [ ] **Step 2:** `php artisan test --filter="PortfolioReview|PanelLayoutTest|VerificationWebTest|UserManagementWebTest"` → FAIL.
- [ ] **Step 3:** Implementasikan. `grep -rn "admin.portfolios\b\|admin-dashboard::portofolio" app tests docs` → kosong (kecuali catatan sejarah di `docs/plans`/`docs/audit.md`).
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `RoleAccessTest` yang memakai `/admin/portofolio`). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README AdminDashboard: rute baru, FR-14 → "Selesai" + dua berkas test. `docs/testing/AdminDashboard.md` baris `AD-01`…`AD-09` (antrean menunggu, cari, setujui, tolak + alasan, tolak tanpa alasan, putus non-pending, tamu → login, klien/arsitek 403, API 401) + baris `Menunggu cek manual` 360 px.
- [ ] **Step 6: Commit:** `[AdminDashboard] moderasi portofolio web dan API (FR-14), halaman paginasi kosong`

---

### Task 10: [Architect] + [Portfolio] Profil publik arsitek dan detail portofolio (FR-15)

**Files:**
- Create (Architect): `Contracts/PublicProfileSlots.php`, `Support/PublicProfileSlotRegistry.php`, `Services/PublicArchitectService.php`, `Http/Controllers/Web/PublicProfileController.php`, `Http/Controllers/Api/PublicProfileController.php`, `Http/Resources/PublicArchitectResource.php`, `resources/views/public/{index,show}.blade.php`, `resources/views/components/architect-card.blade.php`, `docs/testing/Architect.md`
- Create (Portfolio): `Services/PublicPortfolioService.php`, `Http/Controllers/Web/PublicPortfolioController.php`, `Http/Resources/PublicPortfolioResource.php`, `resources/views/public/show.blade.php`, `resources/views/components/portfolio-card.blade.php`
- Modify: `app/Modules/Architect/ArchitectServiceProvider.php` (`register()`: singleton `PublicProfileSlots::class` → `PublicProfileSlotRegistry::class`), `app/Modules/Architect/routes/{web,api}.php`, `app/Modules/Portfolio/routes/web.php`, README Architect & Portfolio
- Test: `tests/Feature/Architect/PublicProfileWebTest.php`, `tests/Feature/Architect/PublicProfileApiTest.php`, `tests/Feature/Architect/PublicProfileSlotsTest.php`, `tests/Feature/Portfolio/PublicPortfolioWebTest.php`, `tests/Feature/Architect/fixtures/slot-probe.blade.php`, `tests/Feature/Architect/ProfileWebTest.php` (assert menu)

**Interfaces:**
- `interface PublicProfileSlots` dengan konstanta `LAYANAN_HARGA = 'layanan-harga'`, `ULASAN = 'ulasan'`, `PROFIL_AKSI = 'profil-aksi'`, `KARTU_HARGA = 'kartu-harga'`; `register(string $slot, string $view): void`; `viewsFor(string $slot): list<string>`. View slot menerima variabel `$profile` (`ArchitectProfile`). Contoh pakai (untuk README/PANDUAN): di `CatalogServiceProvider::boot()` → `$this->app->make(PublicProfileSlots::class)->register(PublicProfileSlots::LAYANAN_HARGA, 'catalog::partials.architect-services');`.
- `PublicArchitectService`:
  - `paginate(): LengthAwarePaginator` — `ArchitectProfile::publiclyVisible()->with(['user', 'latestApprovedPortfolio.coverImage'])->withCount(['portfolios as approved_portfolios_count' => approved])`, urut `approved_portfolios_count` desc lalu nama user asc (`orderBy(User::select('name')->whereColumn('users.id', 'architect_profiles.user_id'))`), `public_profile.per_page`, `withQueryString()`.
  - `findVisible(int $id): ArchitectProfile` — `publiclyVisible()->findOrFail($id)` lalu `loadForDisplay`.
  - `loadForDisplay(ArchitectProfile $profile): ArchitectProfile` — muat `user`, `approvedPortfolios.images`, `approvedPortfolios` dengan `withCount('images')`.
  - `buildingTypes(ArchitectProfile $profile): list<BuildingType>` — unik dari `approvedPortfolios` (sudah dimuat), urut deklarasi enum.
- `PublicPortfolioService`: `findVisible(int $id): Portfolio` (`Portfolio::publiclyVisible()->with(['images', 'architectProfile.user'])->findOrFail($id)`); `otherWorks(Portfolio $portfolio, int $limit): Collection<int, Portfolio>` (approved milik arsitek yang sama selain dirinya, terbaru, `with('coverImage')`, `withCount('images')`).
- Web `architect.public.index` (view `architect::public.index`, layout `shared::layouts.public`, mengikuti P1): judul "Arsitek Terverifikasi", subjudul "Semua arsitek di bawah ini sudah diperiksa oleh tim Teman Arsitek. Pilih salah satu untuk melihat profil dan karyanya.", jumlah "`{n} arsitek`", grid `<x-architect::architect-card :profile="$p" />`, `<x-pagination>`, empty state "Belum ada arsitek terverifikasi.", halaman di luar jangkauan seperti Task 9.
- Komponen `architect::components.architect-card` (prop `profile`): sampul dari `latestApprovedPortfolio->coverImage` atau placeholder netral + "Belum ada portofolio"; avatar + nama + badge "Terverifikasi"; keahlian (dipotong 2 baris via CSS); "`{kota} · {n} tahun`"; "`{n} karya`"; slot `kartu-harga` (render semua view terdaftar); seluruh kartu tautan ke `architect.public.show` ("Lihat profil →").
- Web `architect.public.show` (view `architect::public.show`, mengikuti P2/R4 dan `docs/ui-profil-arsitek.md`): breadcrumb "Beranda / Arsitek / {nama}"; header (foto besar, nama, badge, keahlian, kota); galeri sorotan `scroll-snap` dari gambar portofolio approved; "Tentang Arsitek" (bio); "Info Singkat" (Keahlian, Kota domisili, Pengalaman `{n} tahun`, Jenis bangunan = `buildingTypes` dipisah koma atau "—", Bergabung sejak `M Y`, Jumlah karya `{n} portofolio`); slot `layanan-harga`; "Portofolio ({n} karya)" berisi `<x-portfolio::portfolio-card>` (tautan `portfolio.public.show`) atau empty state "Arsitek ini belum menambahkan portofolio."; slot `ulasan`; kolom kanan sticky: ringkasan + "Kontak" (telepon jika `auth()->check()`, selain itu tautan "Masuk untuk melihat kontak" → `login`) + slot `profil-aksi` (kosong → `<button class="btn btn-primary btn-block" disabled>Segera hadir</button>`). Variabel `$isPreview` (default false): bila true tampilkan banner atas: profil belum publik → "Pratinjau: profil kamu belum tampil ke publik (status: {label}). Hanya portofolio yang disetujui yang akan tampil."; sudah publik → "Ini tampilan profil kamu untuk pengunjung.".
- Web `architect.public.preview`: render `architect::public.show` untuk profil milik sendiri (`loadForDisplay`, tanpa syarat publik), `isPreview = true`.
- Web `portfolio.public.show` (view `portfolio::public.show`, mengikuti P3): breadcrumb "Beranda / Arsitek / {nama arsitek} / {judul}"; galeri semua gambar (urut `sort_order`, caption di bawah, `alt` = caption atau judul); judul, "Tentang karya ini" (deskripsi), "Ringkasan" (Jenis bangunan, Tahun, Lokasi, Jumlah foto); kartu "Dikerjakan oleh" + "Lihat profil arsitek"; "Karya lain dari {nama}" (`otherWorks`, `public_profile.other_works_limit`).
- Komponen `portfolio::components.portfolio-card` (prop `portfolio`): sampul lazy 4:3, tahun, judul, "`{jenis} · {lokasi} · {n} foto`", "Lihat detail →".
- `PublicArchitectResource` (tanpa `phone`): `id`, `name`, `photo_url`, `specialization`, `city`, `experience_years`, `bio`, `joined_at` (ISO), `approved_portfolios_count` (`whenCounted`), `cover_url`, `building_types` (label, hanya saat `approvedPortfolios` dimuat), `portfolios` (`whenLoaded('approvedPortfolios')` → `PublicPortfolioResource`). `PublicPortfolioResource`: `id`, `title`, `description`, `building_type`, `building_type_label`, `year`, `location`, `cover_url`, `images` (`PortfolioImageResource`, whenLoaded). Tanpa `status`, `rejection_reason`, `reviewed_*`.

- [ ] **Step 1: Test yang gagal**
  - `PublicProfileWebTest`:
    - `test_index_lists_only_publicly_visible_architects`: verified+active (dengan 2 portofolio approved + 1 pending), verified+inactive, pending → hanya nama pertama tampil, "2 karya".
    - `test_index_orders_by_approved_count_then_name`.
    - `test_index_past_last_page_shows_back_link`.
    - `test_show_displays_profile_and_only_approved_portfolios`: judul approved tampil; judul pending & rejected tidak; jenis bangunan unik tampil.
    - `test_show_returns_404_for_pending_draft_rejected_or_inactive` (4 kasus).
    - `test_show_returns_404_after_architect_deactivated`: tampil 200, lalu `UserAccountService::changeStatus(..., Inactive)` → 404; juga `/portofolio/{id}` miliknya → 404.
    - `test_phone_hidden_for_guest_and_shown_for_logged_in`: tamu → `assertDontSee($profile->phone)`, `assertSee('Masuk untuk melihat kontak')`; klien → `assertSee($profile->phone)`.
    - `test_action_slot_shows_coming_soon_when_empty`: `assertSee('Segera hadir')`.
    - `test_preview_shows_banner_for_unverified_owner`: arsitek draft dengan 1 portofolio approved + 1 pending → GET `/arsitek/halaman-publik` 200, banner "Pratinjau: profil kamu belum tampil ke publik (status: Draf)", judul approved tampil, pending tidak.
    - `test_preview_requires_architect`: tamu → redirect login; klien → 403.
    - `test_index_and_show_have_no_n_plus_one` (`Model::preventLazyLoading()`).
  - `PublicProfileSlotsTest`: `View::addNamespace('slot-test', base_path('tests/Feature/Architect/fixtures'))`; `app(PublicProfileSlots::class)->register(PublicProfileSlots::LAYANAN_HARGA, 'slot-test::slot-probe')` (fixture mencetak `SLOT-PROBE {{ $profile->id }}`) → GET profil publik `assertSee('SLOT-PROBE '.$profile->id)`; registrasi di `PROFIL_AKSI` → tombol "Segera hadir" tidak tampil; `viewsFor('tidak-ada') === []`.
  - `PublicProfileApiTest`: `test_index_public_without_token` (200, `meta.total`, tanpa kunci `phone` di `data.0`), `test_show_includes_only_approved_portfolios`, `test_show_404_for_non_visible` (`message === 'Data tidak ditemukan.'`), `test_no_rejection_reason_leaks` (`assertJsonMissingPath('data.portfolios.0.rejection_reason')`).
  - `PublicPortfolioWebTest`: `test_shows_approved_portfolio_of_visible_architect` (judul, caption, "Karya lain dari"), `test_other_works_limited_to_config` (6 approved lain → 4 tampil), `test_404_for_pending_or_rejected`, `test_404_when_architect_not_visible`.
  - `ProfileWebTest`: test menu arsitek kini `assertSee(route('architect.public.preview'))` dan `assertDontSee('Segera hadir')`.
- [ ] **Step 2:** `php artisan test --filter="PublicProfile|PublicPortfolio|ProfileWebTest"` → FAIL.
- [ ] **Step 3:** Implementasikan. Rute: daftarkan `/arsitek/halaman-publik` **sebelum** `/arsitek/{architectProfile}` dan tetap pakai `whereNumber`.
- [ ] **Step 4:** `php artisan route:list --path=arsitek` → tidak ada bentrok (`/arsitek/profil`, `/arsitek/portofolio`, `/arsitek/halaman-publik`, `/arsitek/{architectProfile}`). `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Architect: rute publik, kontrak `PublicProfileSlots` (cara daftar + daftar slot), FR-15 → "Selesai" + berkas test. README Portfolio: rute `portfolio.public.show`, `PublicPortfolioService`. `docs/testing/Architect.md` baris `AR-01`…`AR-09` (daftar publik hanya terverifikasi+aktif, profil menampilkan hanya portofolio disetujui, 404 untuk non-terverifikasi, 404 setelah dinonaktifkan, kontak tersembunyi untuk tamu, kontak tampil setelah masuk, pratinjau milik sendiri, pratinjau oleh klien 403, API publik tanpa telepon) + baris `PF-16`…`PF-18` di `docs/testing/Portfolio.md` (detail portofolio publik, 404 pending, 404 arsitek nonaktif) + baris `Menunggu cek manual` (360 px, waktu muat ≤ 3 detik dengan data seeder — NFR-03).
- [ ] **Step 6: Commit** (dua commit):
  - `[Architect] profil publik arsitek, pratinjau, API publik, dan kontrak slot PublicProfileSlots (FR-15)`
  - `[Portfolio] halaman detail portofolio publik dan komponen kartu portofolio`

---

### Task 11: [AdminDashboard] Dashboard statistik dan antrean (FR-16)

**Files:**
- Create: `app/Modules/AdminDashboard/Services/{DashboardService,DashboardQueueItem}.php`, `app/Modules/AdminDashboard/Http/Controllers/{Web,Api}/DashboardController.php`
- Modify: `app/Modules/Auth/Services/UserAccountService.php` (`registrationsPerMonth`), `app/Modules/AdminDashboard/routes/{web,api}.php` (`admin.dashboard` → controller), `app/Modules/AdminDashboard/resources/views/dashboard.blade.php` (ditulis ulang), README AdminDashboard & Auth, `docs/testing/AdminDashboard.md`
- Test: `tests/Feature/AdminDashboard/DashboardWebTest.php`, `tests/Feature/AdminDashboard/DashboardApiTest.php`, `tests/Feature/Auth/UserAccountServiceTest.php` (baru jika belum ada)

**Interfaces:**
- `UserAccountService::registrationsPerMonth(int $months): array<string, int>` — kunci `'Y-m'` dari bulan tertua ke bulan berjalan, tepat `$months` entri (bulan tanpa pendaftar = 0); ambil `created_at >= now()->startOfMonth()->subMonths($months - 1)` lalu kelompokkan di PHP (portabel SQLite/MySQL).
- `final class DashboardQueueItem` (readonly): `int $id`, `string $type` (`'architect'|'portfolio'`), `string $typeLabel` ("Verifikasi arsitek" / "Portofolio: {judul}"), `string $name`, `?string $city`, `?string $photoUrl`, `CarbonInterface $submittedAt`, `string $url` (`admin.architects.show` / `admin-dashboard.portfolios.show`).
- `DashboardService` (konstruktor: `UserAccountService`, `VerificationService`, `PortfolioReviewService`): `summary(): array{users: array<string,int>, architects: array<string,int>, portfolios: array<string,int>, registrations: array<string,int>, queue: list<DashboardQueueItem>}` — `users` = `countByRole(null)`, `architects` = `countByStatus(null)`, `portfolios` = `PortfolioReviewService::countByStatus(null)`, `registrations` = `registrationsPerMonth(config('teman_arsitek.admin_dashboard.registration_months'))`, `queue` = gabungan `oldestPending($limit)` keduanya, urut `submittedAt` asc, ambil `$limit` (`admin_dashboard.queue_limit`).
- View `admin-dashboard::dashboard` (mengikuti D1): subjudul "Ringkasan kondisi platform hari ini"; 4 kartu: "Total pengguna" (`users.all`, rincian "Klien {c} · Arsitek {a} · Admin {d}"), "Arsitek terverifikasi" ("Tampil di katalog publik", tautan `admin.architects?status=verified`), "Arsitek menunggu verifikasi" ("Perlu ditinjau", tautan `admin.architects`), "Portofolio menunggu tinjauan" ("Disetujui {x} · Ditolak {y}", tautan `admin-dashboard.portfolios.index`); "Pendaftaran pengguna — 6 bulan terakhir" sebagai grafik batang CSS (`style="--value: {persen}"`, label bulan `translatedFormat('M')`, angka tampil di atas batang) + `<table class="sr-only">` berisi data yang sama; "Arsitek per status" (4 baris, label `VerificationStatus::shortLabel()`); "Antrean verifikasi terbaru" (tabel `data-table`: Diajukan oleh, Jenis, Tanggal, Status "Menunggu", tombol "Tinjau"; empty state "Tidak ada antrean. Semua pengajuan sudah ditinjau."); catatan kecil "Semua angka dihitung langsung dari data.".
- API `GET /api/v1/admin-dashboard/stats` → `{"message": "OK", "data": {"users": {...}, "architects": {...}, "portfolios": {...}, "registrations": [{"month": "2026-07", "total": 4}, ...], "queue": [{"type", "type_label", "name", "submitted_at", "id"}]}}`.

- [ ] **Step 1: Test yang gagal**
  - `UserAccountServiceTest::test_registrations_per_month_fills_empty_months`: `$this->travelTo(Carbon::parse('2026-12-15'))`; user `created_at` 2026-07-10 (2), 2026-12-01 (1), 2026-05-30 (1, di luar jendela) → `registrationsPerMonth(6) === ['2026-07' => 2, '2026-08' => 0, '2026-09' => 0, '2026-10' => 0, '2026-11' => 0, '2026-12' => 1]`.
  - `DashboardWebTest::test_numbers_match_database`: buat data campuran (klien 3, arsitek berbagai status 4, admin 1; portofolio pending 2, approved 3, rejected 1) → `assertSeeInOrder` angka kartu sesuai `User::count()`, `ArchitectProfile::where(...)->count()`, `Portfolio::where(...)->count()`; rincian "Klien 3 · Arsitek 4 · Admin 1".
  - `test_queue_mixes_architects_and_portfolios_oldest_first_and_limited`: 4 arsitek pending + 4 portofolio pending dengan `submitted_at` berselang → 6 item tampil, urutan tertua dulu (`assertSeeInOrder` nama/judul), item ke-7 & 8 tidak tampil, tautan "Tinjau" mengarah ke rute yang benar.
  - `test_empty_queue_shows_friendly_state`.
  - `test_guest_redirected_and_non_admin_403`.
  - `DashboardApiTest::test_stats_match_database` (`data.users.all`, `data.portfolios.pending`, `count(data.registrations) === 6`, `data.queue.0.type`), `test_401_without_token`, `test_403_for_client_and_architect`.
  - `PanelLayoutTest::test_admin_dashboard_still_renders_in_new_layout` tetap lulus.
- [ ] **Step 2:** `php artisan test --filter="Dashboard|UserAccountServiceTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README AdminDashboard: FR-16 → "Selesai" + berkas test; catat `DashboardService` memakai service `Auth`, `Architect`, `Portfolio` (baca saja). `docs/testing/AdminDashboard.md` baris `AD-10`…`AD-14` (angka kartu = data DB, grafik 6 bulan, antrean tertua dulu & dibatasi, tamu → login / non-admin 403, API stats).
- [ ] **Step 6: Commit:** `[AdminDashboard] dashboard statistik, grafik pendaftaran, dan antrean verifikasi (FR-16)`

---

### Task 12: [Portfolio] Seeder demo, dokumentasi tim, dan verifikasi akhir

**Files:**
- Create: `app/Modules/Portfolio/database/seeders/PortfolioSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php` (urutan: `AuthSeeder`, `ArchitectProfileSeeder`, `PortfolioSeeder` — posisi Catalog dibiarkan untuk Sandro, sesuai §3a), `docs/PANDUAN-TIM.md`, `docs/MODULES.md`, `docs/decisions.md` (K-13 = tabel Keputusan perencana; K-07 "Catatan untuk tim": slot `architect.portfolios`/`architect.public-preview` sudah diganti `portfolio.index`/`architect.public.preview`; K-09 status "Dijalankan"), `docs/TemanArsitek.postman_collection.json` (folder "Portfolio v1", "Admin Dashboard v1", "Architect publik v1"), `app/Modules/Portfolio/README.md`
- Test: `tests/Feature/Auth/SeederTest.php`, `tests/Feature/Portfolio/PortfolioSeederTest.php`

**Interfaces:**
- `PortfolioSeeder`: memakai akun demo dari `AuthSeeder` saja (tidak membuat akun). Per email, dalam `DB::transaction`, **hanya jika arsitek belum punya portofolio** (idempoten):
  - `arsitek@temanarsitek.test`: 3 approved (mis. "Rumah Tropis Antapani" — Rumah tinggal, 2025, Antapani, Bandung; "Renovasi Rumah Cigadung" — Renovasi, 2023; "Kafe Teras Kopi" — Komersial, 2022, Buah Batu, Bandung), 1 pending ("Rumah Dua Lantai Cicaheum", 2026), 1 rejected (alasan "Foto kurang jelas dan beberapa gambar buram. Mohon unggah ulang dengan resolusi lebih tinggi.").
  - `arsitek1@temanarsitek.test`: 2 approved.
  - `arsitek2@temanarsitek.test` (profil pending): 1 pending.
  - Tiap portofolio 2–4 gambar `DemoPng::gradient(640, 480, $seed)` disimpan ke `uploads.portfolio_image_dir`, caption pertama "Fasad depan". `reviewed_by` = admin demo untuk yang diputuskan.
- PANDUAN-TIM: header "Terakhir diperbarui: Iterasi 3 (2026-12-03)"; bagian "Setelah PR iterasi 3 di-merge" (`git merge origin/main`, `composer dump-autoload`, `php artisan migrate` lokal, `php artisan db:seed` aman diulang); akun demo + portofolionya; §2.b ganti contoh query manual dengan `ArchitectProfile::publiclyVisible()`; enum baru `PortfolioStatus`, `BuildingType`; §2.d FK ke portofolio (tidak dipakai Booking, K-04); §2.e ganti rencana `@push` dengan kontrak `PublicProfileSlots` + contoh registrasi + daftar slot; komponen `<x-architect::architect-card>`, `<x-portfolio::portfolio-card>`, `shared::layouts.public`; event yang tersedia (`ArchitectVerified/Rejected`, `PortfolioApproved/Rejected`); hapus catatan kolom lama `users` (K-09 selesai); catatan php.ini XAMPP: `upload_max_filesize ≥ 5M`, `post_max_size ≥ 55M`; tabel rute baru.
- MODULES.md: baris Portfolio (prefiks web `/arsitek/portofolio`, `/portofolio`; API `/api/v1/portfolio`), Architect (+ `/arsitek` publik, `/api/v1/architect`), AdminDashboard (+ `/api/v1/admin-dashboard`); entri psr-4 Portfolio; urutan seeder kini memuat `PortfolioSeeder`.

- [ ] **Step 1: Test yang gagal**
  - `PortfolioSeederTest::test_seeds_demo_portfolios_for_standard_architect`: jalankan `AuthSeeder`, `ArchitectProfileSeeder`, `PortfolioSeeder` → `arsitek@` punya 3 approved, 1 pending, 1 rejected dengan alasan; setiap portofolio ≥ 2 gambar dan berkasnya ada di disk (`Storage::fake('public')`).
  - `test_seeder_is_idempotent`: jalankan dua kali → jumlah `Portfolio` dan `PortfolioImage` sama.
  - `test_standard_architect_is_publicly_visible_with_portfolios`: GET `/arsitek/{id arsitek@}` → 200, judul "Rumah Tropis Antapani" tampil, "Rumah Dua Lantai Cicaheum" tidak.
  - `SeederTest::test_database_seeder_seeds_portfolios`: `$this->seed()` → `Portfolio::count() === 8` (5 + 2 + 1), `Portfolio::where('status', 'approved')->count() === 5`.
- [ ] **Step 2:** `php artisan test --filter="PortfolioSeederTest|SeederTest"` → FAIL.
- [ ] **Step 3:** Implementasikan seeder dan `DatabaseSeeder`, `composer dump-autoload`.
- [ ] **Step 4:** Perbarui dokumen (PANDUAN-TIM, MODULES, decisions K-13/K-07/K-09, Postman, README Portfolio bagian seeder).
- [ ] **Step 5: Verifikasi akhir**
  - Cek `.env`: `DB_HOST=127.0.0.1`, `DB_DATABASE=teman_arsitek_samuel`. Jika tidak cocok atau MySQL mati → berhenti dan laporkan.
  - `php artisan migrate:fresh --seed` (hanya DB lokal itu) → sukses; `php artisan migrate:status` → semua `Ran`, termasuk 3 migrasi baru.
  - `php artisan storage:link` (abaikan "already exists").
  - `php artisan test` → semua lulus, jumlah ≥ 186 + test baru, 0 gagal.
  - `./vendor/bin/pint --test` → PASS.
  - `composer dump-autoload -o` → tanpa peringatan psr-4.
  - `php artisan route:cache && php artisan route:list --except-vendor && php artisan route:clear` → memuat semua rute di Global Constraints.
  - `php artisan view:cache && php artisan view:clear` → sukses.
  - `grep -rn "admin.portfolios\b\|architect.portfolios\|architect.public-preview" app tests docs/PANDUAN-TIM.md docs/MODULES.md` → kosong.
  - Tulis daftar cek manual untuk Samuel di deskripsi PR (bukan berkas baru): halaman `/arsitek`, `/arsitek/{id}`, `/portofolio/{id}`, `/arsitek/portofolio` (+ tambah/ubah), `/arsitek/halaman-publik`, `/admin/dashboard`, `/admin/portofolio` (+ tinjau) di desktop dan lebar 360 px; setelah dicek, Samuel mengubah baris `Menunggu cek manual` menjadi `Lulus`.
- [ ] **Step 6: Commit:** `[Portfolio] seeder portofolio demo, panduan tim iterasi 3, dan K-13`

---

## Catatan untuk PR `samuel → main`

- Menyentuh `Shared` (Task 2 layout publik, menu arsitek, `DemoPng`; Task 9 sidebar admin) → wajib review Samuel, Sandro, Azra.
- Migrasi K-09 menghapus kolom `users`: sebelum `php artisan migrate` di DB bersama, cek kolom itu tidak berisi data penting (K-09.3).
- Sandro: profil publik siap diisi lewat `PublicProfileSlots` (slot `layanan-harga`, `ulasan`, `profil-aksi`, `kartu-harga`), dan `<x-architect::architect-card>` bisa dipakai di hasil pencarian. Azra: event `ArchitectVerified`, `PortfolioApproved` tersedia; pesanan merujuk `architect_profiles.id` dan memakai `ArchitectProfile::publiclyVisible()`.
