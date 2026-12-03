# Modul Auth

- **Pemilik:** Samuel Sebastian Nurwe (NIM 707012400131)
- **Namespace:** `App\Modules\Auth` · **View:** `auth::` · **Provider:** `AuthServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Samuel_Akun-Arsitek-Portofolio-Admin.pdf`

Registrasi, login, logout, token API, dan pembatasan akses akun. Peran memakai `App\Modules\Shared\Enums\UserRole`; status akun (`active`/`inactive`) milik modul ini (`UserStatus`).

## Isi kode

`Models/User`, `Enums/UserStatus`, `Services/AuthService` dan `UserAccountService`, `Policies/UserPolicy`, `Http/Middleware/{AuthenticateWithApiToken,EnsureAccountIsActive}`, `Http/Controllers/{Web,Api}/AuthController`, `Http/Requests/{LoginRequest,RegisterRequest}`, `Http/Resources/UserResource`, `Exceptions/`, seeder akun demo standar (K-06).

## Rute

| Nama | Method | URI |
|---|---|---|
| `login` | GET | `/login` |
| `login.store` | POST | `/login` |
| `register` | GET | `/register` |
| `register.store` | POST | `/register` |
| `logout` | POST | `/logout` |
| (tanpa nama) | POST | `/api/register` |
| (tanpa nama) | POST | `/api/login` |
| (tanpa nama) | POST | `/api/logout` |
| (tanpa nama) | GET | `/api/me` |

Rute tidak diubah saat restrukturisasi (K-07).

## Tabel milik modul

`users`, `personal_access_tokens` (Sanctum, belum dipakai; token API saat ini di `users.api_token`). Migrasi pembuat `users` juga membuat `sessions` dan `password_reset_tokens` (tabel bawaan Laravel, tidak dipecah).

## Event

Tidak ada.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-01 Registrasi klien/arsitek | Selesai | `tests/Feature/Auth/AuthApiTest.php`, `WebAuthTest.php`, `AuthPagesTest.php`, `AuthRequestValidationTest.php`, `AuthServiceTest.php` |
| FR-02 Login + token sesi | Selesai | `tests/Feature/Auth/AuthApiTest.php`, `WebAuthTest.php` |
| FR-03 Logout | Selesai | `tests/Feature/Auth/AuthApiTest.php`, `WebAuthTest.php` |
| FR-04 Pembatasan akses per peran (401/403) | Selesai | `tests/Feature/Auth/RoleAccessTest.php` |

## Keputusan terkait

K-06 (akun demo), K-07 (nama rute), K-09 (kolom lama `users`, Sanctum). Lihat `docs/decisions.md`.
