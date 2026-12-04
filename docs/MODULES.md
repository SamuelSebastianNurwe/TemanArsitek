# Peta Modul Teman Arsitek

Terakhir diperbarui: Iterasi 5 (2026-12-04). Aturan lengkap ada di `CLAUDE.md` §2 dan §3.

| Modul | Pemilik | Folder | README | Namespace view | Prefiks rute web | Prefiks rute API | Tabel database |
|---|---|---|---|---|---|---|---|
| Shared | Bersama | `app/Modules/Shared` | [README](../app/Modules/Shared/README.md) | `shared::` | - | - | - |
| Auth | Samuel | `app/Modules/Auth` | [README](../app/Modules/Auth/README.md) | `auth::` | `/login`, `/register`, `/logout` | `/api/register`, `/api/login`, `/api/logout`, `/api/me` | `users`, `personal_access_tokens` |
| Architect | Samuel | `app/Modules/Architect` | [README](../app/Modules/Architect/README.md) | `architect::` | `/arsitek` (profil saya, daftar dan profil publik, pratinjau `/arsitek/halaman-publik`) | `/api/architect`, `/api/v1/architect` (publik) | `architect_profiles`, `verification_logs` |
| Portfolio | Samuel | `app/Modules/Portfolio` | [README](../app/Modules/Portfolio/README.md) | `portfolio::` | `/arsitek/portofolio`, `/portofolio` (publik) | `/api/v1/portfolio` | `portfolios`, `portfolio_images` |
| AdminDashboard | Samuel | `app/Modules/AdminDashboard` | [README](../app/Modules/AdminDashboard/README.md) | `admin-dashboard::` | `/admin` (dashboard, `/admin/portofolio`) | `/api/admin`, `/api/v1/admin-dashboard` | - |
| Catalog | Sandro | `app/Modules/Catalog` | [README](../app/Modules/Catalog/README.md) | `catalog::` | `/`, `/gallery` (alihkan ke `/cari`), `/desain/{id}`, `/arsitek/desain`, `/arsitek/layanan`, `/admin/kategori`, `/admin/lokasi`, `/admin/desain`, `/rumah`, `/denah`, `/desaininterior`, `/tentangkami` | `/api/v1/catalog` | `locations`, `categories`, `designs`, `design_images`, `services` |
| Search | Sandro | `app/Modules/Search` | [README](../app/Modules/Search/README.md) | `search::` | `/cari` | `/api/v1/search` | - |
| Consultation | Sandro | `app/Modules/Consultation` | [README](../app/Modules/Consultation/README.md) | `consultation::` | `/tanya-singkat`, `/konsultasi`, `/arsitek/konsultasi`, `/admin/konsultasi` | `/api/v1/consultation` | `consultations`, `consultation_messages` |
| Engagement | Sandro | `app/Modules/Engagement` | [README](../app/Modules/Engagement/README.md) | `engagement::` | `/favorit`, `/arsitek/{id}/ulasan`, `/admin/ulasan` | `/api/v1/engagement` | `favorites`, `reviews` |
| Booking | Azra | `app/Modules/Booking` | [README](../app/Modules/Booking/README.md) | `booking::` | (belum ada) | `/api/v1/booking` (rencana) | `bookings` |
| Payment | Azra | `app/Modules/Payment` | [README](../app/Modules/Payment/README.md) | `payment::` | (belum ada) | `/api/v1/payment` (rencana) | `payments`, `payouts` |
| ProjectProgress | Azra | `app/Modules/ProjectProgress` | [README](../app/Modules/ProjectProgress/README.md) | `project-progress::` | (belum ada) | `/api/v1/project-progress` (rencana) | `project_progress` |

Rute milik Samuel mempertahankan nama dan URI lama (K-07). Rute baru Sandro/Azra mengikuti `CLAUDE.md` §2 (nama rute diawali nama modul, API `/api/v1/<modul-kebab-case>`).

Setiap modul punya `<Modul>ServiceProvider` (turunan `App\Modules\Shared\Providers\ModuleServiceProvider`) yang memuat `routes/web.php`, `routes/api.php`, `resources/views`, dan `database/migrations` modul tersebut. Provider didaftarkan di `bootstrap/providers.php`.

Namespace seeder dan factory `Consultation` dan `Engagement` sudah terdaftar di `autoload.psr-4` (iterasi 5); setelah menarik `main`, jalankan `composer dump-autoload`.

## Resep: modul berisi factory atau seeder

Namespace factory dan seeder modul dipetakan eksplisit di `composer.json` (huruf kecil pada folder `database`, agar aman di Linux yang case-sensitive). Untuk modul `Catalog`:

1. Tambahkan dua baris di `autoload.psr-4` pada `composer.json`:

   ```json
   "App\\Modules\\Catalog\\Database\\Factories\\": "app/Modules/Catalog/database/factories/",
   "App\\Modules\\Catalog\\Database\\Seeders\\": "app/Modules/Catalog/database/seeders/"
   ```

   Di JSON setiap `\` ditulis ganda (`\\`), sama seperti entri Auth/Architect yang sudah ada.

2. Jalankan `composer dump-autoload` (harus tanpa peringatan "does not comply with psr-4").
3. Beri namespace `App\Modules\Catalog\Database\Factories` dan `...\Seeders` pada kelasnya. Model yang memakai factory mendeklarasikan `newFactory()` atau atribut `UseFactory` ke kelas tersebut.

## Resep: menambah seeder modul ke `DatabaseSeeder`

`database/seeders/DatabaseSeeder.php` hanya memanggil seeder modul dengan urutan `CLAUDE.md` §3a:

Auth, Architect, Catalog, Portfolio, Consultation, Engagement, Booking, Payment, ProjectProgress.

Saat ini `DatabaseSeeder` memanggil `AuthSeeder`, `ArchitectProfileSeeder`, `LocationSeeder`, `CategorySeeder`, `CatalogDemoSeeder`, `PortfolioSeeder`, `ConsultationDemoSeeder`, lalu `EngagementDemoSeeder`. Lokasi dan kategori sudah terisi oleh migrasi data acuan (K-14, P-07), seeder-nya hanya menjamin keberadaan.

1. Buat seeder di `app/Modules/<Modul>/database/seeders/` (pastikan psr-4 sudah ada, lihat resep di atas).
2. Tambahkan `use` dan masukkan kelasnya ke array `$this->call([...])` **pada posisi yang sesuai urutan di atas**, bukan di akhir daftar begitu saja.
3. Seeder harus idempoten dan memakai akun demo standar dari seeder `Auth` (`admin@`, `arsitek@`, `klien@temanarsitek.test`, kata sandi `password123`); jangan membuat akun demo sendiri.
4. Uji di database **lokal**: `php artisan migrate:fresh --seed`.

## Catatan

- `personal_access_tokens` (Sanctum) terpasang tetapi belum dipakai: token API saat ini disimpan di `users.api_token` (hash SHA-256) oleh `AuthService`. Jangan mengandalkan Sanctum tanpa keputusan tim (K-09).
- `pint.json` mengecualikan `app/Modules/Auth/database/migrations/0001_01_02_add_profile_fields_to_users.php` karena migrasi yang sudah masuk `main` tidak boleh diedit (`CLAUDE.md` §3a). Jangan hapus pengecualian ini.
