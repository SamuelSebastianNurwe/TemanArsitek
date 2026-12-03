<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

---

## Teman Arsitek API (ringkas)

Semua respons `api/*` berbentuk JSON `{ "message": ..., "data": ... }`. Endpoint terlindungi memakai header `Authorization: Bearer <token>` dari `POST /api/login`.

| Method | Endpoint | Akses |
|---|---|---|
| POST | `/api/register` | publik; `role` = `client` atau `architect` (admin tidak bisa didaftarkan) |
| POST | `/api/login` | publik |
| POST | `/api/logout`, GET `/api/me` | semua peran |
| GET, PUT | `/api/architect/profile` | arsitek (unggah foto: POST multipart + `_method=PUT`) |
| POST | `/api/architect/profile/submit` | arsitek |
| GET | `/api/admin/architects`, `/api/admin/architects/{id}` | admin |
| POST | `/api/admin/architects/{id}/approve`, `/reject` | admin (`reason` wajib saat menolak) |
| GET | `/api/admin/users` | admin |
| PATCH | `/api/admin/users/{id}/status` | admin (`status` = `active`/`inactive`) |

Koleksi Postman: `docs/TemanArsitek.postman_collection.json` (atur variabel `baseUrl`, mis. `http://127.0.0.1:8000`).

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
```

Akun demo standar dibuat oleh seeder `Auth` (K-06): `admin@temanarsitek.test`, `arsitek@temanarsitek.test`, `klien@temanarsitek.test`, kata sandi `password123`. Kunci `ADMIN_EMAIL`/`ADMIN_PASSWORD` di `.env` lama sudah tidak dipakai. Database lokal lama mungkin masih berisi `admin@example.com` dan `test@example.com`; `php artisan migrate:fresh --seed` di database **lokal** menghapusnya. Daftar akun demo dan kontrak untuk tim ada di `docs/PANDUAN-TIM.md`.

### Struktur modul

Kode aplikasi berada di `app/Modules/<Modul>/` (Shared, Auth, Architect, Portfolio, AdminDashboard, Catalog, Search, Consultation, Engagement, Booking, Payment, ProjectProgress). Rute modul ada di `app/Modules/<Modul>/routes/`, view dipanggil dengan namespace modul (mis. `view('auth::login')`), dan migrasi di `app/Modules/<Modul>/database/migrations/`. Peta modul: `docs/MODULES.md`; detail tiap modul: `app/Modules/<Modul>/README.md`.

### Test

`php artisan test` memakai `.env.testing` (SQLite `:memory:`), tidak menyentuh database pengembangan.
