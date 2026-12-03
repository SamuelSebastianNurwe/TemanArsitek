# Modul Portfolio

- **Pemilik:** Samuel Sebastian Nurwe (NIM 707012400131)
- **Namespace:** `App\Modules\Portfolio` · **View:** `portfolio::` · **Provider:** `PortfolioServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Samuel_Akun-Arsitek-Portofolio-Admin.pdf`

Skema, enum, model, factory, service, halaman web, dan REST API arsitek sudah ada (iterasi 3, Task 4-7). Tinjauan portofolio oleh admin berada di modul `AdminDashboard`.

## Rute

Web (middleware `auth`, `role:architect`):

| Nama | Method | URI |
|---|---|---|
| `portfolio.index` | GET | `/arsitek/portofolio` (filter `?status=pending\|approved\|rejected\|all`) |
| `portfolio.create` | GET | `/arsitek/portofolio/tambah` |
| `portfolio.store` | POST | `/arsitek/portofolio` |
| `portfolio.edit` | GET | `/arsitek/portofolio/{portfolio}/ubah` |
| `portfolio.update` | PUT | `/arsitek/portofolio/{portfolio}` |
| `portfolio.destroy` | DELETE | `/arsitek/portofolio/{portfolio}` |

Publik (tanpa login; 404 bila portofolio tidak `approved` atau arsiteknya tidak `publiclyVisible()`):

| Nama | Method | URI |
|---|---|---|
| `portfolio.public.show` | GET | `/portofolio/{id}` |

Data dibaca lewat `PublicPortfolioService` (`findVisible`, `otherWorks`); API publik memakai `PublicPortfolioResource` (tanpa status/alasan penolakan). Komponen `<x-portfolio::portfolio-card :portfolio="$p" />` (muat `coverImage` dan `withCount('images')`).

API (middleware `auth.token`, `role:architect`; rute tanpa nama, prefix `/api/v1/portfolio`):

| Method | URI | Keterangan |
|---|---|---|
| GET | `/api/v1/portfolio/portfolios` | daftar milik sendiri, berpaginasi, `?status=pending\|approved\|rejected\|all` |
| POST | `/api/v1/portfolio/portfolios` | tambah (multipart, `images[]`), 201 |
| GET | `/api/v1/portfolio/portfolios/{portfolio}` | detail milik sendiri |
| PUT | `/api/v1/portfolio/portfolios/{portfolio}` | ubah; multipart dikirim sebagai POST + `_method=PUT` |
| DELETE | `/api/v1/portfolio/portfolios/{portfolio}` | hapus |

Unggahan melebihi `post_max_size` ditolak `ValidatePostSize` (413) sebelum sesi dimulai: web menampilkan `errors/413`, API menjawab JSON 413.

## Tabel milik modul

**`portfolios`**: `id`, `architect_id` (FK `architect_profiles`, cascade), `title` (150), `description` (nullable), `building_type` (80), `year`, `location` (150), `status` (`pending`/`approved`/`rejected`, default `pending`), `submitted_at`, `reviewed_at`, `reviewed_by` (FK `users`, nullOnDelete), timestamps. Indeks `(status, submitted_at)` dan `(architect_id, status)`.

Kolom tambahan di luar ERD TA (keputusan P-03, K-13): `rejection_reason`, `submitted_at`, `reviewed_at`, `reviewed_by`.

**`portfolio_images`**: `id`, `portfolio_id` (FK `portfolios`, cascade), `image_url` (path relatif disk `public`), `caption` (200, nullable), `sort_order` (default 0), timestamps. Indeks `(portfolio_id, sort_order)`. Gambar dengan `sort_order` terkecil menjadi sampul.

## Enum

- `PortfolioStatus`: `Pending`, `Approved`, `Rejected` (`label()`, `shortLabel()`, `badgeVariant()`).
- `BuildingType`: `Residential`, `Rental`, `Commercial`, `Interior`, `Renovation`, `Other` (`label()`, `options()`). Disimpan sebagai string, bukan enum DB.

## Event

`PortfolioApproved(portfolio, admin)`, `PortfolioRejected(portfolio, admin, reason)`; dipancarkan `PortfolioReviewService` setelah commit; belum ada listener.

## Seeder

`PortfolioSeeder` (`App\Modules\Portfolio\Database\Seeders`, dipanggil `DatabaseSeeder` setelah `ArchitectProfileSeeder`) memakai akun demo dari `AuthSeeder` dan tidak membuat akun. Idempoten per arsitek: hanya mengisi arsitek yang belum punya portofolio.

| Akun | Portofolio |
|---|---|
| `arsitek@temanarsitek.test` | 3 `approved`, 1 `pending`, 1 `rejected` (dengan alasan) |
| `arsitek1@temanarsitek.test` | 2 `approved` |
| `arsitek2@temanarsitek.test` | 1 `pending` |

Tiap portofolio berisi 2 sampai 4 gambar PNG gradasi (`DemoPng`, disimpan di `portfolio-images`); gambar pertama bercaption "Fasad depan". Keputusan admin demo dicatat di `reviewed_by`. Uji: `tests/Feature/Portfolio/PortfolioSeederTest.php`.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-10 Tambah portofolio + gambar | Selesai (web + API) | `tests/Feature/Portfolio/PortfolioWebTest.php`, `PortfolioApiTest.php`, `PortfolioServiceTest.php` |
| FR-11 Ubah portofolio milik sendiri | Selesai (web + API) | `tests/Feature/Portfolio/PortfolioWebTest.php`, `PortfolioApiTest.php`, `PortfolioServiceTest.php` |
| FR-12 Hapus portofolio + gambar | Selesai (web + API) | `tests/Feature/Portfolio/PortfolioWebTest.php`, `PortfolioApiTest.php`, `PortfolioServiceTest.php` |
| FR-13 Daftar portofolio milik arsitek + status tinjauan | Selesai (web + API) | `tests/Feature/Portfolio/PortfolioWebTest.php`, `PortfolioApiTest.php`, `PortfolioServiceTest.php` |
| FR-15 (bagian detail portofolio publik) | Selesai | `tests/Feature/Portfolio/PublicPortfolioWebTest.php` |

## Keputusan terkait

K-04 (desain vs portofolio). Lihat `docs/decisions.md`.
