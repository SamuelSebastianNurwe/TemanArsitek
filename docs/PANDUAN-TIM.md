# Panduan Tim Teman Arsitek

Terakhir diperbarui: iterasi 2 (2026-12-03)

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

`php artisan storage:link` wajib dijalankan sekali: foto profil arsitek disimpan di disk `public` (`storage/app/public/architect-photos`) dan ditampilkan lewat `public/storage`.

Desain hi-fi dan wireframe ada di `docs/desain/` (SVG, bisa dibuka di browser atau diimpor ke Figma).

### Akun demo (hasil `db:seed`)

Kata sandi semua akun demo: `password`.

| Email | Peran | Status akun | Status verifikasi profil |
|---|---|---|---|
| `admin@example.com` | admin | active | — |
| `test@example.com` | client | active | — |
| `klien1@temanarsitek.test` s.d. `klien5@temanarsitek.test` | client | active | — |
| `arsitek1@temanarsitek.test` | architect | active | `verified` (lengkap + foto, ada log disetujui) |
| `arsitek2@temanarsitek.test` | architect | active | `pending` (menunggu ditinjau) |
| `arsitek3@temanarsitek.test` | architect | active | `rejected` (ada alasan penolakan) |
| `arsitek4@temanarsitek.test` | architect | active | `draft`, setengah terisi |
| `arsitek5@temanarsitek.test` | architect | active | `draft`, kosong |
| `klien.nonaktif@temanarsitek.test` | client | inactive (login ditolak: "Akun Anda dinonaktifkan.") | — |
| `arsitek.nonaktif@temanarsitek.test` | architect | inactive | `verified` |

Email dan kata sandi admin berasal dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` (dibaca lewat `config/teman_arsitek.php`); nilai bawaannya `admin@example.com` / `password`, khusus pengembangan.

Seeder tidak menimpa akun yang sudah ada dan hanya mengisi profil arsitek yang masih draf kosong, jadi aman dijalankan ulang.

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

Sejak iterasi 2, middleware `active` terpasang di **seluruh** grup web: akun yang dinonaktifkan admin langsung keluar di halaman mana pun (termasuk halaman publik Anda). Menulis `active` di grup route tetap boleh, tidak berefek ganda. Middleware `auth.token` sudah menangani akun nonaktif di API. Semua respons `api/*` selalu JSON. Contoh route yang sudah memakai pola ini ada di `routes/web.php` dan `routes/api.php`.

### b. Mengambil user yang login

```php
$user = $request->user();      // atau auth()->user()

$user->role === UserRole::Architect;
$user->hasRole(UserRole::Architect, UserRole::Admin);
$user->isActive();
```

Profil arsitek (tersedia sejak iterasi 2). **Setiap akun arsitek selalu punya satu profil** (dibuat saat registrasi; akun lama diisi migration):

```php
use App\Models\ArchitectProfile;

$profile = $user->architectProfile;   // null jika user bukan arsitek
$profile->id;                         // dipakai sebagai FK dari fitur lain
$profile->user;                       // akun pemilik
$profile->verification_status;        // enum VerificationStatus
$profile->photoPublicUrl();           // URL foto atau null

// Arsitek yang boleh tampil / dipesan: verified DAN akun aktif.
ArchitectProfile::verified()
    ->whereHas('user', fn ($q) => $q->where('status', \App\Enums\UserStatus::Active->value))
    ->with('user')
    ->paginate();
```

Kolom profil: `bio`, `specialization`, `city`, `experience_years`, `phone`, `photo_url` (path relatif di disk `public`), `verification_status`, `submitted_at`. Hanya service milik Samuel yang mengubah status dan foto.

### c. Enum

`App\Enums\UserRole`: `client` (Klien, mencari dan memesan arsitek), `architect` (Arsitek, mengelola profil dan portofolio), `admin` (Admin, hanya dibuat lewat seeder; tidak bisa dipilih saat registrasi). Method yang ada: `label()`, `registrable()`, `registrationHint()`, `homeRoute()`.

`App\Enums\UserStatus`: `active` (boleh login) dan `inactive` (login ditolak).

`App\Enums\VerificationStatus`: `draft` (Draf), `pending` (Menunggu verifikasi), `verified` (Terverifikasi), `rejected` (Ditolak). Method: `label()`, `shortLabel()`, `badgeVariant()`, `canBeEditedByOwner()`, `canBeSubmitted()`. Kontrak: **hanya arsitek berstatus `verified` dengan akun `active` yang boleh muncul di pencarian dan boleh dipesan.** Profil yang diubah setelah terverifikasi kembali ke `pending`.

`App\Enums\VerificationDecision`: `approved` (Disetujui), `rejected` (Ditolak), dipakai tabel `verification_logs`.

Jangan menulis string peran/status literal di kode aplikasi; pakai enum.

### d. Foreign key

- Ke arsitek: `architect_profiles.id` (bukan `users.id`), mis. `$table->foreignId('architect_id')->constrained('architect_profiles');`. Tabelnya sudah ada.
- Ke klien: `users.id`.

### e. Slot Blade

Sidebar admin `resources/views/partials/admin-sidebar.blade.php` sudah ada. Menu Paket Jasa, Pemesanan, Pembayaran, dan Laporan tampil sebagai "Segera hadir" (tidak bisa diklik) sampai route dengan nama berikut terdaftar; setelah itu otomatis menjadi tautan, tanpa mengubah partial:

| Menu | Nama route |
|---|---|
| Paket Jasa | `admin.service-packages` |
| Pemesanan | `admin.orders` |
| Pembayaran | `admin.payments` |
| Laporan | `admin.reports` |

Cara membuat halaman admin baru (iterasi 2): pakai layout panel, sidebar sudah termasuk.

```blade
@extends('layouts.admin')

@section('title', 'Pemesanan')
@section('page_title', 'Pemesanan')
@section('page_subtitle', 'Kalimat singkat di bawah judul')

@section('content')
  <div class="card">...</div>
@endsection
```

Jangan `@include('partials.admin-sidebar')` di halaman HTML lama Anda: gaya sidebar kini ada di `public/style/panel.css` yang dimuat `layouts.admin`. Route admin Anda sebaiknya berada di grup `role:admin` (lihat bagian a).

Slot halaman profil publik `layanan-harga`, `ulasan`, dan `profil-aksi` **belum tersedia**; direncanakan di iterasi 3. Rencananya diisi seperti ini:

```blade
{{-- Rencana iterasi 3, belum berfungsi sekarang --}}
@push('layanan-harga')
  ...daftar layanan dan harga...
@endpush
```

### f. Komponen panel (boleh dipakai ulang)

Semua gaya ada di `public/style/panel.css` (token warna di `:root`, mobile-first). Komponen Blade:

| Komponen | Contoh |
|---|---|
| Badge status | `<x-status-badge :status="$profile->verification_status" />` (juga `UserStatus`) |
| Avatar foto/inisial | `<x-avatar :name="$user->name" :src="$url" size="sm" />` |
| Ikon garis | `<x-icon name="search" />` (daftar nama di `components/icon.blade.php`) |
| Kotak cari | `<x-search-box placeholder="Cari…" :keep="['status']" />` |
| Tab filter + jumlah | `<x-filter-tabs param="status" :current="$current" :tabs="$tabs" />` |
| Pagination | `<x-pagination :paginator="$items" />` |
| Empty state | `<x-empty-state title="Belum ada data." />` |
| Modal | `<x-modal id="..." title="...">...</x-modal>` + tombol `data-modal-open="id"` |
| Form | `<x-form.input>`, `<x-form.textarea>`, `<x-form.error>` |

Tabel: `<div class="data-table-wrap"><table class="data-table">…</table></div>`, beri `data-label` di setiap `<td>` supaya di ponsel tampil sebagai kartu. Konfirmasi aksi: `<form data-confirm="Yakin?">`.

### g. Header

`components/header.blade.php` dipakai bersama. Blok login lama sudah diganti satu baris `@include('partials.auth-nav')` (tombol Masuk/Daftar atau nama user, Dasbor, Keluar). Untuk menambah menu, tambahkan tautan di `components/header.blade.php` di luar baris `@include` itu, dan kabari dulu karena berkas ini milik bersama. Jangan ubah `partials/auth-nav.blade.php`.

## 3. Aturan

- Jangan mengubah migration yang sudah ada; buat migration baru.
- Jangan mengubah berkas milik Samuel tanpa koordinasi: `app/Enums`, `app/Services/AuthService.php`, `app/Http/Controllers/{Web,Api}/AuthController.php`, `app/Http/Middleware`, `app/Http/Requests/Auth`, `app/Http/Resources/UserResource.php`, `app/Models/User.php`, `app/Exceptions/Auth`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `config/teman_arsitek.php`, `database/seeders`, `routes/api.php` dan bagian auth/admin/arsitek di `routes/web.php`, `resources/views/auth`, `resources/views/partials`, `resources/views/errors`, `resources/views/components/{alert,button,form}`, view admin `dashboard`, `portofolio`, `architects/*`, `users/*`, `resources/views/architect`, `resources/views/layouts/{admin,architect,auth}.blade.php`, `resources/views/components/{icon,status-badge,avatar,filter-tabs,search-box,pagination,empty-state,modal}`, `public/style/{auth,panel}.css`, `public/js/panel.js`, `app/Services`, `app/Policies`, `app/Http/Controllers/{Web,Api}/{Admin,Architect}`, `app/Http/Requests/{Admin,Architect}`, `app/Support`, `docs/laporan`.
- Nilai peran untuk klien adalah `client`, bukan `user` atau `pelanggan`.
- Kolom lama di `users` (`hourly_rate`, `skills`, `portfolio`, `phone`, `address`, `experience_years`, `certifications`, `bio`) tidak dihapus dan masih dibahas bersama, tetapi **data profil arsitek kini ada di `architect_profiles`**; jangan baca profil dari kolom lama. Kolom harga dikelola fitur pencarian/pemesanan.
- Pesan error dan teks antarmuka memakai Bahasa Indonesia.

## 4. Yang masih menunggu fitur Anda

- Menu "Segera hadir" di sidebar admin: Paket Jasa (kemungkinan Sandro), Pemesanan dan Pembayaran (Azra), Laporan (kemungkinan Azra). Kabari nama route yang dipakai agar sidebar menautkannya.
- View admin milik Anda (`paketjasa`, `laporan`, `manajemenpemesanan`, `manajemenpembayaran`) masih memakai sidebar lama dengan tautan `*.php` yang menghasilkan 404, dan belum terdaftar sebagai route.
- Logout kini hanya POST (`POST /logout`, form dengan `@csrf`); `GET /logout` sudah tidak ada. Berkas yang masih memanggil `logout.php`/GET logout dan belum diubah: `resources/views/layout/arsitek.php`, `layout/denah.php`, `layout/detail_denah.php`, `layout/detail_rumah.php`, `layout/rumah.php`, `layout/tentangkami.php`, dan `resources/views/arsitek/arsitek.blade.php` (milik Samuel; tidak dipakai lagi sejak iterasi 2, menunggu keputusan dihapus).
- Nomor telepon arsitek ditandai "Hanya terlihat oleh pengguna yang sudah masuk." di halaman Profil Saya: halaman publik/pencarian jangan menampilkan `phone` ke tamu.
- `docs/referensi-ui/` belum ada di repo (dibutuhkan iterasi 3).
