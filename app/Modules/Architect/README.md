# Modul Architect

- **Pemilik:** Samuel Sebastian Nurwe (NIM 707012400131)
- **Namespace:** `App\Modules\Architect` · **View:** `architect::` · **Provider:** `ArchitectServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Samuel_Akun-Arsitek-Portofolio-Admin.pdf`

Profil arsitek, pengajuan verifikasi, dan log keputusan verifikasi. Setiap akun arsitek selalu punya satu `architect_profiles`.

## Isi kode

`Models/{ArchitectProfile,VerificationLog}`, `Enums/{VerificationStatus,VerificationDecision}`, `Services/{ArchitectProfileService,VerificationService}`, `Policies/ArchitectProfilePolicy`, `Http/Controllers/{Web,Api}/ProfileController`, `Http/Requests/UpdateArchitectProfileRequest`, `Http/Resources/`, factory dan seeder profil.

## Rute

| Nama | Method | URI |
|---|---|---|
| `architect.dashboard` | (redirect) | `/arsitek/dasbor` |
| `architect.profile.edit` | GET | `/arsitek/profil` |
| `architect.profile.update` | PUT | `/arsitek/profil` |
| `architect.profile.submit` | POST | `/arsitek/profil/ajukan` |
| (tanpa nama) | GET, PUT | `/api/architect/profile` |
| (tanpa nama) | POST | `/api/architect/profile/submit` |

## Tabel milik modul

`architect_profiles`, `verification_logs`.

## Event

`ArchitectVerified`, `ArchitectRejected` (CLAUDE.md §3.6). Dipancarkan oleh `VerificationService` (after commit): `ArchitectVerified(profile, admin)`, `ArchitectRejected(profile, admin, reason)`.

## Kontrak untuk modul lain

`ArchitectProfile::publiclyVisible()` (scope) dan `isPubliclyVisible()`: terverifikasi **dan** akun aktif. Pakai ini, jangan menulis ulang kondisinya (CLAUDE.md §3.8).

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-05 Profil arsitek | Selesai | `tests/Feature/Architect/ProfileWebTest.php`, `ProfileApiTest.php`, `ArchitectProfileSchemaTest.php` |
| FR-06 Ajukan verifikasi | Selesai | `tests/Feature/Architect/ProfileWebTest.php`, `ProfileApiTest.php` |
| FR-15 Profil publik arsitek terverifikasi | Belum | (belum ada; scope `publiclyVisible()` belum dibuat) |

## Keputusan terkait

K-03 (lokasi arsitek, `location_id`), K-07. Lihat `docs/decisions.md`.
