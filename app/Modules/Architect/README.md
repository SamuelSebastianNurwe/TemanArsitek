# Modul Architect

- **Pemilik:** Samuel Sebastian Nurwe (NIM 707012400131)
- **Namespace:** `App\Modules\Architect` · **View:** `architect::` · **Provider:** `ArchitectServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Samuel_Akun-Arsitek-Portofolio-Admin.pdf`

Profil arsitek, pengajuan verifikasi, dan log keputusan verifikasi. Setiap akun arsitek selalu punya satu `architect_profiles`.

## Isi kode

`Models/{ArchitectProfile,VerificationLog}`, `Enums/{VerificationStatus,VerificationDecision}`, `Services/{ArchitectProfileService,VerificationService,PublicArchitectService}`, `Contracts/PublicProfileSlots`, `Support/PublicProfileSlotRegistry`, `Policies/ArchitectProfilePolicy`, `Http/Controllers/{Web,Api}/{ProfileController,PublicProfileController}`, `Http/Requests/UpdateArchitectProfileRequest`, `Http/Resources/`, factory dan seeder profil.

## Rute

| Nama | Method | URI |
|---|---|---|
| `architect.dashboard` | (redirect) | `/arsitek/dasbor` |
| `architect.profile.edit` | GET | `/arsitek/profil` |
| `architect.profile.update` | PUT | `/arsitek/profil` |
| `architect.profile.submit` | POST | `/arsitek/profil/ajukan` |
| `architect.public.preview` | GET | `/arsitek/halaman-publik` (pratinjau milik sendiri, `auth` + `role:architect`) |
| `architect.public.index` | GET | `/arsitek` (publik, berpaginasi) |
| `architect.public.show` | GET | `/arsitek/{id}` (publik; 404 bila tidak `publiclyVisible()`) |
| (tanpa nama) | GET, PUT | `/api/architect/profile` |
| (tanpa nama) | POST | `/api/architect/profile/submit` |
| (tanpa nama) | GET | `/api/v1/architect/architects` (publik, tanpa token, tanpa `phone`) |
| (tanpa nama) | GET | `/api/v1/architect/architects/{id}` (publik) |

## Tabel milik modul

`architect_profiles`, `verification_logs`.

## Event

`ArchitectVerified`, `ArchitectRejected` (CLAUDE.md §3.6). Dipancarkan oleh `VerificationService` (after commit): `ArchitectVerified(profile, admin)`, `ArchitectRejected(profile, admin, reason)`.

## Kontrak untuk modul lain

`ArchitectProfile::publiclyVisible()` (scope) dan `isPubliclyVisible()`: terverifikasi **dan** akun aktif. Pakai ini, jangan menulis ulang kondisinya (CLAUDE.md §3.8).

### Titik perluasan profil publik: `PublicProfileSlots`

Modul lain menambahkan bagian ke halaman publik tanpa mengubah modul ini, dengan mendaftarkan view Blade untuk sebuah slot. View menerima variabel `$profile` (`ArchitectProfile`).

```php
// CatalogServiceProvider::boot()
$this->app->make(PublicProfileSlots::class)->register(PublicProfileSlots::LAYANAN_HARGA, 'catalog::partials.architect-services');
```

| Konstanta | Nilai | Lokasi | Bila kosong |
|---|---|---|---|
| `LAYANAN_HARGA` | `layanan-harga` | profil, setelah Info Singkat | bagian disembunyikan |
| `ULASAN` | `ulasan` | profil, setelah Portofolio | bagian disembunyikan |
| `PROFIL_AKSI` | `profil-aksi` | kartu ringkasan kanan | tombol nonaktif "Segera hadir" |
| `KARTU_HARGA` | `kartu-harga` | kartu arsitek di daftar | tidak tampil |

Kartu arsitek dapat dipakai ulang: `<x-architect::architect-card :profile="$profile" />` (muat `user`, `latestApprovedPortfolio.coverImage`, dan `approved_portfolios_count`). Telepon hanya tampil di web untuk pengguna yang masuk; API publik tidak pernah mengirim `phone`.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-05 Profil arsitek | Selesai | `tests/Feature/Architect/ProfileWebTest.php`, `ProfileApiTest.php`, `ArchitectProfileSchemaTest.php` |
| FR-06 Ajukan verifikasi | Selesai | `tests/Feature/Architect/ProfileWebTest.php`, `ProfileApiTest.php` |
| FR-15 Profil publik arsitek terverifikasi | Selesai (web + API + pratinjau) | `tests/Feature/Architect/PublicProfileWebTest.php`, `PublicProfileApiTest.php`, `PublicProfileSlotsTest.php`, `PubliclyVisibleScopeTest.php`, `tests/Feature/Portfolio/PublicPortfolioWebTest.php` |

## Keputusan terkait

K-03 (lokasi arsitek, `location_id`), K-07. Lihat `docs/decisions.md`.
