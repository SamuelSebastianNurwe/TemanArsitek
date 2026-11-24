# Panduan Tim Teman Arsitek

Terakhir diperbarui: iterasi 1 (2026-11-24)

Untuk Sandro dan Azra yang membangun fitur di atas repo ini. Isi panduan ini hanya yang benar-benar ada di kode saat ini. Hal yang belum ada ditandai "belum tersedia".

## 1. Menjalankan dari nol

```bash
git clone <url-repo> TemanArsitek
cd TemanArsitek
composer install
cp .env.example .env
```

Buat database kosong `teman_arsitek_samuel` (collation `utf8mb4_unicode_ci`) di phpMyAdmin, lalu:

```bash
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve
```

`.env.example` sudah berisi koneksi MySQL XAMPP (`root`, tanpa kata sandi). Berkas `.env` tidak masuk git; jangan di-commit.

### Akun demo (hasil `db:seed`)

Kata sandi semua akun demo: `password`.

| Email | Peran | Status |
|---|---|---|
| `admin@example.com` | admin | active |
| `test@example.com` | client | active |
| `klien1@temanarsitek.test` s.d. `klien5@temanarsitek.test` | client | active |
| `arsitek1@temanarsitek.test` s.d. `arsitek5@temanarsitek.test` | architect | active |
| `klien.nonaktif@temanarsitek.test` | client | inactive (login ditolak: "Akun Anda dinonaktifkan.") |
| `arsitek.nonaktif@temanarsitek.test` | architect | inactive |

Email dan kata sandi admin berasal dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` (dibaca lewat `config/teman_arsitek.php`); nilai bawaannya `admin@example.com` / `password`, khusus pengembangan.

Seeder tidak menimpa akun yang sudah ada, jadi aman dijalankan ulang.

## 2. Kontrak

### a. Melindungi route

Web (sesi):

```php
use App\Enums\UserRole;

Route::middleware(['auth', 'active', 'role:'.UserRole::Client->value])->group(function () {
    // route khusus klien
});
```

API (token Bearer):

```php
Route::middleware(['auth.token', 'role:'.UserRole::Admin->value])->group(function () {
    // route API khusus admin
});
```

Beberapa peran sekaligus dipisah koma: `'role:'.UserRole::Architect->value.','.UserRole::Admin->value` (setara `role:architect,admin`).

Perilaku:

| Kondisi | Web | API |
|---|---|---|
| Belum masuk | redirect ke `/login` | 401 `{"message":"Anda belum masuk."}` |
| Peran salah | halaman 403 | 403 `{"message":"Anda tidak memiliki akses ke fitur ini."}` |
| Akun nonaktif | keluar otomatis, redirect ke `/login` dengan pesan "Akun Anda dinonaktifkan." | 403 `{"message":"Akun Anda dinonaktifkan."}` |

Middleware `active` hanya untuk web; middleware `auth.token` sudah menangani akun nonaktif di API. Semua respons `api/*` selalu JSON. Contoh route yang sudah memakai pola ini ada di `routes/web.php` dan `routes/api.php`.

### b. Mengambil user yang login

```php
$user = $request->user();      // atau auth()->user()

$user->role === UserRole::Architect;
$user->hasRole(UserRole::Architect, UserRole::Admin);
$user->isActive();
```

Relasi profil arsitek (`$user->architectProfile`) **belum tersedia**; tabel `architect_profiles` dan modelnya dibuat mulai iterasi 2. Rencana pemakaiannya:

```php
// Rencana, mulai iterasi 2. Belum bisa dipakai sekarang.
$profile = $user->architectProfile;   // null jika user bukan arsitek
$profile->id;                         // dipakai sebagai FK dari fitur lain
```

### c. Enum

`App\Enums\UserRole`: `client` (Klien, mencari dan memesan arsitek), `architect` (Arsitek, mengelola profil dan portofolio), `admin` (Admin, hanya dibuat lewat seeder; tidak bisa dipilih saat registrasi). Method yang ada: `label()`, `registrable()`, `homeRoute()`.

`App\Enums\UserStatus`: `active` (boleh login) dan `inactive` (login ditolak).

Status verifikasi arsitek (`draft`, `pending`, `verified`, `rejected`) baru hadir di iterasi 2. Aturannya sudah berlaku sebagai kontrak: **hanya arsitek berstatus `verified` yang boleh muncul di pencarian dan boleh dipesan.**

Jangan menulis string peran/status literal di kode aplikasi; pakai enum.

### d. Foreign key

- Ke arsitek: `architect_profiles.id` (bukan `users.id`). Tabelnya belum ada sampai iterasi 2; rencanakan migration Anda dengan FK ini.
- Ke klien: `users.id`.

### e. Slot Blade

Sidebar admin `resources/views/partials/admin-sidebar.blade.php` sudah ada. Menu Paket Jasa, Pemesanan, Pembayaran, dan Laporan tampil sebagai "Segera hadir" (tidak bisa diklik) sampai route dengan nama berikut terdaftar; setelah itu otomatis menjadi tautan, tanpa mengubah partial:

| Menu | Nama route |
|---|---|
| Paket Jasa | `admin.service-packages` |
| Pemesanan | `admin.orders` |
| Pembayaran | `admin.payments` |
| Laporan | `admin.reports` |

Pakai partial itu di view admin Anda dengan `@include('partials.admin-sidebar')`. Route admin Anda sebaiknya berada di grup `role:admin` (lihat bagian a).

Slot halaman profil publik `layanan-harga`, `ulasan`, dan `profil-aksi` **belum tersedia**; direncanakan di iterasi 3. Rencananya diisi seperti ini:

```blade
{{-- Rencana iterasi 3, belum berfungsi sekarang --}}
@push('layanan-harga')
  ...daftar layanan dan harga...
@endpush
```

### f. Header

`components/header.blade.php` dipakai bersama. Blok login lama sudah diganti satu baris `@include('partials.auth-nav')` (tombol Masuk/Daftar atau nama user, Dasbor, Keluar). Untuk menambah menu, tambahkan tautan di `components/header.blade.php` di luar baris `@include` itu, dan kabari dulu karena berkas ini milik bersama. Jangan ubah `partials/auth-nav.blade.php`.

## 3. Aturan

- Jangan mengubah migration yang sudah ada; buat migration baru.
- Jangan mengubah berkas milik Samuel tanpa koordinasi: `app/Enums`, `app/Services/AuthService.php`, `app/Http/Controllers/{Web,Api}/AuthController.php`, `app/Http/Middleware`, `app/Http/Requests/Auth`, `app/Http/Resources/UserResource.php`, `app/Models/User.php`, `app/Exceptions/Auth`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `config/teman_arsitek.php`, `database/seeders`, `routes/api.php` dan bagian auth/admin/arsitek di `routes/web.php`, `resources/views/auth`, `resources/views/partials`, `resources/views/errors`, `resources/views/components/{alert,button,form}`, view admin `dashboard`, `manajemenArsitek`, `manajemenuser`, `portofolio`, `resources/views/arsitek`, `public/style/auth.css`, `docs/laporan`.
- Nilai peran untuk klien adalah `client`, bukan `user` atau `pelanggan`.
- Kolom lama di `users` (`hourly_rate`, `skills`, `portfolio`, `phone`, `address`, `experience_years`, `certifications`, `bio`) tidak dihapus dan masih dibahas bersama. Kolom harga dikelola fitur pencarian/pemesanan.
- Pesan error dan teks antarmuka memakai Bahasa Indonesia.

## 4. Yang masih menunggu fitur Anda

- Menu "Segera hadir" di sidebar admin: Paket Jasa (kemungkinan Sandro), Pemesanan dan Pembayaran (Azra), Laporan (kemungkinan Azra). Kabari nama route yang dipakai agar sidebar menautkannya.
- View admin milik Anda (`paketjasa`, `laporan`, `manajemenpemesanan`, `manajemenpembayaran`) masih memakai sidebar lama dengan tautan `*.php` yang menghasilkan 404, dan belum terdaftar sebagai route.
- Logout kini hanya POST (`POST /logout`, form dengan `@csrf`); `GET /logout` sudah tidak ada. Berkas yang masih memanggil `logout.php`/GET logout dan belum diubah: `resources/views/layout/arsitek.php`, `layout/denah.php`, `layout/detail_denah.php`, `layout/detail_rumah.php`, `layout/rumah.php`, `layout/tentangkami.php`, dan `resources/views/arsitek/arsitek.blade.php` (milik Samuel, diganti di iterasi 2).
- `docs/referensi-ui/` belum ada di repo (dibutuhkan iterasi 3).
