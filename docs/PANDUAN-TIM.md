# Panduan Tim Teman Arsitek

Terakhir diperbarui: Fase C, restrukturisasi modul (2026-12-03)

Untuk Sandro dan Azra yang membangun fitur di atas repo ini. Isi panduan ini hanya yang benar-benar ada di kode saat ini. Hal yang belum ada ditandai "belum tersedia".

Kode kini dikelompokkan per modul di `app/Modules/<Modul>/`. Peta modul ada di `docs/MODULES.md`; setiap modul punya `README.md` berisi pemilik, FR, rute, tabel, event, dan status.

### Setelah PR Fase C di-merge

Sandro dan Azra, di branch masing-masing:

```bash
git fetch origin && git merge origin/main
composer dump-autoload
php artisan migrate:fresh --seed   # hanya di database LOKAL
```

Lihat `.env` dulu: `DB_HOST` dan `DB_DATABASE` harus database lokal Anda (CLAUDE.md §3a).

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

Kata sandi semua akun demo: `password123` (K-06). Seeder ada di `app/Modules/Auth/database/seeders/` dan `app/Modules/Architect/database/seeders/`; modul lain memakai akun ini, tidak membuat akun demo sendiri.

| Email | Peran | Status akun | Status verifikasi profil |
|---|---|---|---|
| `admin@temanarsitek.test` | admin | active | — |
| `klien@temanarsitek.test` | client | active | — |
| `arsitek@temanarsitek.test` | architect | active | `verified` (lengkap, akun arsitek standar tim) |
| `klien1@temanarsitek.test` s.d. `klien5@temanarsitek.test` | client | active | — |
| `arsitek1@temanarsitek.test` | architect | active | `verified` (lengkap + foto, ada log disetujui) |
| `arsitek2@temanarsitek.test` | architect | active | `pending` (menunggu ditinjau) |
| `arsitek3@temanarsitek.test` | architect | active | `rejected` (ada alasan penolakan) |
| `arsitek4@temanarsitek.test` | architect | active | `draft`, setengah terisi |
| `arsitek5@temanarsitek.test` | architect | active | `draft`, kosong |
| `klien.nonaktif@temanarsitek.test` | client | inactive (login ditolak: "Akun Anda dinonaktifkan.") | — |
| `arsitek.nonaktif@temanarsitek.test` | architect | inactive | `verified` |

Nama dan email admin dibaca dari `config/teman_arsitek.php` (`admin`), kata sandi demo dari `demo.password`. Kunci `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` yang sudah ada kini **diabaikan**.

Catatan: database lokal lama mungkin masih berisi akun `admin@example.com` dan `test@example.com` (kata sandi `password`). `php artisan migrate:fresh --seed` di database **lokal** menghapusnya. Jangan menjalankannya di database bersama.

Seeder tidak menimpa akun yang sudah ada dan hanya mengisi profil arsitek yang masih draf kosong, jadi aman dijalankan ulang.

## 2. Kontrak

### a. Melindungi route

Web (sesi):

```php
use App\Modules\Shared\Enums\UserRole;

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

Sejak iterasi 2, middleware `active` terpasang di **seluruh** grup web: akun yang dinonaktifkan admin langsung keluar di halaman mana pun (termasuk halaman publik Anda). Menulis `active` di grup route tetap boleh, tidak berefek ganda. Middleware `auth.token` sudah menangani akun nonaktif di API. Semua respons `api/*` selalu JSON. Contoh route yang sudah memakai pola ini ada di `app/Modules/AdminDashboard/routes/web.php` dan `app/Modules/Architect/routes/web.php` (serta `routes/api.php` di modul yang sama). Setiap modul memuat rutenya sendiri lewat `<Modul>ServiceProvider`.

### b. Mengambil user yang login

```php
$user = $request->user();      // atau auth()->user()

$user->role === UserRole::Architect;
$user->hasRole(UserRole::Architect, UserRole::Admin);
$user->isActive();
```

Profil arsitek (tersedia sejak iterasi 2). **Setiap akun arsitek selalu punya satu profil** (dibuat saat registrasi; akun lama diisi migration):

```php
use App\Modules\Architect\Models\ArchitectProfile;

$profile = $user->architectProfile;   // null jika user bukan arsitek
$profile->id;                         // dipakai sebagai FK dari fitur lain
$profile->user;                       // akun pemilik
$profile->verification_status;        // enum VerificationStatus
$profile->photoPublicUrl();           // URL foto atau null

// Arsitek yang boleh tampil / dipesan: verified DAN akun aktif.
ArchitectProfile::verified()
    ->whereHas('user', fn ($q) => $q->where('status', \App\Modules\Auth\Enums\UserStatus::Active->value))
    ->with('user')
    ->paginate();
```

Kolom profil: `bio`, `specialization`, `city`, `experience_years`, `phone`, `photo_url` (path relatif di disk `public`), `verification_status`, `submitted_at`. Hanya service milik Samuel yang mengubah status dan foto.

### c. Enum

`App\Modules\Shared\Enums\UserRole`: `client` (Klien, mencari dan memesan arsitek), `architect` (Arsitek, mengelola profil dan portofolio), `admin` (Admin, hanya dibuat lewat seeder; tidak bisa dipilih saat registrasi). Method yang ada: `label()`, `registrable()`, `registrationHint()`, `homeRoute()`.

`App\Modules\Auth\Enums\UserStatus`: `active` (boleh login) dan `inactive` (login ditolak).

`App\Modules\Architect\Enums\VerificationStatus`: `draft` (Draf), `pending` (Menunggu verifikasi), `verified` (Terverifikasi), `rejected` (Ditolak). Method: `label()`, `shortLabel()`, `badgeVariant()`, `canBeEditedByOwner()`, `canBeSubmitted()`. Kontrak: **hanya arsitek berstatus `verified` dengan akun `active` yang boleh muncul di pencarian dan boleh dipesan.** Profil yang diubah setelah terverifikasi kembali ke `pending`.

`App\Modules\Architect\Enums\VerificationDecision`: `approved` (Disetujui), `rejected` (Ditolak), dipakai tabel `verification_logs`.

Jangan menulis string peran/status literal di kode aplikasi; pakai enum.

### d. Foreign key

- Ke arsitek: `architect_profiles.id` (bukan `users.id`), mis. `$table->foreignId('architect_id')->constrained('architect_profiles');`. Tabelnya sudah ada.
- Ke klien: `users.id`.

### e. Slot Blade

Sidebar admin `app/Modules/Shared/resources/views/partials/admin-sidebar.blade.php` sudah ada. Menu Paket Jasa, Pemesanan, Pembayaran, dan Laporan tampil sebagai "Segera hadir" (tidak bisa diklik) sampai route dengan nama berikut terdaftar; setelah itu otomatis menjadi tautan, tanpa mengubah partial:

| Menu | Nama route |
|---|---|
| Paket Jasa | `admin.service-packages` |
| Pemesanan | `admin.orders` |
| Pembayaran | `admin.payments` |
| Laporan | `admin.reports` |

Cara membuat halaman admin baru: letakkan view di `resources/views` modul Anda dan panggil dengan namespace modul (mis. `view('booking::admin.index')`); pakai layout panel, sidebar sudah termasuk.

```blade
@extends('shared::layouts.admin')

@section('title', 'Pemesanan')
@section('page_title', 'Pemesanan')
@section('page_subtitle', 'Kalimat singkat di bawah judul')

@section('content')
  <div class="card">...</div>
@endsection
```

Jangan `@include('shared::partials.admin-sidebar')` di halaman HTML lama Anda: gaya sidebar kini ada di `public/style/panel.css` yang dimuat `shared::layouts.admin`. Route admin Anda sebaiknya berada di grup `role:admin` (lihat bagian a).

Slot halaman profil publik `layanan-harga`, `ulasan`, dan `profil-aksi` **belum tersedia**; direncanakan di iterasi 3. Rencananya diisi seperti ini:

```blade
{{-- Rencana iterasi 3, belum berfungsi sekarang --}}
@push('layanan-harga')
  ...daftar layanan dan harga...
@endpush
```

### f. Komponen panel (boleh dipakai ulang)

Semua gaya ada di `public/style/panel.css` (token warna di `:root`, mobile-first). Komponen Blade anonim ada di `app/Modules/Shared/resources/views/components` dan dipanggil tanpa prefiks namespace:

| Komponen | Contoh |
|---|---|
| Badge status | `<x-status-badge :status="$profile->verification_status" />` (juga `UserStatus`) |
| Avatar foto/inisial | `<x-avatar :name="$user->name" :src="$url" size="sm" />` |
| Ikon garis | `<x-icon name="search" />` (daftar nama di `app/Modules/Shared/resources/views/components/icon.blade.php`) |
| Kotak cari | `<x-search-box placeholder="Cari…" :keep="['status']" />` |
| Tab filter + jumlah | `<x-filter-tabs param="status" :current="$current" :tabs="$tabs" />` |
| Pagination | `<x-pagination :paginator="$items" />` |
| Empty state | `<x-empty-state title="Belum ada data." />` |
| Modal | `<x-modal id="..." title="...">...</x-modal>` + tombol `data-modal-open="id"` |
| Form | `<x-form.input>`, `<x-form.textarea>`, `<x-form.error>` |

Tabel: `<div class="data-table-wrap"><table class="data-table">…</table></div>`, beri `data-label` di setiap `<td>` supaya di ponsel tampil sebagai kartu. Konfirmasi aksi: `<form data-confirm="Yakin?">`.

### g. Header

`app/Modules/Shared/resources/views/components/header.blade.php` dipakai bersama. Blok login lama sudah diganti satu baris `@include('shared::partials.auth-nav')` (tombol Masuk/Daftar atau nama user, Dasbor, Keluar). Untuk menambah menu, tambahkan tautan di `header.blade.php` itu di luar baris `@include` itu, dan kabari dulu karena berkas ini milik bersama. Jangan ubah `partials/auth-nav.blade.php` (modul `Shared`).

## 3. Aturan

- Jangan mengubah migration yang sudah ada; buat migration baru.
- Jangan mengubah berkas di modul milik orang lain (`app/Modules/<Modul>/`); tulis usulan di `docs/requests/<tanggal>-<modul-tujuan>.md`. Modul Samuel: `Auth`, `Architect`, `Portfolio`, `AdminDashboard`. `Shared` (enum peran, middleware peran, layout, komponen Blade, `resources/views/errors`) hanya diubah dengan persetujuan ketiganya. Berkas milik Samuel di luar `app/Modules`: `config/teman_arsitek.php`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `public/style/{auth,panel}.css`, `public/js/panel.js`, `docs/laporan`. `database/seeders/DatabaseSeeder.php` hanya memanggil seeder modul; tambahkan seeder modul Anda sesuai urutan CLAUDE.md §3a (lihat `docs/MODULES.md`).
- Nilai peran untuk klien adalah `client`, bukan `user` atau `pelanggan`.
- Kolom lama di `users` (`hourly_rate`, `skills`, `portfolio`, `phone`, `address`, `experience_years`, `certifications`, `bio`) tidak dihapus dan masih dibahas bersama, tetapi **data profil arsitek kini ada di `architect_profiles`**; jangan baca profil dari kolom lama. Kolom harga dikelola fitur pencarian/pemesanan.
- Pesan error dan teks antarmuka memakai Bahasa Indonesia.

## 4. Yang masih menunggu fitur Anda

- Menu "Segera hadir" di sidebar admin: Paket Jasa (kemungkinan Sandro), Pemesanan dan Pembayaran (Azra), Laporan (kemungkinan Azra). Kabari nama route yang dipakai agar sidebar menautkannya.
- View lama admin milik Anda (`paketjasa`, `laporan`, `manajemenpemesanan`, `manajemenpembayaran`) sudah dihapus pada Fase C (K-08); isinya bisa diambil lagi dengan `git show 04d9964^:<path>` sebagai acuan.
- Logout hanya POST (`POST /logout`, form dengan `@csrf`); `GET /logout` tidak ada. Berkas PHP mentah lama yang memanggil `logout.php` sudah dihapus pada Fase C (K-08).
- Nomor telepon arsitek ditandai "Hanya terlihat oleh pengguna yang sudah masuk." di halaman Profil Saya: halaman publik/pencarian jangan menampilkan `phone` ke tamu.
- `docs/referensi-ui/` belum ada di repo (dibutuhkan iterasi 3).
