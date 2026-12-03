# Audit Repo Teman Arsitek — Fase A

Tanggal audit: 2026-12-03 · Auditor: Claude Code (atas permintaan Samuel) · Branch: `main` (commit `42be15a`)
Sifat: **hanya membaca**. Tidak ada kode, migrasi, atau database yang diubah.

## 0. Ringkasan kondisi

| Hal | Nilai |
|---|---|
| PHP | 8.2.12 (CLI, XAMPP Windows) |
| Laravel | 12.41.1 (`laravel/framework ^12.0`), `laravel/sanctum ^4.0` (terpasang tetapi **tidak dipakai**) |
| Struktur | Laravel standar (`app/Http`, `app/Models`, `app/Services`, ...). **Belum ada `app/Modules/`.** |
| Rute aplikasi | 37 (`php artisan route:list --except-vendor`) |
| Migrasi | 9 berkas di `database/migrations/` |
| Test | 21 berkas, **179 lulus (739 asersi)**, 0 gagal, durasi ±57 s |
| Pint | `pint --test` **GAGAL**: 7 berkas (1 migrasi lama + 6 view PHP lama) |
| Larastan | Tidak terpasang |
| `.env` | `DB_HOST=127.0.0.1`, `DB_DATABASE=teman_arsitek_samuel` (lokal), password kosong |
| Database test | `phpunit.xml`: SQLite `:memory:`; tidak ada `.env.testing` |
| MySQL saat audit | Tidak berjalan (`migrate:status` gagal konek) — status migrasi di DB lokal tidak bisa dibaca |

**Dokumen TA yang dibaca**:
- Samuel: `docs/ta/TA_Samuel_Akun-Arsitek-Portofolio-Admin.pdf`
- Sandro: `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf`; ERD dan skema relasi dibaca dari gambar di versi `.docx` milik Sandro (PDF tidak bisa dirender di mesin ini)
- Azra: `docs/ta/TA_Azra_Pemesanan-Pembayaran.pdf`; ERD dan diagram urutan dari versi `.docx`

**Prasyarat saat audit** (sudah diselesaikan di K-10, commit `ff72204`):
- Branch `samuel`, `azra`, `sandro` belum ada (lokal maupun `origin`). Hanya `main`.
- `CLAUDE.md` (versi baru) belum di-commit; `CODEOWNERS` ada di root (bukan `.github/`) dan masih berisi `@USERNAME_AZRA` / `@USERNAME_SANDRO`.

---

## A. Matriks status FR

Status: **Selesai** = kode + feature test (berhasil, validasi, 401, 403) ada; **Sebagian** = ada kode/tampilan tetapi belum lengkap; **Belum** = tidak ada kode yang berfungsi.

### A.1 Samuel (sumber: TA Samuel Tabel 3.7 + tabel use case)

| FR | Kebutuhan | Modul tujuan | Status | Bukti (kode · test) | Kekurangan |
|---|---|---|---|---|---|
| FR-01 | Registrasi nama, email unik, sandi, peran klien/arsitek | Auth | Selesai | `AuthService::register`, `RegisterRequest`, `Web/AuthController`, `Api/AuthController` · `Api/AuthApiTest`, `Web/WebAuthTest`, `Web/AuthPagesTest`, `Auth/AuthRequestValidationTest`, `Auth/AuthServiceTest` | — |
| FR-02 | Login email + sandi, menerbitkan token sesi | Auth | Selesai | `AuthService::attemptLogin/issueApiToken`, throttle `login` · `AuthApiTest`, `WebAuthTest` | Token diterbitkan di controller (`Api\AuthController::tokenResponse`); timing side channel untuk email tak dikenal (item tertunda iterasi 1) |
| FR-03 | Logout | Auth | Selesai | `revokeApiToken`, `Web/AuthController::logout` · `AuthApiTest`, `WebAuthTest` | Flash `status` setelah logout tidak tampil di beranda (halaman milik Sandro) |
| FR-04 | Pembatasan akses per peran (401/403) | Auth + Shared | Selesai | `EnsureUserHasRole`, `AuthenticateWithApiToken`, `EnsureAccountIsActive` · `Auth/RoleAccessTest`, `Admin/*Test`, `Architect/*Test` | Belum ada scope `ArchitectProfile::publiclyVisible()` (CLAUDE.md §3.8) |
| FR-05 | Arsitek melengkapi/ubah profil (nama, foto, bio, keahlian, kota, pengalaman, kontak) | Architect | Selesai | `ArchitectProfileService::update`, `UpdateArchitectProfileRequest`, `ArchitectProfilePolicy` · `Architect/ProfileWebTest`, `ProfileApiTest`, `ArchitectProfileSchemaTest` | "Ajukan" pada form tidak lengkap menyimpan isian tanpa flash "tersimpan" (item tertunda) |
| FR-06 | Arsitek mengajukan verifikasi | Architect | Selesai | `ArchitectProfileService::submit` · `ProfileWebTest`, `ProfileApiTest` | — |
| FR-07 | Admin: daftar arsitek + cari + filter status verifikasi | AdminDashboard | Selesai | `VerificationService::paginateForAdmin/countByStatus`, `ArchitectIndexRequest` · `Admin/VerificationWebTest`, `VerificationApiTest` | Halaman di luar jumlah halaman menampilkan "tidak ada arsitek menunggu" yang menyesatkan (item tertunda) |
| FR-08 | Admin setujui/tolak (alasan wajib) + log keputusan | AdminDashboard (service di Architect, lihat §B) | Selesai | `VerificationService::approve/reject` (transaksi + `lockForUpdate`), `RejectArchitectRequest`, tabel `verification_logs` · `VerificationWebTest`, `VerificationApiTest` | Belum memancarkan event `ArchitectVerified` / `ArchitectRejected` (CLAUDE.md §3.6) |
| FR-09 | Admin aktif/nonaktifkan akun | AdminDashboard (service di Auth) | Selesai | `UserAccountService::changeStatus`, `UserPolicy`, `ChangeUserStatusRequest` · `Admin/UserManagementWebTest`, `UserManagementApiTest` | — |
| FR-10 | Tambah portofolio (judul, deskripsi, jenis bangunan, tahun, lokasi, gambar) | Portfolio | Belum | Tabel `portfolios`/`portfolio_images` belum ada; menu "Portofolio Saya" = "Segera hadir" | Seluruhnya |
| FR-11 | Ubah portofolio milik sendiri | Portfolio | Belum | — | Seluruhnya |
| FR-12 | Hapus portofolio + gambarnya | Portfolio | Belum | — | Seluruhnya (termasuk hapus berkas fisik, NFR-07) |
| FR-13 | Daftar portofolio milik arsitek + status tinjauan | Portfolio | Belum | — | Seluruhnya |
| FR-14 | Admin meninjau, setujui/tolak portofolio | AdminDashboard | Belum | `admin/portofolio` hanya `Route::view` placeholder (`admin/portofolio.blade.php`) | Seluruhnya; event `PortfolioApproved/Rejected` |
| FR-15 | Profil publik arsitek terverifikasi + portofolio disetujui | Architect + Portfolio | Belum | Hanya scope `verified()`; menu "Lihat Halaman Publik" = "Segera hadir" | Halaman publik, scope `publiclyVisible()` (verified **dan** akun aktif) |
| FR-16 | Dashboard: jumlah pengguna per peran, arsitek per status, portofolio per status, antrean verifikasi | AdminDashboard | Sebagian | `admin.dashboard` = `Route::view` statis (`admin/dashboard.blade.php`, 14 baris); `countByRole`/`countByStatus` sudah ada di service · `Ui/PanelLayoutTest` (hanya render) | Statistik dan antrean belum ditampilkan; statistik portofolio menunggu FR-10 |

NFR yang relevan: NFR-01 (hash) ✓ cast `hashed`; NFR-02 (401/403) ✓; NFR-04 (JPG/PNG ≤ 5 MB) ✓ untuk foto profil; NFR-05 (Bahasa Indonesia) ✓; NFR-08 (modular) ✗ — itulah tujuan Fase C.

### A.2 Sandro (sumber: TA Sandro Tabel 3.4; penomoran FR sama dengan CLAUDE.md §1.1)

Catatan TA Sandro:
- Batasan masalah: "Sistem pembayaran, kontrak kerja, dan pengawasan konstruksi **tidak termasuk** ruang lingkup", tetapi use case UC-03 (pemesanan), UC-05 (pembayaran), UC-11, UC-15 tetap tercantum. Pemetaan UC→FR di Tabel 3.6 tidak cocok dengan Tabel 3.4 (mis. UC-03 → FR-07 yang sebenarnya "detail desain"). UC tersebut harus dianggap milik Azra.
- UC-01 alur A3: "Akun arsitek belum diverifikasi → pesan menunggu verifikasi" saat login. Ini **bertentangan** dengan perilaku sekarang (arsitek yang belum terverifikasi boleh login untuk melengkapi profil, FR-05/06 Samuel).
- UC-02: pencarian mensyaratkan klien **sudah login**; wireframe beranda menampilkan kartu desain untuk pengunjung.
- FR-12: arsitek mengelola "profil studio, **portofolio**, desain, layanan, rentang harga" → tumpang tindih dengan FR-05 dan FR-10–13 Samuel.
- Dasbor arsitek (Gambar 3.13): menu Ringkasan, Profil Studio, Portofolio, Desain Rumah, Layanan dan Harga, Permintaan Masuk.

| FR | Kebutuhan | Modul tujuan | Status | Bukti | Kekurangan |
|---|---|---|---|---|---|
| FR-01 | Auth | (dipenuhi `Auth` Samuel) | Selesai | lihat FR-01–04 Samuel | — |
| FR-02 | Pencarian kata kunci | Search | Belum | — | Seluruhnya |
| FR-03 | Filter lokasi kota/kabupaten | Search | Belum | — | Tabel `locations` belum ada; keputusan terbuka §7.3 |
| FR-04 | Filter kategori | Search | Belum | — | Tabel `categories` belum ada |
| FR-05 | Filter rentang harga | Search | Belum | — | — |
| FR-06 | Urutan termurah/termahal/terbaru | Search | Belum | — | — |
| FR-07 | Detail desain + galeri + rentang harga | Catalog | Belum | Hanya halaman statis `user/gallery`, `user/rumah`, `user/denah`, `user/desaininterior` (rute closure, tanpa data) | Model, tabel, controller |
| FR-08 | Layanan & rentang harga di profil arsitek | Catalog | Belum | — | Bergantung FR-15 Samuel |
| FR-09 | Favorit | Engagement | Belum | — | — |
| FR-10 | Klien mengajukan konsultasi | Consultation | Belum | — | Keputusan terbuka §7.1 |
| FR-11 | Ulasan & peringkat | Engagement | Belum | — | — |
| FR-12 | Arsitek kelola desain, layanan, harga | Catalog | Belum | Mockup tak berute `admin/paketjasa.blade.php` | — |
| FR-13 | Arsitek menanggapi + ubah status, bubble chat | Consultation | Belum | — | — |
| FR-14 | Admin: kategori, lokasi, moderasi ulasan (verifikasi arsitek oleh Samuel) | Catalog + Engagement | Belum (bagian verifikasi: Selesai di Samuel) | — | — |

### A.3 Azra (sumber: TA Azra Tabel 3; penomoran FR sama dengan CLAUDE.md §1.1)

Catatan TA Azra:
- Bab I.4 + Tabel 3 + use case + diagram urutan: **DP 50% → verifikasi admin → dana ditahan → proyek aktif → progres → arsitek tandai selesai → klien konfirmasi → pelunasan 50% → verifikasi admin → penyaluran dana → proyek selesai → (opsional) rating & ulasan**.
- Bab IV (backlog, sprint, evaluasi) justru menggambarkan **Tanya Singkat** (jawaban otomatis), **konsultasi berbayar**, **penawaran arsitek** sebagai dasar harga proyek, dan "tidak menerapkan satu skema pembayaran yang sama untuk seluruh jenis layanan". Bertentangan dengan Bab I–III (lihat D1, D2, D5).
- Rating & ulasan setelah proyek selesai muncul di diagram urutan Azra, padahal ulasan adalah FR-11 Sandro (`Engagement`).

| FR | Kebutuhan | Modul tujuan | Status | Bukti | Kekurangan |
|---|---|---|---|---|---|
| FR-01–FR-04 | Kirim pesanan, status pesanan, arsitek terima/tolak + alasan | Booking | Belum | Mockup tak berute `admin/manajemenpemesanan.blade.php`; form pesanan lama di `layout/detail_rumah.php` (mysqli, skema lama, tidak berfungsi) | Seluruhnya; keputusan §7.5 |
| FR-05, 06, 08, 09 | DP 50% + pelunasan 50% (bukti), verifikasi admin, penyaluran dana | Payment | Belum | Mockup tak berute `admin/manajemenpembayaran.blade.php` | Seluruhnya; keputusan §7.2 |
| FR-07 | Progres proyek | ProjectProgress | Belum | — | Seluruhnya |
| FR-10 | Ringkasan status pesanan/DP/progres/pelunasan | Booking | Belum | Mockup tak berute `admin/laporan.blade.php` (?) | Seluruhnya |

---

## B. Pemetaan file → modul tujuan

Legenda: ⚠ = isinya bercampur beberapa modul; 🗑 = kode lama/mati (tidak dirutekan, tidak dipakai).

### B.1 PHP aplikasi

| File | Modul tujuan | Catatan |
|---|---|---|
| `app/Enums/UserRole.php` | **Shared** | Wajib `App\Modules\Shared\Enums\UserRole` (CLAUDE.md §3.7) |
| `app/Enums/UserStatus.php` | Auth | `users.status` milik Auth |
| `app/Enums/VerificationStatus.php` | Architect | |
| `app/Enums/VerificationDecision.php` | Architect | Dipakai log verifikasi |
| `app/Exceptions/Auth/*.php` | Auth | |
| `app/Http/Controllers/Controller.php` | Shared | Base controller |
| `app/Http/Controllers/Api/AuthController.php`, `Web/AuthController.php` | Auth | |
| `app/Http/Controllers/Api/Architect/ProfileController.php`, `Web/Architect/ProfileController.php` | Architect | |
| `app/Http/Controllers/Api/Admin/ArchitectController.php`, `Web/Admin/ArchitectController.php` | AdminDashboard | Memanggil `VerificationService` |
| `app/Http/Controllers/Api/Admin/UserController.php`, `Web/Admin/UserController.php` | AdminDashboard | Memanggil `UserAccountService` |
| `app/Http/Middleware/EnsureUserHasRole.php` | **Shared** | Middleware peran bersama (`role:`) |
| `app/Http/Middleware/AuthenticateWithApiToken.php` | Auth | Alias `auth.token` dipakai semua modul |
| `app/Http/Middleware/EnsureAccountIsActive.php` | Auth | Dipasang di grup `web` global |
| `app/Http/Requests/Auth/*` | Auth | |
| `app/Http/Requests/Architect/UpdateArchitectProfileRequest.php` | Architect | |
| `app/Http/Requests/Admin/*` | AdminDashboard | |
| `app/Http/Resources/UserResource.php` | Auth | |
| `app/Http/Resources/ArchitectProfileResource.php`, `VerificationLogResource.php` | Architect | Dipakai juga oleh AdminDashboard |
| `app/Models/User.php` ⚠ | Auth | Relasi `architectProfile()` (Architect) + cast `skills`, `hourly_rate` untuk kolom lama yang tak terpakai |
| `app/Models/ArchitectProfile.php`, `VerificationLog.php` | Architect | |
| `app/Policies/ArchitectProfilePolicy.php` | Architect | |
| `app/Policies/UserPolicy.php` | Auth | Aturan target ganti status |
| `app/Services/AuthService.php` | Auth | |
| `app/Services/UserAccountService.php` | Auth | Menulis `users` → harus di pemilik tabel; dipanggil AdminDashboard |
| `app/Services/ArchitectProfileService.php` | Architect | |
| `app/Services/VerificationService.php` ⚠ | Architect | Menulis `architect_profiles` + `verification_logs` (keduanya tabel Architect); query daftar admin. Usulan: service di Architect, controller di AdminDashboard |
| `app/Support/LikePattern.php` | Shared | Helper |
| `app/Providers/AppServiceProvider.php` ⚠ | Shared (locale) + Auth (rate limiter `login`/`register`) | |
| `bootstrap/app.php` ⚠ | Shared | Alias middleware + render exception JSON berbahasa Indonesia untuk semua modul; tetap di tempat |
| `config/teman_arsitek.php` ⚠ | Shared | Berisi kunci auth, admin, architect, uploads; modul lain akan menambah kunci |
| `routes/web.php` ⚠ | Auth + Architect + AdminDashboard + halaman publik Sandro (`home`, `gallery`, `rumah`, `desaininterior`, `denah`, `tentangkami`) | |
| `routes/api.php` ⚠ | Auth + Architect + AdminDashboard | `api/admin/ping` = endpoint debug |
| `routes/console.php` | Shared | Bawaan |

### B.2 Database

| File | Modul tujuan | Catatan |
|---|---|---|
| `migrations/0001_01_01_000000_create_users_table.php` ⚠ | Auth | Juga membuat `password_reset_tokens` dan `sessions` (tabel bawaan bersama). Tidak dipecah (nama migrasi sudah tercatat di DB) |
| `migrations/0001_01_01_000001_create_cache_table.php` | Bersama (bawaan) | `cache`, `cache_locks` |
| `migrations/0001_01_01_000002_create_jobs_table.php` | Bersama (bawaan) | `jobs`, `job_batches`, `failed_jobs` |
| `migrations/0001_01_02_add_profile_fields_to_users.php` 🗑⚠ | Auth | Warisan kode lama: kolom `role` (default `pelanggan`), `phone`, `address`, `skills`, `portfolio`, `hourly_rate`, `experience_years`, `certifications`, `bio`, `api_token`. Hanya `role` dan `api_token` yang dipakai. Nama file tidak standar, gagal Pint |
| `migrations/2025_12_16_065209_create_personal_access_tokens_table.php` | Auth | Tabel Sanctum, **tidak dipakai** |
| `migrations/2026_11_24_000001_normalize_user_roles_and_add_status.php` | Auth | |
| `migrations/2026_12_03_00000{1,2,3}_*.php` | Architect | `architect_profiles`, `verification_logs`, backfill |
| `factories/UserFactory.php` | Auth | |
| `factories/ArchitectProfileFactory.php`, `VerificationLogFactory.php` | Architect | |
| `seeders/AdminUserSeeder.php` | Auth | |
| `seeders/DatabaseSeeder.php` ⚠ | Shared (orkestrasi) + Auth (akun demo dibuat langsung di sini) | |
| `seeders/ArchitectProfileSeeder.php` | Architect | |

### B.3 View

| File | Modul tujuan | Catatan |
|---|---|---|
| `auth/login`, `auth/register`, `partials/auth-nav` | Auth | |
| `architect/profile`, `architect/partials/verification-steps` | Architect | |
| `admin/architects/*`, `admin/users/index`, `admin/partials/reject-form`, `admin/dashboard` | AdminDashboard | |
| `admin/portofolio` | AdminDashboard (placeholder FR-14) | |
| `layouts/{app,admin,architect,auth}`, `partials/{admin-sidebar,panel-head}`, `components/*`, `errors/*` | Shared | ⚠ `admin-sidebar` dan `layouts/architect` memuat menu modul tim (slot "Segera hadir") |
| `user/home`, `user/gallery`, `user/rumah`, `user/denah`, `user/desaininterior` | Catalog/Search (Sandro) | Halaman statis tanpa data |
| `user/tentangkami` | Shared (?) | Halaman statis |
| `welcome.blade.php` 🗑 | — | Bawaan Laravel, tak dirutekan |
| `layout/*.php` (8 berkas) + `layout/index.blade.php` 🗑⚠ | Catalog (galeri/rumah/denah), Booking (form pesanan di `detail_rumah.php`) | **PHP mentah + `mysqli`** ke skema lama (`project`, `orderan`, `users.username`); `include 'config.php'` yang tidak ada; gagal Pint |
| `admin/manajemenuser`, `admin/manajemenArsitek` 🗑 | AdminDashboard | Digantikan `admin/users`, `admin/architects`; hapus perlu persetujuan Samuel |
| `admin/manajemenpemesanan` 🗑 | Booking | Mockup statis |
| `admin/manajemenpembayaran` 🗑 | Payment | Mockup statis |
| `admin/paketjasa` 🗑 | Catalog | Mockup statis |
| `admin/laporan` 🗑 | AdminDashboard/Booking (belum jelas) | Mockup statis |
| `arsitek/dashboard`, `arsitek/arsitek` 🗑 | Architect | Tak dirutekan |

Aset publik: `public/style/{panel,auth}.css`, `public/js/panel.js` → Shared; `public/style/{style,gallery,Rumah,Denah,di,tk,styleArs,detail_*}.css`, `public/assests/`, `public/video/` → halaman publik Sandro. Aset di `public/` tidak dipindah (URL harus tetap).

### B.4 Test

| File | Modul tujuan | Catatan |
|---|---|---|
| `Feature/Api/AuthApiTest`, `Feature/Web/WebAuthTest`, `Feature/Web/AuthPagesTest`, `Feature/Auth/*` | Auth | `Auth/SeederTest` ⚠ juga menguji seeder profil arsitek |
| `Feature/Architect/*` | Architect | |
| `Feature/Admin/*` | AdminDashboard | |
| `Feature/Ui/PanelLayoutTest` | Shared | Komponen bersama + sidebar admin |
| `Feature/FinalReviewFixesTest` ⚠ | Shared + Auth | CSS layout, pesan JSON Indonesia, throttle, 404/419 |
| `Feature/ExampleTest`, `Unit/ExampleTest` | Shared | Bawaan |
| `Unit/Enums/UserRoleTest` | Shared | |
| `Unit/Enums/VerificationStatusTest` | Architect | |

---

## C. Masalah clean code dan keamanan

Prioritas: **T** = tinggi, **S** = sedang, **R** = rendah.

| # | Prio | Masalah | Lokasi | Usulan |
|---|---|---|---|---|
| C1 | T | Folder proyek berada di `C:\xampp\htdocs` tanpa `.htaccess` di root. Jika Apache XAMPP aktif, root proyek dapat diakses lewat `http://localhost/TemanArsitek/...`, termasuk `.env` dan berkas PHP mentah di `resources/views/layout/`. (Tidak diuji lewat HTTP; ini temuan konfigurasi.) | root repo | Jalankan lewat `php artisan serve` atau vhost ke `public/`; atau tambah `.htaccess` root yang menolak semua akses. Penting saat demo di jaringan kampus |
| C2 | T | Kode mati PHP mentah dengan `mysqli`, kueri ke skema lama, `include 'config.php'` yang tidak ada; `detail_rumah.php` membuat user tanpa sandi dengan peran `'user'` | `resources/views/layout/*.php` | Hapus (perlu persetujuan; lihat §D.8) |
| C3 | S | Belum ada scope `publiclyVisible()` (verified **dan** akun aktif). Scope `verified()` saja akan menampilkan arsitek yang akunnya nonaktif | `ArchitectProfile::scopeVerified` | Tambah di modul Architect sebelum Sandro/Azra memakainya (fitur baru → bukan di Fase C) |
| C4 | S | Event lintas modul belum ada (`ArchitectVerified`, `ArchitectRejected`) | `VerificationService::decide` | Tambah setelah restrukturisasi (fitur baru) |
| C5 | S | Logika di controller: penerbitan token API | `Api\AuthController::tokenResponse` | Pindah ke `AuthService` (item tertunda iterasi 1) |
| C6 | S | Logika di controller: percabangan `intent=submit` + pemilihan pesan; nilai `intent` tidak divalidasi FormRequest | `Web\Architect\ProfileController::update` | Tambah `intent` ke `UpdateArchitectProfileRequest`; pertimbangkan method service |
| C7 | R | Pemilihan kata "diaktifkan/dinonaktifkan" diduplikasi di dua controller | `Web/Api Admin\UserController::updateStatus` | Method `UserStatus::actionPastTense()` atau sejenisnya |
| C8 | R | Resource memanggil service lewat `app()` | `ArchitectProfileResource` (`missing_fields`) | Pindah `missingRequiredFields` ke model (item tertunda) |
| C9 | S | Timing side channel: email tak dikenal tidak menjalankan `Hash::check` | `AuthService::attemptLogin` | Hash dummy (item tertunda) |
| C10 | R | `render()` duplikat | `InvalidCredentialsException`, `AccountInactiveException` | Base class di Auth (item tertunda) |
| C11 | R | String ajaib `'draft'` di `$attributes` | `ArchitectProfile::$attributes` | `VerificationStatus::Draft->value` (literal tetap wajar di migrasi) |
| C12 | S | Kolom lama tak terpakai di `users`: `phone`, `address`, `skills`, `portfolio`, `hourly_rate`, `experience_years`, `certifications`, `bio`; dobel dengan `architect_profiles` dan rawan dipakai keliru oleh tim | migrasi `0001_01_02_*`, cast di `User` | Migrasi baru yang menghapus kolom (perlu keputusan; data lama?) |
| C13 | R | Sanctum + tabel `personal_access_tokens` terpasang tetapi auth memakai `users.api_token` (SHA-256, satu token per akun: login di perangkat kedua mengeluarkan perangkat pertama) | `composer.json`, migrasi 2025_12_16 | Catat sebagai keputusan; jangan hapus migrasi |
| C14 | R | Endpoint debug `GET /api/admin/ping` | `routes/api.php` | Hapus (sudah terlindungi `role:admin`) |
| C15 | R | `EnsureUserHasRole` memakai `UserRole::from()`: salah ketik nama peran di rute → 500, bukan pesan jelas | `EnsureUserHasRole` | Kesalahan developer saja; boleh dibiarkan |
| C16 | R | Berkas foto tidak terhapus bila akun arsitek dihapus (cascade DB) | `architect_profiles.photo_url` | Belum ada fitur hapus akun; catat untuk nanti |
| C17 | S | Pint gagal pada 7 berkas → DoD CLAUDE.md §5 tidak terpenuhi | migrasi `0001_01_02_*`, `layout/*.php` | Migrasi lama tidak boleh diedit isinya kecuali format; berkas `layout/*.php` hilang jika C2 dikerjakan. Alternatif: kecualikan di `pint.json` |
| C18 | R | Konvensi CLAUDE.md §2 belum diikuti: nama rute `admin.architects` (bukan `admin-dashboard.architects.index`), prefix API `/api/...` (bukan `/api/v1/<modul>/`) | `routes/*.php` | Lihat §D.7; mengubahnya = mengubah perilaku |
| C19 | R | Halaman admin di luar rentang paginasi menampilkan keadaan kosong yang menyesatkan; seeder profil tidak dibungkus transaksi; alias `active` redundan di grup rute | lihat memori iterasi 2 | Item tertunda |

Yang **tidak** ditemukan: validasi di controller (semua lewat FormRequest), endpoint non-publik tanpa autentikasi/otorisasi, N+1 pada daftar (`with(['user','latestRejection'])`, `verificationLogs.admin` sudah dimuat), berkas foto yatim saat ganti foto (sudah ditangani dan diuji).

---

## D. Konflik dengan keputusan terbuka (CLAUDE.md §7) dan pertanyaan tambahan

| # | Topik | Kondisi di kode | Pertanyaan | Penjawab |
|---|---|---|---|---|
| D1 | Konsultasi (§7.1) | Belum ada kode | Apakah "Tanya Singkat" dan konsultasi berbayar di TA Azra tetap ada? Jika ya, apakah alur + chat milik `Consultation` (Sandro) dan pembayarannya milik `Payment` (Azra)? | Sandro + Azra |
| D2 | Skema pembayaran (§7.2) | Hanya mockup statis | DP 50% + pelunasan 50% dengan bukti transfer diverifikasi admin, atau pembayaran per jenis layanan (Bab IV Azra)? | Azra |
| D3 | Lokasi arsitek (§7.3) | `architect_profiles.city` VARCHAR(80) teks bebas, wajib untuk pengajuan, dipakai pencarian admin. Tabel `locations` belum ada | Setuju `location_id` (nullable FK ke `locations`) lewat migrasi baru di Architect setelah migrasi `locations` milik Sandro, dengan `city` dipertahankan? Kapan `location_id` jadi wajib di form profil? | Samuel + Sandro |
| D4 | Desain vs portofolio (§7.4) | `portfolios` belum ada. Ada kolom lama `users.portfolio` (teks) dan tabel lama `project` (kategori 2D/3D) di DB lama | Apakah "desain" (katalog berharga, berkategori) dan "portofolio" (karya selesai, ditinjau admin) dua entitas berbeda? Halaman publik "Rumah/Denah/Desain Interior" menampilkan yang mana? | Samuel + Sandro |
| D5 | Harga pesanan (§7.5) | Belum ada kode | Dasar DP 50%: harga layanan di `Catalog` atau penawaran arsitek di `Booking`? | Azra + Sandro |
| D6 | Akun demo (CLAUDE.md §3a) | Seeder membuat `admin@example.com`/`password` (dari `.env`), `klien1–5`, `arsitek1–5`, `*.nonaktif`, `test@example.com`, sandi `password`. CLAUDE.md mewajibkan `admin@`, `arsitek@`, `klien@temanarsitek.test` dengan `password123` | Ubah seeder agar sesuai CLAUDE.md (mengubah data seed dan `SeederTest`), atau tambahkan tiga akun standar di samping akun yang ada? | Samuel (disetujui ketiganya) |
| D7 | Konvensi rute (CLAUDE.md §2) | Nama rute dan URL API lama sudah dipakai test, Postman, `docs/PANDUAN-TIM.md` | Fase C tidak boleh mengubah perilaku. Pertahankan nama/URL lama sekarang dan ganti di iterasi berikut, atau ganti sekarang (dengan alias lama)? | Samuel |
| D8 | Kode lama 🗑 | §B.3 | Boleh dihapus di Fase C, dipindah ke modul pemiliknya sebagai referensi, atau dibiarkan? | Samuel (+ Sandro/Azra untuk mockup mereka) |
| D9 | Kolom lama `users` (C12) | §C | Hapus lewat migrasi baru? Apakah DB bersama berisi data penting di kolom tersebut? | Samuel |
| D10 | Prasyarat repo | §0 | Commit `CLAUDE.md` + `CODEOWNERS` (pindah ke `.github/`, isi username) dan PDF TA ke `main` dulu, lalu buat branch `samuel`/`azra`/`sandro`? Sebutkan username GitHub Azra dan Sandro | Samuel |

### D.11 ERD Sandro dan Azra tidak cocok dengan CLAUDE.md §3a

Kedua ERD memakai **skema lama yang sama** (nama tabel Indonesia berawalan `M_`/`T_`), bukan daftar tabel di CLAUDE.md §3a:

| ERD Sandro (Gambar 3.9/3.10) | ERD Azra (Gambar 9) | CLAUDE.md §3a | Kode sekarang |
|---|---|---|---|
| `M_USER` (nama, email, password, role, no_hp) | `M_USER` | `users` | `users` ✓ |
| `M_ARSITEK` (id_user, nama, bio, keahlian, kota) | `M_ARSITEK` (bio, keahlian, pengalaman) | `architect_profiles` | `architect_profiles` ✓ |
| `M_PORTOFOLIO` (id_arsitek, judul, deskripsi, gambar, **kategori**, + **harga**/status di ER) | `M_PORTOFOLIO` (judul, **harga**, **kategori**, status) | `portfolios` (Samuel) **dan** `designs` (Sandro) | belum ada |
| `M_ORDER` (id_user, id_arsitek, **id_portofolio**, tanggal, status, total) | `M_ORDER` (nama, status, catatan) | `bookings` | belum ada |
| `M_PEMBAYARAN` (id_order, metode, jumlah, status, tanggal) | `M_PEMBAYARAN` (total, metode, status_verifikasi) | `payments`, `payouts` | belum ada |
| `M_CHAT` (id_user, id_arsitek, **id_order**) + `M_PESAN` (id_chat, id_pengirim, isi, waktu, status_baca) | `M_CHAT` (pesan, waktu) | `consultations`, `consultation_messages` | belum ada |
| `M_PENCARIAN` (keyword, filter, waktu) + `T_HASIL_PENCARIAN` | — | **tidak ada** | — |
| `T_MELIHAT` (id_user, id_portofolio, waktu_lihat) | — | **tidak ada** (mungkin statistik "jumlah tampilan" dasbor arsitek) | — |
| — | — | `locations`, `categories`, `services`, `design_images`, `favorites`, `reviews` | **tidak ada di ERD mana pun** |
| — | — (tidak ada pemisahan DP/pelunasan) | `project_progress`, `payouts` | **tidak ada di ERD Azra** |

Akibatnya:
1. Di ERD keduanya, **portofolio = desain berharga dan berkategori**, dan pesanan merujuk ke portofolio (`M_ORDER.id_portofolio`). Ini bertentangan dengan usulan CLAUDE.md §7.4 (dua entitas terpisah) dan TA Samuel (`portfolios` tanpa harga/kategori, ditinjau admin).
2. Kategori dan lokasi berupa kolom teks, bukan tabel `categories`/`locations`.
3. `M_PEMBAYARAN` satu baris per pembayaran tanpa tipe DP/pelunasan, sehingga belum bisa mewakili alur DP 50% + pelunasan di Bab III Azra.
4. CLAUDE.md §3a sudah menyatakan "nama tabel final mengikuti ERD di TA masing-masing; jika berbeda, perbarui lewat PR". Perlu diputuskan: ERD TA yang diperbarui mengikuti daftar CLAUDE.md, atau CLAUDE.md mengikuti ERD.

Keselarasan TA Samuel dengan kode: ERD (`users`, `architect_profiles`, `portfolios`, `portfolio_images`, `verification_logs`) sesuai dengan CLAUDE.md §3a. Perbedaan kecil: TA memakai `password_hash`, kode memakai `password` (standar Laravel; usul pertahankan dan sebut di laporan).

---

## E. Kondisi database bersama (CLAUDE.md §3a)

### E.1 Tabel yang dibuat migrasi di repo ini

| Tabel | Dibuat oleh | Pemilik (CLAUDE.md) | Modul tujuan | Catatan |
|---|---|---|---|---|
| `users` | `0001_01_01_000000` + `0001_01_02` + `2026_11_24_000001` | Samuel | Auth | Ada kolom lama (C12) |
| `password_reset_tokens` | `0001_01_01_000000` | Bersama | (tetap di `database/migrations`? lihat E.4) | Satu berkas dengan `users` |
| `sessions` | `0001_01_01_000000` | Bersama | sda | sda |
| `cache`, `cache_locks` | `0001_01_01_000001` | Bersama | Bersama | `cache_locks` **tidak terdaftar** di CLAUDE.md §3a |
| `jobs`, `job_batches`, `failed_jobs` | `0001_01_01_000002` | Bersama | Bersama | `job_batches` **tidak terdaftar** di CLAUDE.md §3a |
| `personal_access_tokens` | `2025_12_16_065209` | Samuel | Auth | Tidak dipakai (C13) |
| `architect_profiles` | `2026_12_03_000001` | Samuel | Architect | |
| `verification_logs` | `2026_12_03_000002` | Samuel | Architect | |

Belum dibuat: `portfolios`, `portfolio_images` (Samuel); seluruh tabel Sandro dan Azra.
Tabel tanpa pemilik / dibuat ganda: **tidak ada** di repo ini. Namun DB lama `teman_arsitek` (dari kode lain) berisi `project`, `orderan`, `orders`, `chats`, dan `users` dengan peran `user/arsitek/admin`; view lama di `layout/*.php` masih merujuk tabel itu. DB tersebut **tidak boleh** dipakai (memori proyek).

### E.2 Foreign key

| FK | Asal → tujuan | Lintas modul? |
|---|---|---|
| `architect_profiles.user_id` → `users.id` (unik, cascade) | Architect → Auth | Ya (pemilik sama: Samuel) |
| `verification_logs.architect_id` → `architect_profiles.id` (cascade) | Architect → Architect | Tidak |
| `verification_logs.admin_id` → `users.id` (restrict) | Architect → Auth | Ya (pemilik sama) |
| `sessions.user_id` (indeks, bukan FK) | Bersama → Auth | — |

Belum ada FK lintas pemilik. FK berikutnya (desain/layanan/pesanan → `architect_profiles`, `users`) harus memakai timestamp **setelah** `2026_12_03_000001`.

### E.3 Urutan migrasi

Urutan nama berkas: `0001_01_01_000000` → `000001` → `000002` → `0001_01_02_add_profile_fields_to_users` → `2025_12_16_*` → `2026_11_24_*` → `2026_12_03_000001..3`. Semua FK merujuk tabel yang dibuat lebih awal: **urutan benar**. Catatan: `0001_01_02_add_profile_fields_to_users` tidak memakai akhiran 6 digit, tetapi tetap terurut setelah `0001_01_01_*`. Migrasi `2026_11_24_000001` memakai `->change()` pada enum; berjalan di MySQL dan SQLite (test lulus). `migrate:fresh` tidak dijalankan di audit (dilarang menyentuh DB); akan diuji di DB lokal pada Fase C.

### E.4 Saat dipindah ke modul (Fase C)

- Nama berkas/timestamp tidak berubah, jadi baris di tabel `migrations` tetap cocok.
- Migrasi bawaan bersama (`cache`, `jobs`) tetap di `database/migrations/`; migrasi `users` ke `app/Modules/Auth/database/migrations/` meski ikut membuat `sessions`/`password_reset_tokens` (tidak dipecah).
- Laravel menggabungkan dan mengurutkan migrasi dari semua path berdasarkan nama berkas, sehingga urutan tetap sama.

### E.5 Konfigurasi test

- `phpunit.xml` memaksa `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` → test **tidak** menyentuh DB pengembangan. ✓
- Semua feature test memakai `RefreshDatabase`; upload memakai `Storage::fake('public')`. ✓
- Belum ada `.env.testing`. Risiko: bila `php artisan config:cache` pernah dijalankan, test bisa memakai konfigurasi MySQL dev (skrip `composer test` sudah menjalankan `config:clear`). Fase C: buat `.env.testing` (SQLite `:memory:`) agar sesuai CLAUDE.md.
- `.env` tidak di-commit; `database/*.sqlite` di-ignore. ✓
