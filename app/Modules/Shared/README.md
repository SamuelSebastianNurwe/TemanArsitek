# Modul Shared

- **Pemilik:** Bersama (perubahan wajib disetujui Samuel, Sandro, dan Azra)
- **Namespace:** `App\Modules\Shared` · **View:** `shared::` · **Provider:** `SharedServiceProvider`

Enum peran, base class, middleware peran, layout, komponen Blade, dan helper yang dipakai semua modul.

## Isi kode

- `Enums/UserRole` (`client`, `architect`, `admin`): satu sumber kebenaran peran.
- `Http/Controllers/Controller`, `Http/Middleware/EnsureUserHasRole` (alias `role:`).
- `Providers/ModuleServiceProvider`: base class provider modul (memuat rute, view, migrasi).
- `Support/LikePattern`, `Support/DemoPng` (generator PNG gradasi untuk data demo).
- `public/style/public.css`: gaya halaman publik, dipakai `layouts/public`.
- `resources/views/layouts` (`app`, `admin`, `architect`, `auth`, `public`), `partials`, dan `components` (komponen anonim dipanggil tanpa prefiks: `<x-alert>`, `<x-form.input>`).
- Halaman galat `resources/views/errors/{403,404,419}` tetap di `resources/views/errors` (lokasi yang dicari Laravel), dimiliki modul ini.

## Rute

Tidak ada.

## Tabel milik modul

Tidak ada. Tabel bawaan Laravel (`migrations`, `cache`, `jobs`, `sessions`, `password_reset_tokens`, `failed_jobs`) dipakai bersama.

## Event

Tidak ada.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-04 Samuel (middleware peran, 401/403) | Selesai (bersama `Auth`) | `tests/Feature/Auth/RoleAccessTest.php`, `tests/Unit/Shared/UserRoleTest.php` |
| Registrasi modul, layout panel | - | `tests/Feature/Shared/ModuleRegistrationTest.php`, `PanelLayoutTest.php`, `TestEnvironmentTest.php` |

## Keputusan terkait

K-07, K-08. Lihat `docs/decisions.md`.
