# Modul AdminDashboard

- **Pemilik:** Samuel Sebastian Nurwe (NIM 707012400131)
- **Namespace:** `App\Modules\AdminDashboard` · **View:** `admin-dashboard::` · **Provider:** `AdminDashboardServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Samuel_Akun-Arsitek-Portofolio-Admin.pdf`

Panel admin: verifikasi arsitek, kelola akun pengguna, dashboard. Logika bisnis verifikasi ada di `Architect\Services\VerificationService` dan perubahan status akun di `Auth\Services\UserAccountService`; modul ini hanya controller, request, dan view.

## Rute

| Nama | Method | URI |
|---|---|---|
| `admin.dashboard` | GET | `/admin/dashboard` |
| `admin.architects` | GET | `/admin/arsitek` |
| `admin.architects.show` | GET | `/admin/arsitek/{architectProfile}` |
| `admin.architects.approve` | POST | `/admin/arsitek/{architectProfile}/setujui` |
| `admin.architects.reject` | POST | `/admin/arsitek/{architectProfile}/tolak` |
| `admin.users` | GET | `/admin/pengguna` |
| `admin.users.status` | PATCH | `/admin/pengguna/{user}/status` |
| `admin-dashboard.portfolios.index` | GET | `/admin/portofolio` |
| `admin-dashboard.portfolios.show` | GET | `/admin/portofolio/{portfolio}` |
| `admin-dashboard.portfolios.approve` | POST | `/admin/portofolio/{portfolio}/setujui` |
| `admin-dashboard.portfolios.reject` | POST | `/admin/portofolio/{portfolio}/tolak` |
| (tanpa nama) | GET | `/api/admin/ping`, `/api/admin/architects`, `/api/admin/architects/{id}`, `/api/admin/users` |
| (tanpa nama) | POST | `/api/admin/architects/{id}/approve`, `/reject` |
| (tanpa nama) | PATCH | `/api/admin/users/{id}/status` |
| (tanpa nama) | GET | `/api/v1/admin-dashboard/portfolios`, `/portfolios/{id}` |
| (tanpa nama) | POST | `/api/v1/admin-dashboard/portfolios/{id}/approve`, `/reject` |

Nama rute memakai awalan `admin.` (K-07), bukan `admin-dashboard.`.

## Tabel milik modul

Tidak ada (memakai tabel `users`, `architect_profiles`, `verification_logs`).

## Event

Tidak ada.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-07 Daftar + cari + filter arsitek | Selesai | `tests/Feature/AdminDashboard/VerificationWebTest.php`, `VerificationApiTest.php` |
| FR-08 Setujui/tolak + log + alasan | Selesai | `tests/Feature/AdminDashboard/VerificationWebTest.php`, `VerificationApiTest.php` |
| FR-09 Aktif/nonaktifkan akun | Selesai | `tests/Feature/AdminDashboard/UserManagementWebTest.php`, `UserManagementApiTest.php` |
| FR-14 Tinjau portofolio | Selesai | `tests/Feature/AdminDashboard/PortfolioReviewWebTest.php`, `PortfolioReviewApiTest.php` |
| FR-16 Dashboard statistik + antrean | Selesai | `tests/Feature/AdminDashboard/DashboardWebTest.php`, `DashboardApiTest.php`, `tests/Feature/Auth/UserAccountServiceTest.php`; `DashboardService` hanya membaca lewat service modul `Auth`, `Architect`, `Portfolio`; API `GET /api/v1/admin-dashboard/stats` |

## Keputusan terkait

K-07 (nama rute). Lihat `docs/decisions.md`.
