# Modul Portfolio

- **Pemilik:** Samuel Sebastian Nurwe (NIM 707012400131)
- **Namespace:** `App\Modules\Portfolio` · **View:** `portfolio::` · **Provider:** `PortfolioServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Samuel_Akun-Arsitek-Portofolio-Admin.pdf`

Skema, enum, model, dan factory sudah ada (iterasi 3, Task 4). Rute, service, dan halaman menyusul di task berikutnya. Tinjauan portofolio oleh admin berada di modul `AdminDashboard`.

## Rute

Belum ada.

## Tabel milik modul

**`portfolios`**: `id`, `architect_id` (FK `architect_profiles`, cascade), `title` (150), `description` (nullable), `building_type` (80), `year`, `location` (150), `status` (`pending`/`approved`/`rejected`, default `pending`), `submitted_at`, `reviewed_at`, `reviewed_by` (FK `users`, nullOnDelete), timestamps. Indeks `(status, submitted_at)` dan `(architect_id, status)`.

Kolom tambahan di luar ERD TA (keputusan P-03, K-13): `rejection_reason`, `submitted_at`, `reviewed_at`, `reviewed_by`.

**`portfolio_images`**: `id`, `portfolio_id` (FK `portfolios`, cascade), `image_url` (path relatif disk `public`), `caption` (200, nullable), `sort_order` (default 0), timestamps. Indeks `(portfolio_id, sort_order)`. Gambar dengan `sort_order` terkecil menjadi sampul.

## Enum

- `PortfolioStatus`: `Pending`, `Approved`, `Rejected` (`label()`, `shortLabel()`, `badgeVariant()`).
- `BuildingType`: `Residential`, `Rental`, `Commercial`, `Interior`, `Renovation`, `Other` (`label()`, `options()`). Disimpan sebagai string, bukan enum DB.

## Event

`PortfolioApproved`, `PortfolioRejected` (belum dibuat).

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-10 Tambah portofolio + gambar | Belum (skema siap) | `PortfolioSchemaTest` |
| FR-11 Ubah portofolio milik sendiri | Belum | - |
| FR-12 Hapus portofolio + gambar | Belum | - |
| FR-13 Daftar portofolio milik arsitek + status tinjauan | Belum | - |

## Keputusan terkait

K-04 (desain vs portofolio). Lihat `docs/decisions.md`.
