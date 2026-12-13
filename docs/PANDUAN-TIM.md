# Panduan Tim Teman Arsitek

Terakhir diperbarui: Iterasi 5 (2026-12-04)

Untuk Sandro dan Azra yang membangun fitur di atas repo ini. Isi panduan ini hanya yang benar-benar ada di kode saat ini. Hal yang belum ada ditandai "belum tersedia".

Kode kini dikelompokkan per modul di `app/Modules/<Modul>/`. Peta modul ada di `docs/MODULES.md`; setiap modul punya `README.md` berisi pemilik, FR, rute, tabel, event, dan status.

### Setelah kirim gambar dan video di chat konsultasi (13-12-2026)

```bash
php artisan migrate        # 1 migrasi baru: kolom attachment_* di consultation_messages
```

- Form chat kini `multipart/form-data` dengan input `attachment` (opsional): gambar JPG/PNG maksimal 5 MB, video MP4/WEBM/MOV maksimal 20 MB (`teman_arsitek.consultation.attachment_*`). Pesan boleh hanya lampiran tanpa teks.
- Berkas disimpan privat di `storage/app/private/consultation-attachments/{id konsultasi}/` dan dibuka lewat `GET /konsultasi/{id}/pesan/{pesan}/lampiran` (API: `GET /api/v1/consultation/consultations/{id}/messages/{pesan}/attachment`), hanya untuk klien dan arsitek peserta.
- Respons pesan (polling dan API) punya kunci baru `attachment` (`null` bila tanpa lampiran). Detail di README Consultation.
- **Chat bisa kirim PDF dan Word (14-12-2026):** lampiran percakapan konsultasi dan bubble chat kini menerima PDF, DOC, dan DOCX (maks. 10 MB, `attachment_document_*` di `config/teman_arsitek.php`) selain gambar dan video. PDF dibuka di tab baru, berkas Word diunduh dengan nama aslinya. Tanpa migrasi baru.
- **Footer selalu di dasar layar (14-12-2026):** `panel.css` membuat `body.panel` yang punya `> .site-footer` menjadi flex kolom dan `main` mengisi sisa tinggi, jadi footer tidak lagi naik ke tengah di halaman kosong (mis. Pesanan Saya/Pembayaran tanpa data). Tidak perlu mengubah view modul.
- **Tampilan publik dirombak (14-12-2026):** judul memakai font serif **Fraunces** (`--font-display`, dimuat di `partials/panel-head`), isi tetap Inter; `.page-title`/`.section-title`/`.brand` otomatis serif. Dropdown di `.form-group` kini bergaya sama dengan input. Kelas baru di `public.css`: `.public-card__eyebrow`, `.dimension` (ornamen garis ukur), `.reveal` (muncul saat digulir, CSS saja, menghormati reduced-motion); kartu publik terangkat saat disorot. Footer publik lengkap (Shared `layouts/public.blade.php`). Beranda dan Tentang Kami (Catalog) memakai `public/style/catalog-home.css`; Tentang Kami pindah ke layout publik. `DemoPng` (Shared) kini menghasilkan ilustrasi rumah bernuansa pasir, bukan gradasi hijau: jalankan seeder ulang di DB lokal masing-masing kalau ingin gambar demo baru. Perubahan Shared ini perlu persetujuan ketiga pemilik.
- **Warna kembali ke palet asli Teman Arsitek (14-12-2026):** token di `public/style/panel.css` sekarang cokelat kayu `#673d20` (utama), cokelat muda `#a6703a` (`--color-accent`), krem `#d8d0c7` (`--color-header`, latar header), latar `#f5f5f5`; footer cokelat dengan garis cokelat muda; halaman masuk/daftar bergradasi cokelat. Ini perubahan **Shared** (`panel.css`, `auth.css`, `partials/panel-head.blade.php`) — perlu persetujuan ketiga pemilik sebelum masuk `main`. Pakai `var(--color-...)`, jangan menulis hex hijau lama.
- **Bubble chat mengambang:** klien dan arsitek yang masuk melihat bulatan avatar obrolan konsultasi yang berjalan di pojok layar semua halaman publik/arsitek (kecuali halaman percakapan penuh). Ditempel oleh modul Consultation lewat view composer; layout Shared tidak diubah. Endpoint daftar: `GET /konsultasi/obrolan`.
- Jam di semua halaman konsultasi tampil dalam WIB (`teman_arsitek.consultation.display_timezone`); database tetap UTC.
- Batas unggah PHP XAMPP bawaan 40 MB (`upload_max_filesize`, `post_max_size`), cukup untuk video 20 MB.

### Setelah PR Fase C di-merge

Sandro dan Azra, di branch masing-masing:

```bash
git fetch origin && git merge origin/main
composer dump-autoload
php artisan migrate:fresh --seed   # hanya di database LOKAL
```

Lihat `.env` dulu: `DB_HOST` dan `DB_DATABASE` harus database lokal Anda (CLAUDE.md §3a).

### Setelah PR iterasi 5 di-merge

Sandro dan Azra, di branch masing-masing:

```bash
git fetch origin && git merge origin/main
composer dump-autoload
php artisan migrate        # 4 migrasi baru: consultations, consultation_messages, favorites, reviews
php artisan db:seed        # HANYA di database LOKAL; aman diulang
php artisan storage:link   # abaikan jika sudah ada
```

- Cek `.env` dulu (`DB_HOST`, `DB_DATABASE` harus database lokal). Di database bersama hanya `php artisan migrate`.
- `DatabaseSeeder` kini berurutan Auth, Architect, Location, Category, CatalogDemo, Portfolio, ConsultationDemo, EngagementDemo (K-15). Kedua seeder baru hanya memakai akun demo standar dan paket/desain dari `CatalogDemoSeeder`, jadi `db:seed` harus dijalankan dengan seluruh urutan itu.
- Ringkasan K-15 dan berkas `Shared` yang disentuh (menunggu review ketiga pemilik) ada di `docs/decisions.md`.

#### Data demo konsultasi dan ulasan (iterasi 5)

Konsultasi (`ConsultationDemoSeeder`, 9 baris; dilewati bila `klien@` sudah punya konsultasi):

| Klien | Arsitek | Topik | Status |
|---|---|---|---|
| `klien@` | `arsitek@` | Renovasi dapur rumah tipe 45 | selesai (6 pesan) |
| `klien@` | `arsitek1@` | Rumah tumbuh di lahan 6 x 15 m | berlangsung; 1 pesan arsitek belum dibaca ("1 baru") |
| `klien@` | `arsitek@` | Desain fasad rumah dua lantai | menunggu tanggapan |
| `klien1@` | `arsitek@` | Konsultasi tata letak kos-kosan | menunggu pembayaran |
| `klien2@` | `arsitek1@` | Rumah di Lembang | ditolak |
| `klien3@` | `arsitek@` | Perluasan kamar tidur | selesai |
| `klien4@` | `arsitek1@` | Desain carport | selesai |
| `klien@` | `arsitek@` / tanpa arsitek | Tanya Singkat biaya dan perizinan | dijawab sistem (2, memakai kuota `klien@`) |

Favorit dan ulasan (`EngagementDemoSeeder`): `klien@` menyimpan 2 desain (Tropis Dago, Kontemporer Cimahi) dan arsitek `arsitek@`; `klien1@` menyimpan `arsitek@`. Ulasan `arsitek@`: bintang 5 (`klien@`) dan 4 (`klien3@`), rata-rata "4,5". Ulasan bintang 2 untuk `arsitek1@` (`klien4@`) disembunyikan admin ("Memuat nomor telepon pribadi.").

Alur demo yang bisa dicoba:

1. `klien@`: profil `arsitek@` (tombol Ajukan Konsultasi, Tanya Singkat, Simpan ke Favorit, ulasan 4,5), `/tanya-singkat` (sisa kuota), `/konsultasi` (lencana "1 baru"), `/favorit`.
2. `klien@` dan `arsitek1@` di dua peramban: buka chat aktif, kirim pesan, muncul di sisi lain dalam 10 detik (polling).
3. `arsitek@`: `/arsitek/konsultasi`, terima atau tolak pengajuan "Desain fasad rumah dua lantai"; klien yang diterima berstatus menunggu pembayaran.
4. `admin@`: `/admin/konsultasi` tab Menunggu pembayaran, tekan "Tandai DP diterima (sementara)" pada kos-kosan; lalu `/admin/ulasan` (sembunyikan/pulihkan).
5. `klien@`: konsultasi selesai dengan `arsitek@` menampilkan tautan "Beri ulasan" ke form ulasan (ulasan demo `klien@` sudah ada, jadi isinya bisa diubah).

### Setelah PR iterasi 4 di-merge

Sandro dan Azra, di branch masing-masing:

```bash
git fetch origin && git merge origin/main
composer dump-autoload
php artisan migrate        # 7 migrasi baru: locations, categories, designs, design_images, services, location_id profil, data acuan
php artisan db:seed        # HANYA di database LOKAL; aman diulang
php artisan storage:link   # abaikan jika sudah ada
```

- Migrasi data acuan mengisi 42 lokasi dan 7 kategori, jadi cukup `php artisan migrate`, aman di database bersama (hanya perintah maju). `db:seed` tetap hanya untuk database lokal (CLAUDE.md §3a).
- `DatabaseSeeder` kini berurutan Auth, Architect, Location, Category, CatalogDemo, Portfolio. Lokasi dan kategori sudah terisi oleh migrasi (seeder-nya hanya menjamin keberadaan), jadi memanggilnya setelah Architect aman (K-14 C9).
- Profil arsitek lama tidak diisi `location_id` otomatis (hanya seeder demo). Arsitek lama yang sudah `verified` tidak muncul pada filter lokasi sampai mengubah profilnya dan memilih lokasi (K-14, P-09).

### Setelah PR iterasi 3 di-merge

Sandro dan Azra, di branch masing-masing:

```bash
git fetch origin && git merge origin/main
composer dump-autoload
php artisan migrate        # database LOKAL; migrasi baru: portofolio + hapus kolom lama users (K-09)
php artisan db:seed        # aman diulang: hanya mengisi yang belum ada
php artisan storage:link   # abaikan jika sudah ada
```

Tidak perlu `migrate:fresh`. Di database bersama hanya `php artisan migrate` (CLAUDE.md §3a); sebelum itu cek kolom lama `users` (K-09.3).

Catatan XAMPP: unggahan gambar portofolio sampai 10 foto x 5 MB. Di `php.ini` set `upload_max_filesize` minimal `5M` dan `post_max_size` minimal `55M`, lalu restart Apache. Alasannya, 10 foto x 5 MB bisa mencapai 50 MB dalam satu permintaan, sehingga `post_max_size` harus minimal `55M` (bawaan XAMPP hanya `40M`); jika tidak, halaman 413 muncul. Unggahan yang melebihi `post_max_size` menampilkan halaman 413 (web) atau JSON 413 (API).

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

`php artisan storage:link` wajib dijalankan sekali: foto profil arsitek dan gambar portofolio disimpan di disk `public` (`storage/app/public/architect-photos` dan `portfolio-images`) dan ditampilkan lewat `public/storage`.

Desain hi-fi dan wireframe ada di `docs/desain/` (SVG, bisa dibuka di browser atau diimpor ke Figma).

### Akun demo (hasil `db:seed`)

Kata sandi semua akun demo: `password123` (K-06). Seeder ada di `app/Modules/Auth/database/seeders/`, `app/Modules/Architect/database/seeders/`, `app/Modules/Catalog/database/seeders/`, `app/Modules/Portfolio/database/seeders/`, `app/Modules/Consultation/database/seeders/`, dan `app/Modules/Engagement/database/seeders/` (data konsultasi, favorit, dan ulasan: lihat "Data demo konsultasi dan ulasan" di atas); modul lain memakai akun ini, tidak membuat akun demo sendiri.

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

Portofolio demo (`PortfolioSeeder`, gambar PNG gradasi di `portfolio-images`):

| Akun | Portofolio |
|---|---|
| `arsitek@temanarsitek.test` | 5: 3 `approved` (Rumah Tropis Antapani, Renovasi Rumah Cigadung, Kafe Teras Kopi), 1 `pending` (Rumah Dua Lantai Cicaheum), 1 `rejected` (dengan alasan penolakan) |
| `arsitek1@temanarsitek.test` | 2 `approved` |
| `arsitek2@temanarsitek.test` | 1 `pending` (profilnya masih `pending`, jadi tidak tampil publik) |

Total 8 portofolio, 5 di antaranya `approved`. Halaman publik `/arsitek` menampilkan `arsitek@` dan `arsitek1@`.

Desain dan paket demo (`CatalogDemoSeeder`, gambar PNG gradasi di `design-images`, 2 sampai 3 per desain; hanya mengisi arsitek yang belum punya desain atau paket):

| Akun | Paket | Desain |
|---|---|---|
| `arsitek@temanarsitek.test` | 4: Konsultasi Desain 60 Menit (Rp 250.000), Desain Denah 2D (mulai dari Rp 3.500.000), Desain 3D Eksterior dan Interior (Rp 8.000.000 sampai Rp 25.000.000), Gambar Kerja Lengkap (mulai dari Rp 15.000.000) | 6: 4 terbit (Minimalis Antapani, Tropis Dago, Industrial Buah Batu, Skandinavia Cigadung), 1 draf (Klasik Setiabudi), 1 disembunyikan admin (Modern Arcamanik, alasan watermark) |
| `arsitek1@temanarsitek.test` | 2: Konsultasi Online 45 Menit (Rp 200.000), Paket Desain Rumah Tumbuh (mulai dari Rp 5.000.000) | 3 terbit (Kontemporer Cimahi, Modern Lahan Sempit, Tropis Lembang) |
| `arsitek2@temanarsitek.test` | - | 1 terbit (Minimalis Jatinangor), tidak tampil publik karena profil `pending` |
| `arsitek.nonaktif@temanarsitek.test` | - | 1 terbit (Klasik Kemang), tidak tampil publik karena akun nonaktif |

Total 11 desain (7 tampil publik) dan 6 paket.

Nama dan email admin dibaca dari `config/teman_arsitek.php` (`admin`), kata sandi demo dari `demo.password`. Kunci `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` yang sudah ada kini **diabaikan**.

Catatan: database lokal lama mungkin masih berisi akun `admin@example.com` dan `test@example.com` (kata sandi `password`). `php artisan migrate:fresh --seed` di database **lokal** menghapusnya. Jangan menjalankannya di database bersama.

Seeder tidak menimpa akun yang sudah ada, hanya mengisi profil arsitek yang masih draf kosong, dan hanya mengisi portofolio arsitek yang belum punya portofolio, jadi aman dijalankan ulang.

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
// Pakai scope ini, jangan menulis ulang kondisinya (CLAUDE.md §3.8).
ArchitectProfile::publiclyVisible()->with('user')->paginate();

$profile->isPubliclyVisible();        // versi instance
```

Kolom profil: `bio`, `specialization`, `city`, `experience_years`, `phone`, `photo_url` (path relatif di disk `public`), `verification_status`, `submitted_at`. Hanya service milik Samuel yang mengubah status dan foto.

### c. Enum

`App\Modules\Shared\Enums\UserRole`: `client` (Klien, mencari dan memesan arsitek), `architect` (Arsitek, mengelola profil dan portofolio), `admin` (Admin, hanya dibuat lewat seeder; tidak bisa dipilih saat registrasi). Method yang ada: `label()`, `registrable()`, `registrationHint()`, `homeRoute()`.

`App\Modules\Auth\Enums\UserStatus`: `active` (boleh login) dan `inactive` (login ditolak).

`App\Modules\Architect\Enums\VerificationStatus`: `draft` (Draf), `pending` (Menunggu verifikasi), `verified` (Terverifikasi), `rejected` (Ditolak). Method: `label()`, `shortLabel()`, `badgeVariant()`, `canBeEditedByOwner()`, `canBeSubmitted()`. Kontrak: **hanya arsitek berstatus `verified` dengan akun `active` yang boleh muncul di pencarian dan boleh dipesan.** Profil yang diubah setelah terverifikasi kembali ke `pending`.

`App\Modules\Architect\Enums\VerificationDecision`: `approved` (Disetujui), `rejected` (Ditolak), dipakai tabel `verification_logs`.

`App\Modules\Portfolio\Enums\PortfolioStatus`: `pending` (Menunggu tinjauan), `approved` (Disetujui), `rejected` (Ditolak). Method: `label()`, `shortLabel()`, `badgeVariant()`. Portofolio hanya tampil publik jika `approved` **dan** arsitek `publiclyVisible()` (`Portfolio::publiclyVisible()`).

`App\Modules\Portfolio\Enums\BuildingType`: `residential`, `rental`, `commercial`, `interior`, `renovation`, `other`. Method: `label()`, `options()`.

Jangan menulis string peran/status literal di kode aplikasi; pakai enum.

### d. Foreign key

- Ke arsitek: `architect_profiles.id` (bukan `users.id`), mis. `$table->foreignId('architect_id')->constrained('architect_profiles');`. Tabelnya sudah ada.
- Ke klien: `users.id`.
- Ke portofolio: `portfolios.id` ada, tetapi **tidak dipakai Booking**: pesanan merujuk `architect_profiles.id` (K-04, desain dan portofolio dua entitas berbeda).

### d2. Foreign key untuk Azra (iterasi 4)

- `bookings.service_package_id` mengarah ke `services.id` (model `Catalog\Models\ServicePackage`). Paket kini bisa dihapus permanen (P-18); ketika `bookings` dibuat, ganti hapus menjadi nonaktif (`is_active`) di `ServicePackageService`.
- `bookings.design_id` mengarah ke `designs.id`, opsional (pesanan boleh berangkat dari desain di katalog).
- Pesanan tetap merujuk `architect_profiles.id` (K-05).

### e. Slot Blade

Sidebar admin `app/Modules/Shared/resources/views/partials/admin-sidebar.blade.php` sudah ada. Menu Pemesanan, Pembayaran, dan Laporan tampil sebagai "Segera hadir" (tidak bisa diklik) sampai route dengan nama berikut terdaftar; setelah itu otomatis menjadi tautan, tanpa mengubah partial:

| Menu | Nama route |
|---|---|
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

Halaman profil publik arsitek (`/arsitek/{id}`) bisa diisi modul lain lewat kontrak `App\Modules\Architect\Contracts\PublicProfileSlots` (bukan `@push`, K-13 P-13). Daftarkan view Anda di `boot()` provider modul:

```php
use App\Modules\Architect\Contracts\PublicProfileSlots;

public function boot(): void
{
    parent::boot();

    $this->app->make(PublicProfileSlots::class)
        ->register(PublicProfileSlots::LAYANAN_HARGA, 'catalog::public.layanan-harga');
}
```

View yang didaftarkan menerima variabel `$profile` (`ArchitectProfile`). Slot yang tersedia:

| Slot | Konstanta | Dipakai untuk | Jika kosong |
|---|---|---|---|
| `layanan-harga` | `LAYANAN_HARGA` | layanan dan rentang harga (Catalog) | bagian disembunyikan |
| `ulasan` | `ULASAN` | ulasan dan peringkat (Engagement) | bagian disembunyikan |
| `profil-aksi` | `PROFIL_AKSI` | tombol aksi utama di kartu ringkasan (Consultation / Booking) | tombol nonaktif "Segera hadir" |
| `kartu-harga` | `KARTU_HARGA` | harga "Mulai dari" di kartu arsitek pada daftar | disembunyikan |
| `kartu-rating` | `KARTU_RATING` | rating "4,5 (2)" di kartu arsitek (Engagement, iterasi 5) | disembunyikan |

`PublicProfileSlots::extendCardQuery(Closure)` (iterasi 5): modul yang mengisi slot kartu boleh menambah `withAvg`/`withCount` pada `PublicArchitectService::cardQuery()` agar datanya ikut satu query (tanpa N+1). Engagement memakainya untuk `rating_average` dan `rating_count`; kartu di `/arsitek`, tab Arsitek `/cari`, dan Favorit Saya memakainya otomatis. `profil-aksi` kini diisi Consultation (Ajukan Konsultasi, Tanya Singkat) dan Engagement (Simpan ke Favorit); `ulasan` diisi Engagement.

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
| Kartu arsitek (daftar/hasil pencarian) | `<x-architect::architect-card :profile="$profile" />` |
| Kartu portofolio | `<x-portfolio::portfolio-card :portfolio="$portfolio" />` (muat `coverImage` dan `withCount('images')`) |

Tabel: `<div class="data-table-wrap"><table class="data-table">…</table></div>`, beri `data-label` di setiap `<td>` supaya di ponsel tampil sebagai kartu. Konfirmasi aksi: `<form data-confirm="Yakin?">`.

Halaman publik (tanpa login) memakai layout `shared::layouts.public` (`@extends('shared::layouts.public')`, gaya `public/style/public.css`); halaman panel tetap `shared::layouts.admin` dan `shared::layouts.architect`.

### g. Event

Kelas di `app/Modules/<Modul>/Events/`, dipancarkan setelah transaksi commit (`ShouldDispatchAfterCommit`). Dengarkan lewat Listener Anda, jangan memanggil service modul Samuel untuk "mengintip" status.

| Event | Properti | Kapan |
|---|---|---|
| `Architect\Events\ArchitectVerified` | profil, admin | admin memverifikasi arsitek |
| `Architect\Events\ArchitectRejected` | profil, admin, alasan | admin menolak verifikasi |
| `Portfolio\Events\PortfolioApproved` | portofolio, admin | admin menyetujui portofolio |
| `Portfolio\Events\PortfolioRejected` | portofolio, admin, alasan | admin menolak portofolio |
| `Consultation\Events\ConsultationRequested` | konsultasi | klien mengajukan konsultasi berbayar |
| `Consultation\Events\ConsultationAnswered` | konsultasi | arsitek menerima atau menolak (status pada model membedakan) |
| `Consultation\Events\ConsultationCompleted` | konsultasi | klien menyelesaikan konsultasi aktif (pemicu pelunasan untuk Payment; usulan CLAUDE.md §3.6) |

Belum ada listener bawaan.

### h. Rute iterasi 3

| Nama | Method dan URI | Akses |
|---|---|---|
| `architect.public.index` | GET `/arsitek` | publik |
| `architect.public.show` | GET `/arsitek/{id}` | publik (404 jika tidak `publiclyVisible()`) |
| `architect.public.preview` | GET `/arsitek/halaman-publik` | arsitek |
| `portfolio.index` | GET `/arsitek/portofolio` | arsitek |
| `portfolio.create` | GET `/arsitek/portofolio/tambah` | arsitek |
| `portfolio.store` | POST `/arsitek/portofolio` | arsitek |
| `portfolio.edit` | GET `/arsitek/portofolio/{portfolio}/ubah` | arsitek |
| `portfolio.update` | PUT `/arsitek/portofolio/{portfolio}` | arsitek |
| `portfolio.destroy` | DELETE `/arsitek/portofolio/{portfolio}` | arsitek |
| `portfolio.public.show` | GET `/portofolio/{id}` | publik (404 jika belum `approved` atau arsitek tidak tampil) |
| `admin-dashboard.portfolios.index` | GET `/admin/portofolio` | admin |
| `admin-dashboard.portfolios.show` | GET `/admin/portofolio/{portfolio}` | admin |
| `admin-dashboard.portfolios.approve` | POST `/admin/portofolio/{portfolio}/setujui` | admin |
| `admin-dashboard.portfolios.reject` | POST `/admin/portofolio/{portfolio}/tolak` | admin |
| `admin.dashboard` | GET `/admin/dashboard` | admin (statistik, grafik, antrean) |

API (token Bearer, tanpa nama rute):

| Method dan URI | Akses |
|---|---|
| GET, POST `/api/v1/portfolio/portfolios` | arsitek |
| GET, PUT, DELETE `/api/v1/portfolio/portfolios/{portfolio}` | arsitek (PUT multipart: POST + `_method=PUT`) |
| GET `/api/v1/admin-dashboard/stats` | admin |
| GET `/api/v1/admin-dashboard/portfolios`, `/{portfolio}` | admin |
| POST `/api/v1/admin-dashboard/portfolios/{portfolio}/approve`, `/reject` | admin |
| GET `/api/v1/architect/architects`, `/{architectProfile}` | publik |

Koleksi lengkap dengan contoh permintaan ada di `docs/TemanArsitek.postman_collection.json`.

### h2. Kontrak dan rute iterasi 4

Kontrak baca baru (modul pemilik tetap menulis datanya sendiri):

- `Catalog\Models\Design::publiclyVisible()`: desain terbit dan arsitek `publiclyVisible()`. Jangan menulis ulang kondisinya.
- `Architect\Services\PublicArchitectService::cardQuery()`: query kartu arsitek publik, dipakai ulang oleh `Search`.
- `Catalog\Support\CatalogFilterOptions`: pilihan lokasi dan kategori untuk form filter dan form desain.
- `Architect\Contracts\PublicProfileSlots::eagerLoad()`: modul yang mengisi slot kartu mendaftarkan relasi yang perlu di-eager load (mencegah N+1).
- `Catalog\Support\Rupiah`: format dan rentang rupiah (calon dipindah ke `Shared` bila Azra butuh).
- Komponen Blade `<x-catalog::design-card :design="$design" />` untuk kartu desain.
- Enum baru: `Catalog\Enums\DesignStatus` (`draft`, `published`, `hidden`), `LocationType` (`kota`, `kabupaten`), `ServicePackageType` (`consultation`, `project`).
- Profil arsitek kini memakai `architect_profiles.location_id` (K-03, P-09); `city` hanya salinan label lokasi.

| Nama | Method dan URI | Akses |
|---|---|---|
| `home` | GET `/` | publik (hero cari, kategori, desain terbaru) |
| `search.index` | GET `/cari` | publik (tab desain dan arsitek, filter, urutan) |
| `catalog.public.designs.show` | GET `/desain/{design}` | publik (404 jika tidak `publiclyVisible()`) |
| `catalog.designs.index` / `create` / `store` / `edit` / `update` / `destroy` | `/arsitek/desain` | arsitek |
| `catalog.packages.index` / `create` / `store` / `edit` / `update` / `destroy` | `/arsitek/layanan` | arsitek |
| `catalog.admin.categories.*` | `/admin/kategori` | admin |
| `catalog.admin.locations.*` | `/admin/lokasi` | admin |
| `catalog.admin.designs.index` / `show` / `hide` / `restore` | `/admin/desain` | admin (moderasi) |

`/gallery` dialihkan permanen ke `/cari`. Slot sidebar admin "Paket Jasa" dihapus; slot katalog memakai `catalog.admin.*`.

API (token Bearer untuk bagian `me` dan `admin`):

| Method dan URI | Akses |
|---|---|
| GET `/api/v1/catalog/locations`, `/categories`, `/designs/{design}`, `/architects/{architectProfile}/packages` | publik |
| GET, POST `/api/v1/catalog/me/designs`; GET, PUT, DELETE `/me/designs/{design}` | arsitek (multipart: POST + `_method=PUT`) |
| GET, POST `/api/v1/catalog/me/packages`; GET, PUT, DELETE `/me/packages/{package}` | arsitek |
| `/api/v1/catalog/admin/categories`, `/admin/locations` (GET, POST, PUT, DELETE) | admin |
| GET `/api/v1/catalog/admin/designs`, `/{design}`; POST `/{design}/hide`, `/restore` | admin |
| GET `/api/v1/search/designs`, `/architects` | publik |

Koleksi Postman: folder "Catalog v1" dan "Search v1".

### h3. Kontrak dan rute iterasi 5

**Untuk Azra (Payment dan Booking):**

- Kontrak `App\Modules\Consultation\Contracts\ConsultationBilling`: `findAwaitingPayment(int $id): ?Consultation` (konsultasi berbayar berstatus `awaiting_payment`) dan `markPaid(int $id): Consultation` (menjadi `active`, mengisi `paid_at`/`started_at`, pesan sistem; transaksi + `lockForUpdate`). Dasar tagihan = `Consultation::price` (salinan `price_min` paket) dan `downPayment()` = 50% (`DOWN_PAYMENT_PERCENT` sementara; pindahkan ke `payment.down_payment_percent` bila sudah ada). `markPaid` tidak mengirim event; pemicunya listener `PaymentVerified` milik Payment.
- Event `ConsultationRequested`, `ConsultationAnswered`, dan `ConsultationCompleted` (pemicu pelunasan, klien yang menutup). `ConsultationCompleted` baru diusulkan, belum ada di CLAUDE.md §3.6.
- **Sementara:** admin punya tombol "Tandai DP diterima (sementara)" di `/admin/konsultasi` (rute `consultation.admin.mark-paid`, API `POST /api/v1/consultation/admin/consultations/{id}/mark-paid`). Hapus rute, tombol, dan method controller itu saat Payment merilis verifikasi DP (daftar lengkap ada di README Consultation).
- Flag `config('teman_arsitek.consultation.require_payment')` (bawaan `true`): bila `false`, konsultasi yang diterima arsitek langsung `active` tanpa pembayaran.
- Kelayakan ulasan: `Booking` mendaftarkan implementasi `Engagement\Contracts\ReviewEligibilityCheck` (`allows(User $client, ArchitectProfile $architect): bool`) di `register()` provider-nya sendiri, tanpa mengubah Engagement, mis. true bila klien punya pesanan selesai dengan arsitek itu:

```php
$this->app->tag([PesananSelesaiReviewCheck::class], ReviewEligibilityCheck::TAG);
```

**Untuk Sandro dan Azra:** menu klien ("Konsultasi Saya", "Favorit Saya") tampil di topbar `shared::layouts.public` hanya untuk peran klien dan hanya jika rutenya ada; tambahkan item serupa lewat array `$clientMenu` di layout itu (berkas `Shared`, minta persetujuan). Klien tidak punya panel.

| Nama | Method dan URI | Akses |
|---|---|---|
| `consultation.quick.create` / `store` | GET, POST `/tanya-singkat` (`?arsitek={id}`) | klien |
| `consultation.client.index` | GET `/konsultasi` (`?status=open\|closed\|all`) | klien |
| `consultation.client.create` / `store` | GET, POST `/konsultasi/ajukan/{architect}` | klien |
| `consultation.client.cancel` / `complete` | POST `/konsultasi/{consultation}/batalkan`, `/selesaikan` | klien pemilik |
| `consultation.show` | GET `/konsultasi/{consultation}` | klien atau arsitek peserta |
| `consultation.messages.index` / `store` | GET (JSON polling), POST `/konsultasi/{consultation}/pesan` | peserta |
| `consultation.architect.index` / `accept` / `reject` | GET `/arsitek/konsultasi`, POST `/{consultation}/terima`, `/tolak` | arsitek |
| `consultation.admin.index` / `mark-paid` | GET `/admin/konsultasi`, POST `/{consultation}/tandai-dibayar` (sementara) | admin |
| `engagement.favorites.index` | GET `/favorit` (`?type=designs\|architects`) | klien |
| `engagement.favorites.designs.store` / `destroy` | POST, DELETE `/favorit/desain/{design}` | klien |
| `engagement.favorites.architects.store` / `destroy` | POST, DELETE `/favorit/arsitek/{architectProfile}` | klien |
| `engagement.reviews.index` | GET `/arsitek/{architectProfile}/ulasan` | publik |
| `engagement.reviews.edit` / `save` | GET `/arsitek/{architectProfile}/ulasan/tulis`, PUT `/arsitek/{architectProfile}/ulasan` | klien yang layak |
| `engagement.admin.reviews.index` / `hide` / `restore` | GET `/admin/ulasan`, POST `/{id}/sembunyikan`, `/pulihkan` | admin |

`/arsitek/konsultasi` dan `/arsitek/{architectProfile}/ulasan` tidak bentrok dengan `/arsitek/{id}` (profil publik) karena rute statis didaftarkan lebih dulu dan parameter id dibatasi angka.

API (token Bearer), prefiks `/api/v1/consultation` dan `/api/v1/engagement`:

| Method dan URI | Akses |
|---|---|
| GET `consultation/quick-questions/quota`; POST `consultation/quick-questions` | klien |
| GET, POST `consultation/consultations`; POST `/{id}/cancel`, `/complete` | klien (GET juga arsitek: kotak masuk) |
| POST `consultation/consultations/{id}/accept`, `/reject` | arsitek |
| GET `consultation/consultations/{id}`; GET, POST `/{id}/messages` | peserta |
| GET `consultation/admin/consultations`; POST `/{id}/mark-paid` (sementara) | admin |
| GET `engagement/favorites`; POST, DELETE `favorites/designs/{design}`, `favorites/architects/{architectProfile}` | klien |
| GET `engagement/architects/{architectProfile}/reviews` | publik |
| PUT `engagement/reviews/architects/{architectProfile}` | klien yang layak |
| GET `engagement/admin/reviews`; POST `/{id}/hide`, `/restore` | admin |

Koleksi Postman: folder "Consultation v1" dan "Engagement v1".

### i. Header

`app/Modules/Shared/resources/views/components/header.blade.php` dipakai bersama. Blok login lama sudah diganti satu baris `@include('shared::partials.auth-nav')` (tombol Masuk/Daftar atau nama user, Dasbor, Keluar). Untuk menambah menu, tambahkan tautan di `header.blade.php` itu di luar baris `@include` itu, dan kabari dulu karena berkas ini milik bersama. Jangan ubah `partials/auth-nav.blade.php` (modul `Shared`).

## 3. Aturan

- Jangan mengubah migration yang sudah ada; buat migration baru.
- Jangan mengubah berkas di modul milik orang lain (`app/Modules/<Modul>/`); tulis usulan di `docs/requests/<tanggal>-<modul-tujuan>.md`. Modul Samuel: `Auth`, `Architect`, `Portfolio`, `AdminDashboard`. `Shared` (enum peran, middleware peran, layout, komponen Blade, `resources/views/errors`) hanya diubah dengan persetujuan ketiganya. Berkas milik Samuel di luar `app/Modules`: `config/teman_arsitek.php`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `public/style/{auth,panel}.css`, `public/js/panel.js`, `docs/laporan`. `database/seeders/DatabaseSeeder.php` hanya memanggil seeder modul; tambahkan seeder modul Anda sesuai urutan CLAUDE.md §3a (lihat `docs/MODULES.md`).
- Nilai peran untuk klien adalah `client`, bukan `user` atau `pelanggan`.
- Data profil arsitek ada di `architect_profiles`. Kolom lama di `users` sudah dihapus lewat migrasi (K-09); kolom harga dikelola fitur pencarian/pemesanan.
- Pesan error dan teks antarmuka memakai Bahasa Indonesia.

## 4. Yang masih menunggu fitur Anda

- Menu "Segera hadir" di sidebar admin: Pemesanan dan Pembayaran (Azra), Laporan (kemungkinan Azra). Paket Jasa sudah dihapus karena paket dikelola arsitek (K-14, P-16). Kabari nama route yang dipakai agar sidebar menautkannya.
- View lama admin milik Anda (`paketjasa`, `laporan`, `manajemenpemesanan`, `manajemenpembayaran`) sudah dihapus pada Fase C (K-08); isinya bisa diambil lagi dengan `git show 04d9964^:<path>` sebagai acuan.
- Logout hanya POST (`POST /logout`, form dengan `@csrf`); `GET /logout` tidak ada. Berkas PHP mentah lama yang memanggil `logout.php` sudah dihapus pada Fase C (K-08).
- Nomor telepon arsitek ditandai "Hanya terlihat oleh pengguna yang sudah masuk." di halaman Profil Saya: halaman publik/pencarian jangan menampilkan `phone` ke tamu.
- Slot `layanan-harga` dan `kartu-harga` di profil publik sudah diisi Catalog; `ulasan` dan `kartu-rating` diisi Engagement; `profil-aksi` diisi Consultation dan Engagement. Booking (Azra) menambahkan tombol pesan lewat slot `profil-aksi` yang sama.
- Azra: hapus rute/tombol sementara "Tandai DP diterima" (`consultation.admin.mark-paid`) dan sambungkan `ConsultationBilling::markPaid` ke `PaymentVerified` saat Payment rilis (lihat h3).
