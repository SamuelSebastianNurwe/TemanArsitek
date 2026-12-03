# Iterasi 4 — Katalog Desain, Layanan, dan Pencarian (Sandro) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyelesaikan FR Sandro bagian katalog dan pencarian: data lokasi/kategori (FR-14 bagian kategori & lokasi + moderasi konten desain), desain dan paket layanan milik arsitek (FR-12), detail desain (FR-07), layanan & harga di profil arsitek (FR-08), pencarian + filter + urutan (FR-02–FR-06), beranda/galeri berisi data nyata, serta K-03 (`architect_profiles.location_id`).

**Architecture:** Modul `Catalog` memiliki `locations`, `categories`, `services` (model `ServicePackage`), `designs`, `design_images` beserta seluruh aturan bisnisnya (service, policy, request) dan halaman arsitek/admin/publiknya. Modul `Search` tidak punya tabel; ia membaca model `Catalog` dan `Architect` hanya lewat scope publik (`Design::publiclyVisible()`, `PublicArchitectService::cardQuery()`) dan kontrak `CatalogFilterOptions`. Profil publik arsitek diisi lewat kontrak `PublicProfileSlots` yang sudah ada (ditambah registrasi eager load supaya tidak N+1). Perubahan modul Samuel (`Architect`) dan `Shared` dibatasi pada K-03, kontrak slot, menu, dan ikon.

**Tech Stack:** Laravel 12.41, PHP 8.2, Blade + `public/style/panel.css` + `public/style/public.css`, PHPUnit 11, Pint, MySQL lokal (`teman_arsitek_samuel`), SQLite `:memory:` untuk test. GD tidak terpasang.

**Spec:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf` (Tabel 3.4 FR-02–FR-08, FR-12, FR-14; Tabel 3.5 NFR-02 & 360 px; Tabel 3.8 UC-02 + alternatif A1/A2; Tabel 3.14 UC-08; Tabel 3.20 UC-14; §2.2.3 penyaringan berfaset AND + kata kunci pada judul/deskripsi/nama; Gambar 3.11–3.13) · `docs/decisions.md` K-03, K-04, K-05, K-07, K-11, K-12 · `docs/plans/2026-12-03-iterasi3-portofolio-profil-publik-admin.md` (pola Portfolio, `PublicProfileSlots`) · `docs/ui-profil-arsitek.md`. Tidak ada SVG hi-fi untuk layar Sandro di `docs/desain/`; tata letak mengikuti deskripsi Gambar 3.11–3.13 dan komponen panel yang ada.

---

## Keputusan perencana

Dicatat di sini dan, pada Task 14, di `docs/decisions.md` sebagai **K-14** (status: Menunggu persetujuan Sandro; dikerjakan Samuel atas dasar K-12).

| # | Keputusan | Alasan |
|---|---|---|
| P-01 | Desain **tidak** melalui persetujuan admin sebelum tampil. Arsitek memilih status `draft` atau `published`; admin bisa **menyembunyikan** desain terbit dengan alasan (`hidden`) dan memulihkannya. Desain tampil publik jika `published` **dan** arsiteknya `publiclyVisible()`. | K-04 ("tidak wajib"); FR-14 TA "memoderasi konten" dipenuhi dengan takedown; arsitek sudah diverifikasi sebelum tampil. |
| P-02 | Arsitek berperan `architect` dan akun aktif boleh mengelola desain dan paket apa pun status verifikasinya (sama P-01 iterasi 3); visibilitas publik tetap dijaga scope. | Konsisten dengan portofolio; arsitek bisa menyiapkan katalog sebelum diverifikasi. |
| P-03 | Rentang harga desain (`price_min`, `price_max`, wajib, rupiah bulat) = **perkiraan biaya jasa desain** untuk desain itu, bukan biaya bangun; ditampilkan "Mulai dari Rp X" di kartu dan rentang penuh di detail + catatan "Harga bersifat indikatif dan bukan penawaran resmi." | TA batasan masalah (harga indikatif); K-05 (penawaran final di `Booking`). Label bisa diganti Sandro tanpa ubah skema. |
| P-04 | Spesifikasi desain opsional: `building_area`, `land_area` (m²), `floors`, `bedrooms`, `bathrooms`. Desain **tidak** punya kolom lokasi; filter lokasi desain = lokasi arsitek (K-03.5). | UC-08 (judul, kategori, lokasi, harga, deskripsi, foto); ERD TA tidak terbaca di teks. |
| P-05 | Tabel `services` dipakai apa adanya (K-11), model bernama `ServicePackage` (`$table = 'services'`) agar tidak rancu dengan folder `Services/`. Kolom: `type` (`consultation`/`project`), `name`, `description`, `price_min`, `price_max` (nullable), `is_active`. Konsultasi = harga tetap (`price_max` wajib kosong); proyek = "Mulai dari" (`price_max` kosong) atau rentang. Maks `catalog.max_packages_per_architect` (10) paket per arsitek. | K-05. |
| P-06 | `locations`: `name` tanpa awalan ("Bandung") + `type` (`kota`/`kabupaten`) + `province`; label tampilan "Kota Bandung". Unik (`type`, `name`). `categories`: `name` unik + `slug` unik (diperbarui saat nama diubah) + `description`. | Kota & Kabupaten Bandung/Bogor/Bekasi dst. bernama sama; slug dipakai di query string pencarian. |
| P-07 | Data acuan lokasi & kategori dimasukkan oleh **migrasi data** yang memanggil `LocationSeeder` + `CategorySeeder` (idempoten). Seeder yang sama juga dipanggil `DatabaseSeeder`. Konsekuensi: setiap DB test sudah berisi data acuan — test tidak boleh mengasumsikan tabel kosong. | `db:seed` dilarang di DB bersama (CLAUDE.md §3a); tanpa data acuan form profil/desain tidak bisa dipakai di sana. Sekaligus menjawab urutan seeder: lokasi sudah ada sebelum `ArchitectProfileSeeder`, jadi urutan §3a (Auth → Architect → Catalog → Portfolio) tetap. |
| P-08 | Timestamp migrasi iterasi ini `2026_12_03_3000xx` (sesudah migrasi iterasi 3). `locations`/`categories` tidak dibuat "paling awal" secara harfiah karena belum ada tabel lama yang merujuknya; migrasi Architect `location_id` diberi timestamp sesudah `locations`. | CLAUDE.md §3a.3 (urutan FK) terpenuhi; migrasi lama tidak diedit. |
| P-09 | K-03: form profil mengganti input teks "Kota domisili" dengan pilihan `location_id` (wajib sebelum mengajukan). `ArchitectProfileService` menyalin label lokasi ke `city` saat disimpan (denormalisasi sementara) sehingga tampilan/pencarian admin yang memakai `city` tidak berubah. Profil lama tanpa `location_id` tidak di-backfill otomatis (seeder demo saja); ganti nama lokasi oleh admin tidak menyalin ke `city`. | K-03.3–4; migrasi tidak boleh membaca tabel modul lain dengan query mentah (§3.2). |
| P-10 | Kontrak `PublicProfileSlots` ditambah `eagerLoad(string $relation)` / `eagerLoads()`; `PublicArchitectService` menerapkannya di daftar, profil, dan `cardQuery()` (query kartu yang dipakai ulang `Search`). Catalog mendaftarkan `activeServices`. Bagian desain di profil memakai view composer Catalog (satu query per halaman profil). | Slot `kartu-harga` dirender per kartu; tanpa eager load terjadi N+1 dan test `preventLazyLoading` iterasi 3 gagal. |
| P-11 | Relasi lintas modul ditambahkan langsung di `ArchitectProfile` (`location`, `designs`, `publishedDesigns`, `servicePackages`, `activeServices`), sama seperti relasi `portfolios` iterasi 3. | Membaca lewat relasi Eloquent diizinkan (§3.2); Samuel pemilik `Architect`. |
| P-12 | Pencarian publik (tamu boleh) di `/cari`, dengan tab **Desain** (default) dan **Arsitek**. Desain: kata kunci pada judul, deskripsi, nama arsitek. Arsitek: kata kunci pada nama & keahlian; kategori = punya desain terbit di kategori itu; harga = punya paket aktif di rentang. Semua filter AND. | FR-02 "desain dan arsitek"; §2.2.3; BPMN to-be menampilkan hasil sebelum login. UC-02 menyebut klien login, tetapi pembatasan itu tidak menambah nilai untuk pencarian katalog publik. |
| P-13 | Filter harga = **irisan rentang**: desain cocok jika `price_max >= harga_min` dan `price_min <= harga_max`; paket memakai `[price_min, COALESCE(price_max, price_min)]`. Urutan: `newest` (`published_at` desc), `price_asc` (`price_min` asc), `price_desc` (`price_max` desc); arsitek diurutkan dengan harga mulai terendah paket aktif (tanpa paket di akhir), `newest` = profil terbaru. Pemecah seri `id` desc. | Rentang indikatif; hasil deterministik untuk test. |
| P-14 | Parameter query pencarian berbahasa Inggris: `q`, `location` (id), `category` (slug), `min_price`, `max_price`, `sort` (`newest`/`price_asc`/`price_desc`), `type` (`designs`/`architects`). Input harga menerima "Rp 150.000.000" (karakter non-digit dibuang sebelum validasi). Galat validasi web → kembali ke `/cari` tanpa parameter dengan pesan + isian lama (tanpa loop redirect). | Konsisten dengan API; UC-02 A1. |
| P-15 | `/gallery` (rute `gallery`) dialihkan permanen ke `/cari`; beranda `/` ditulis ulang dengan `shared::layouts.public` (hero + form cari, kategori, desain terbaru, ajakan ke daftar arsitek). `rumah`, `denah`, `desaininterior`, `tentangkami` **tidak diubah** (masih layout lama; ditinjau Sandro). Menu publik "Galeri Desain" diganti "Cari Desain" → `search.index`. | K-07.1 (URL & nama rute lama tetap); ruang lingkup. |
| P-16 | Admin mengelola kategori, lokasi, dan moderasi desain dari rute milik `Catalog` (`catalog.admin.*`, URI `/admin/kategori`, `/admin/lokasi`, `/admin/desain`) dengan `shared::layouts.admin`. Hapus kategori/lokasi yang masih dipakai ditolak dengan pesan (FK `restrictOnDelete` sebagai pengaman). Slot sidebar "Paket Jasa" (`admin.service-packages`) dihapus karena paket dikelola arsitek (K-05). | CLAUDE.md §1.1 (FR-14 Sandro → `Catalog`); §3.1. |
| P-17 | Penyimpanan gambar desain memakai kelas Catalog sendiri (`DesignImageStorage`), bukan `PortfolioImageStorage`. Format rupiah di `Catalog\Support\Rupiah` (calon dipindah ke `Shared` bila Azra butuh). | Batas modul (§3.4); perubahan `Shared` minimal. |
| P-18 | Paket boleh dihapus permanen pada iterasi ini (belum ada `bookings`). Saat `Booking` merujuk `services.id`, Azra/Sandro mengganti hapus menjadi nonaktif. | YAGNI; dicatat di README dan PANDUAN. |

## Global Constraints

- Kerjakan di branch `samuel`. Jangan membuat branch/worktree lain (CLAUDE.md §6).
- **Baseline test = hasil `php artisan test` saat mulai** (iterasi 3 masih diselesaikan). Catat angkanya di awal Task 1; setiap task: jumlah test ≥ task sebelumnya dan 0 gagal.
- **Jangan menjalankan `migrate`, `migrate:*`, `db:seed`, `db:wipe` terhadap MySQL** di iterasi ini (izin ditolak sistem). Verifikasi skema hanya lewat `php artisan test` (SQLite `:memory:` + `RefreshDatabase`). Perintah DB dicantumkan untuk Samuel di Task 14.
- Migrasi baru saja (tidak mengedit yang ada), masing-masing dengan `down()` benar:
  - `app/Modules/Catalog/database/migrations/2026_12_03_300000_create_locations_table.php`
  - `app/Modules/Catalog/database/migrations/2026_12_03_300001_create_categories_table.php`
  - `app/Modules/Catalog/database/migrations/2026_12_03_300002_insert_reference_locations_and_categories.php` (`down()` menghapus baris dengan nama/slug dari seeder)
  - `app/Modules/Architect/database/migrations/2026_12_03_300003_add_location_id_to_architect_profiles_table.php`
  - `app/Modules/Catalog/database/migrations/2026_12_03_300004_create_services_table.php`
  - `app/Modules/Catalog/database/migrations/2026_12_03_300005_create_designs_table.php`
  - `app/Modules/Catalog/database/migrations/2026_12_03_300006_create_design_images_table.php`
- Tanpa dependensi composer/npm baru. `composer.json` psr-4: `App\\Modules\\Catalog\\Database\\Factories\\` → `app/Modules/Catalog/database/factories/`, `App\\Modules\\Catalog\\Database\\Seeders\\` → `app/Modules/Catalog/database/seeders/`.
- Test berkas palsu: GD tidak ada → `UploadedFile::fake()->create('x.jpg', 10, 'image/jpeg')` (bukan `->image()`); berkas > 5 MB: `->create('besar.jpg', 5121, 'image/jpeg')`. Selalu `Storage::fake('public')`.
- Unggah gambar desain: disk `public`, folder `config('teman_arsitek.uploads.design_image_dir')`; aturan per berkas `['required', 'file', 'mimes:'.config('teman_arsitek.uploads.image_mimes'), 'max:'.config('teman_arsitek.uploads.max_image_kb')]`. Berkas baru disimpan sebelum transaksi dan dihapus bila transaksi gagal; berkas lama dihapus setelah commit (pola `PortfolioService`).
- Kunci config baru di `config/teman_arsitek.php` (tanpa `env()`):
  ```php
  'uploads' => [/* yang ada */, 'design_image_dir' => 'design-images'],
  'catalog' => [
      'primary_province' => 'Jawa Barat',
      'max_design_images' => 10,
      'max_price' => 100_000_000_000,
      'max_area_m2' => 100_000,
      'max_floors' => 10,
      'max_rooms' => 20,
      'max_packages_per_architect' => 10,
      'home_latest_designs' => 8,
      'other_designs_limit' => 4,
      'profile_designs_limit' => 6,
  ],
  'search' => ['per_page' => 12, 'keyword_max_length' => 100],
  ```
- Enum (`App\Modules\Catalog\Enums`), semua punya `label()`; yang ber-badge punya `badgeVariant()`:
  - `LocationType`: `City='kota'` "Kota", `Regency='kabupaten'` "Kabupaten".
  - `ServicePackageType`: `Consultation='consultation'` "Konsultasi berbayar", `Project='project'` "Paket proyek".
  - `DesignStatus`: `Draft='draft'` "Draf" `neutral`, `Published='published'` "Terbit" `success`, `Hidden='hidden'` "Disembunyikan admin" `danger`; `static architectChoices(): list<self>` = `[Draft, Published]`.
  - `App\Modules\Search\Enums\SearchSort`: `Newest='newest'` "Terbaru", `PriceAsc='price_asc'` "Termurah", `PriceDesc='price_desc'` "Termahal". `SearchType`: `Designs='designs'` "Desain", `Architects='architects'` "Arsitek".
- Rute web baru (`->whereNumber()` untuk semua `{design}`, `{servicePackage}`, `{category}`, `{location}`):
  | Nama | Method & URI | Middleware |
  |---|---|---|
  | `catalog.designs.index` / `.create` / `.store` | GET `/arsitek/desain`, GET `/arsitek/desain/tambah`, POST `/arsitek/desain` | `auth`, `role:architect` |
  | `catalog.designs.edit` / `.update` / `.destroy` | GET `/arsitek/desain/{design}/ubah`, PUT/DELETE `/arsitek/desain/{design}` | sama |
  | `catalog.packages.index` / `.create` / `.store` | GET `/arsitek/layanan`, GET `/arsitek/layanan/tambah`, POST `/arsitek/layanan` | sama |
  | `catalog.packages.edit` / `.update` / `.destroy` | GET `/arsitek/layanan/{servicePackage}/ubah`, PUT/DELETE `/arsitek/layanan/{servicePackage}` | sama |
  | `catalog.public.designs.show` | GET `/desain/{design}` | publik |
  | `catalog.admin.categories.index` / `.store` / `.edit` / `.update` / `.destroy` | GET/POST `/admin/kategori`, GET `/admin/kategori/{category}/ubah`, PUT/DELETE `/admin/kategori/{category}` | `auth`, `role:admin` |
  | `catalog.admin.locations.*` (5 aksi sama) | `/admin/lokasi`, `/admin/lokasi/{location}/ubah`, `/admin/lokasi/{location}` | sama |
  | `catalog.admin.designs.index` / `.show` | GET `/admin/desain`, GET `/admin/desain/{design}` | sama |
  | `catalog.admin.designs.hide` / `.restore` | POST `/admin/desain/{design}/sembunyikan`, POST `/admin/desain/{design}/pulihkan` | sama |
  | `search.index` | GET `/cari` | publik |
  | `home` (tetap) | GET `/` → `Catalog\Http\Controllers\Web\HomeController` | publik |
  | `gallery` (tetap) | GET `/gallery` → `Route::permanentRedirect` ke `/cari` | publik |
  Rute `rumah`, `denah`, `desaininterior`, `tentangkami` tidak diubah.
- Rute API baru (tanpa nama; berkas rute menulis `v1/<modul>`):
  - publik: GET `/api/v1/catalog/locations`, GET `/api/v1/catalog/categories`, GET `/api/v1/catalog/designs/{design}`, GET `/api/v1/catalog/architects/{architectProfile}/packages`, GET `/api/v1/search/designs`, GET `/api/v1/search/architects`.
  - `auth.token` + `role:architect`: GET/POST `/api/v1/catalog/me/designs`, GET/PUT/DELETE `/api/v1/catalog/me/designs/{design}` (PUT multipart = POST + `_method=PUT`); GET/POST `/api/v1/catalog/me/packages`, GET/PUT/DELETE `/api/v1/catalog/me/packages/{servicePackage}`.
  - `auth.token` + `role:admin`: GET/POST `/api/v1/catalog/admin/categories`, PUT/DELETE `/api/v1/catalog/admin/categories/{category}`; sama untuk `locations`; GET `/api/v1/catalog/admin/designs`, GET `.../designs/{design}`, POST `.../designs/{design}/hide`, POST `.../designs/{design}/restore`.
- Bentuk respons API: `{"message": ..., "data": ...}`; koleksi = `Resource::collection($paginator)->additional(['message' => 'OK'])`; buat = 201; hapus = 200 dengan pesan Indonesia; 404 = `{"message": "Data tidak ditemukan."}` (handler yang ada).
- Pesan 403 kebijakan: `'Anda tidak memiliki akses ke fitur ini.'`. Middleware `active` tidak ditulis ulang di grup baru.
- Kata kunci pencarian di mana pun memakai `Shared\Support\LikePattern::contains()` + `ESCAPE` seperti `VerificationService::paginate`.
- Aturan visibilitas tidak pernah ditulis ulang: arsitek → `ArchitectProfile::publiclyVisible()`; desain → `Design::publiclyVisible()` (Task 3).
- Teks UI & pesan galat Bahasa Indonesia; format rupiah lewat `Rupiah` (Task 3).
- Setiap task: `php artisan test` hijau, `./vendor/bin/pint --test` bersih, lalu commit. Pesan commit diawali tag modul dan diakhiri baris kosong + `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`:
  `git commit -m "[Catalog] ..." -m "Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"`
- DoD per FR (CLAUDE.md §5): feature test berhasil + validasi gagal + 401 (API) / redirect login (web) + 403; README modul (FR → Selesai + berkas test); baris black-box di `docs/testing/Catalog.md` (ID `CT-xx`) dan `docs/testing/Search.md` (ID `SR-xx`) dengan kolom `| ID | FR | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil aktual | Status |`; "Hasil aktual" = `Sesuai (otomatis: \`KelasTest::test_x\`)` + Status `Lulus`; cek peramban = `Menunggu cek manual`. Perubahan `Shared` → catat di deskripsi PR (review ketiga pemilik).

## Review Focus

- **Harga diketik dengan titik/"Rp"** ("Rp 150.000.000", "150.000.000") di form desain, paket, dan filter pencarian: tersimpan/terfilter sebagai 150000000, bukan galat "harus angka" → test di Task 5, Task 7, Task 11.
- **Parameter pencarian rusak** (`min_price` > `max_price`, `location=999999`, `category=tidak-ada`, `sort=acak`, `page=99`, `q` berisi `%`/`_`): pesan Indonesia (web: kembali ke `/cari` dengan isian lama; API: 422), bukan 500, loop redirect, atau semua data → test di Task 11.
- **Desain/arsitek yang tidak lagi publik** (desain draf/disembunyikan, arsitek pending/ditolak/dinonaktifkan setelah desainnya terbit): hilang dari pencarian, beranda, profil, kartu harga, dan detail/API → 404 → test di Task 8, Task 10, Task 11, Task 13.
- **Hapus kategori/lokasi yang masih dipakai** (oleh desain/profil arsitek): ditolak dengan pesan berisi jumlah pemakai, data utuh, bukan 500 dari FK → test di Task 9.
- **N+1 setelah slot Catalog terdaftar**: daftar `/arsitek`, profil `/arsitek/{id}`, `/cari` (kedua tab), dan beranda tetap lulus di bawah `Model::preventLazyLoading()`; test iterasi 3 `PublicProfileWebTest::test_index_and_show_have_no_n_plus_one` tetap hijau → test di Task 2, Task 8, Task 11, Task 12, Task 13.

---

## Struktur berkas (ringkas)

```
app/Modules/Catalog/
  Enums/{LocationType,ServicePackageType,DesignStatus}.php                                  (T1, T3)
  Models/{Location,Category,ServicePackage,Design,DesignImage}.php                           (T1, T3)
  Contracts/CatalogFilterOptions.php, Services/FilterOptionsService.php                      (T1)
  Support/{Rupiah,DesignImageStorage}.php                                                    (T3, T4)
  Services/{DesignService,ServicePackageService,PublicDesignService,CategoryService,
            LocationService,DesignModerationService}.php                                     (T4, T7, T8, T9, T10)
  Policies/{DesignPolicy,ServicePackagePolicy}.php                                           (T4, T7)
  Http/Requests/..., Http/Controllers/{Web,Api}/..., Http/Resources/...                      (T1, T5–T10, T13)
  resources/views/{designs,packages,public,admin,slots,components}/..., home.blade.php       (T5–T10, T13)
  database/{migrations,factories,seeders}/...                                                (T1, T3, T14)
  routes/{web,api}.php
app/Modules/Search/
  Enums/{SearchSort,SearchType}.php, Support/SearchCriteria.php, Http/Requests/SearchRequest.php,
  Services/{DesignSearchService,ArchitectSearchService}.php, Http/Controllers/{Web,Api}/SearchController.php,
  resources/views/index.blade.php, routes/{web,api}.php                                      (T11, T12)
app/Modules/Architect/ (K-03, kontrak slot, cardQuery, relasi)                               (T2, T3)
app/Modules/Shared/ (menu arsitek, menu publik, sidebar admin, ikon tag/map-pin)             (T5, T9, T11)
docs/testing/{Catalog,Search}.md
```

---

### Task 1: [Catalog] Lokasi dan kategori: skema, data acuan, model, opsi filter

**Files:**
- Create: migrasi `300000`, `300001`, `300002` (Global Constraints); `app/Modules/Catalog/Enums/LocationType.php`; `app/Modules/Catalog/Models/{Location,Category}.php`; `app/Modules/Catalog/database/factories/{LocationFactory,CategoryFactory}.php`; `app/Modules/Catalog/database/seeders/{LocationSeeder,CategorySeeder}.php`; `app/Modules/Catalog/Contracts/CatalogFilterOptions.php`; `app/Modules/Catalog/Services/FilterOptionsService.php`; `app/Modules/Catalog/Http/Controllers/Api/ReferenceDataController.php`; `app/Modules/Catalog/Http/Resources/{LocationResource,CategoryResource}.php`; `app/Modules/Catalog/routes/api.php`
- Modify: `composer.json`, `config/teman_arsitek.php` (semua kunci baru), `app/Modules/Catalog/CatalogServiceProvider.php` (bind kontrak), `app/Modules/Catalog/README.md`
- Test: `tests/Feature/Catalog/ReferenceDataTest.php`, `tests/Unit/Catalog/CatalogEnumsTest.php`

**Interfaces:**
- Tabel `locations`: `id`; `name` string(100); `type` enum(`kota`,`kabupaten`); `province` string(80); timestamps; unique `['type','name']`; index `['province','name']`.
- Tabel `categories`: `id`; `name` string(60) unique; `slug` string(80) unique; `description` string(255) nullable; timestamps.
- `Location`: `$fillable = ['name','type','province']`; cast `type` → `LocationType`; `label(): string` (`"{$this->type->label()} {$this->name}"`); `architectProfiles(): HasMany` (`ArchitectProfile`, `location_id`); scope `scopeOrdered(Builder)` = provinsi utama (`catalog.primary_province`) dulu (`orderByRaw('province = ? desc', [...])`), lalu `province`, `type`, `name`.
- `Category`: `$fillable = ['name','slug','description']`; `designs(): HasMany` (ditambahkan di Task 3); `getRouteKeyName()` tetap `id`.
- `LocationSeeder::LOCATIONS`: `array<string, list<array{0: LocationType, 1: string}>>` per provinsi; `run()` memakai `firstOrCreate(['type','name'], ['province'])`. Isi:
  - Jawa Barat — Kabupaten: Bandung, Bandung Barat, Bekasi, Bogor, Ciamis, Cianjur, Cirebon, Garut, Indramayu, Karawang, Kuningan, Majalengka, Pangandaran, Purwakarta, Subang, Sukabumi, Sumedang, Tasikmalaya; Kota: Bandung, Banjar, Bekasi, Bogor, Cimahi, Cirebon, Depok, Sukabumi, Tasikmalaya (27).
  - DKI Jakarta — Kota: Jakarta Pusat, Jakarta Utara, Jakarta Barat, Jakarta Selatan, Jakarta Timur. Banten — Kota: Tangerang, Tangerang Selatan. Jawa Tengah — Kota: Semarang. DI Yogyakarta — Kota: Yogyakarta; Kabupaten: Sleman. Jawa Timur — Kota: Surabaya, Malang. Bali — Kota: Denpasar. Sumatera Utara — Kota: Medan. Sulawesi Selatan — Kota: Makassar (total 42).
- `CategorySeeder::CATEGORIES`: Minimalis, Modern, Tropis, Klasik, Industrial, Skandinavia, Kontemporer (slug `Str::slug`); `firstOrCreate(['slug'])`.
- Migrasi `300002`: `up()` = `(new LocationSeeder)->run(); (new CategorySeeder)->run();` `down()` = hapus baris yang nama/slug-nya ada di kedua konstanta.
- `interface CatalogFilterOptions { /** @return array<string, Collection<int, Location>> */ public function locationsByProvince(): array; /** @return Collection<int, Category> */ public function categories(): Collection; }` — implementasi `FilterOptionsService` (urut `Location::ordered()`, kategori `name`), singleton di `CatalogServiceProvider::register()`.
- Factory: `LocationFactory` (`name` = `'Uji '.fake()->unique()->numerify('####')`, `type` acak, `province` `'Jawa Barat'`); `CategoryFactory` (`name` = `'Kategori Uji '.fake()->unique()->numerify('####')`, `slug` dari nama).
- API publik: GET `/api/v1/catalog/locations` → `LocationResource` (`id`, `name`, `type`, `type_label`, `province`, `label`), tanpa paginasi, urut `ordered()`; GET `/api/v1/catalog/categories` → `CategoryResource` (`id`, `name`, `slug`, `description`).

- [ ] **Step 1: Catat baseline** — `php artisan test` → catat jumlah test lulus di catatan task.
- [ ] **Step 2: Tulis test yang gagal**
  - `ReferenceDataTest::test_reference_data_is_inserted_by_migration`: `Location::count() === 42`; `Location::where(['type' => 'kota', 'name' => 'Bandung'])->exists()` dan `['type' => 'kabupaten', 'name' => 'Bandung']` keduanya ada; `Category::pluck('slug')` memuat `minimalis`, `tropis`, `industrial` (7 total).
  - `test_seeders_are_idempotent`: jalankan `LocationSeeder` + `CategorySeeder` lagi → jumlah tetap 42 / 7.
  - `test_reference_migration_down_removes_only_seeded_rows`: buat `Location::factory()` tambahan; `require` migrasi `300002` → `down()` → `Location::count() === 1`, `Category::count() === 0`; `up()` → 43 / 7.
  - `test_location_label_and_order`: `Location::ordered()->first()->province === 'Jawa Barat'`; label kota Bandung `=== 'Kota Bandung'`.
  - `test_api_lists_locations_and_categories_publicly`: GET `/api/v1/catalog/locations` tanpa token → 200, `count(data) === 42`, `data.0.province === 'Jawa Barat'`, ada kunci `label`; GET `/api/v1/catalog/categories` → 7.
  - `test_filter_options_contract`: `app(CatalogFilterOptions::class)->locationsByProvince()` kunci pertama `'Jawa Barat'` berisi 27 lokasi.
  - `CatalogEnumsTest`: label `LocationType` ("Kota", "Kabupaten").
- [ ] **Step 3:** `composer dump-autoload` (tanpa peringatan psr-4); `php artisan test --filter="ReferenceDataTest|CatalogEnumsTest"` → FAIL.
- [ ] **Step 4:** Implementasikan migrasi, enum, model, factory, seeder, kontrak, controller API, config.
- [ ] **Step 5:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 6:** README Catalog: tabel `locations`, `categories` + kolom, migrasi data acuan (P-07), kontrak `CatalogFilterOptions`, rute API.
- [ ] **Step 7: Commit:** `[Catalog] tabel lokasi dan kategori, data acuan, dan API daftar lokasi/kategori`

---

### Task 2: [Architect] K-03 `location_id`, slot eager load, dan `cardQuery()`

**Files:**
- Create: migrasi `300003` (Architect)
- Modify: `app/Modules/Architect/Models/ArchitectProfile.php` (fillable `location_id`, relasi `location()`, `REQUIRED_FOR_SUBMISSION`: kunci `city` diganti `location_id` => `'Kota/kabupaten domisili'`), `Services/ArchitectProfileService.php`, `Http/Requests/UpdateArchitectProfileRequest.php`, `Http/Resources/ArchitectProfileResource.php`, `resources/views/profile.blade.php`, `Http/Controllers/Web/ProfileController.php` (kirim opsi lokasi), `Contracts/PublicProfileSlots.php`, `Support/PublicProfileSlotRegistry.php`, `Services/PublicArchitectService.php`, `database/factories/ArchitectProfileFactory.php`, `database/seeders/ArchitectProfileSeeder.php`, `README.md`
- Test: `tests/Feature/Architect/ArchitectLocationTest.php`, `tests/Feature/Architect/ProfileWebTest.php`, `tests/Feature/Architect/ProfileApiTest.php`, `tests/Feature/Architect/PublicProfileSlotsTest.php`, `tests/Feature/Auth/SeederTest.php`

**Interfaces:**
- Consumes: `Location`, `CatalogFilterOptions` (Task 1).
- Migrasi: `foreignId('location_id')->nullable()->after('city')->constrained('locations')->restrictOnDelete()`; `down()` = `dropConstrainedForeignId('location_id')`.
- `ArchitectProfile::location(): BelongsTo<Location>`.
- `UpdateArchitectProfileRequest`: hapus `city`; tambah `location_id` nullable|integer|`exists:locations,id`, pesan `location_id.exists` "Pilih kota/kabupaten dari daftar.", atribut "Kota/kabupaten domisili".
- `ArchitectProfileService::update()`: jika `location_id` ada di data, isi `city` dengan `Location::find(...)->label()` (P-09); `location_id` null → `city` null. `missingRequiredFields` memakai `location_id`.
- Form profil: `<select name="location_id">` dengan `<optgroup label="{provinsi}">` dari `CatalogFilterOptions::locationsByProvince()`, opsi pertama "Pilih kota/kabupaten", `required`.
- `ArchitectProfileResource`: tambah `location_id`, `location` (`{id, label}` bila dimuat). `PublicArchitectResource`: tambah `location` (`{id, label}`, whenLoaded); `city` tetap.
- `PublicProfileSlots`: tambah `eagerLoad(string $relation): void` dan `eagerLoads(): list<string>` (unik, urut pendaftaran).
- `PublicArchitectService`:
  - Baru `cardQuery(): Builder<ArchitectProfile>` = `ArchitectProfile::publiclyVisible()->with([...relasi kartu yang ada, 'location', ...$slots->eagerLoads()])->withCount([...hitungan karya yang ada])`.
  - `paginate()` memakai `cardQuery()` (urutan & paginasi tidak berubah).
  - `loadForDisplay()` menambah `location` dan `$slots->eagerLoads()` (`loadMissing`).
- `ArchitectProfileFactory`: state lengkap/verified mengisi `location_id => Location::factory()`; `city` tetap teks.
- `ArchitectProfileSeeder`: peta kota demo → lokasi: `Bandung`→(kota, Bandung), `Jatinangor`→(kabupaten, Sumedang), `Cianjur`→(kabupaten, Cianjur), `Bogor`→(kota, Bogor), `Jakarta Selatan`→(kota, Jakarta Selatan). Hanya mengisi `location_id` (+ `city` = label) bila `location_id` masih null dan lokasinya ada.

- [ ] **Step 1: Tulis test yang gagal**
  - `ArchitectLocationTest::test_column_and_relation`: `Schema::hasColumn('architect_profiles', 'location_id')`; profil dengan lokasi → `$p->location->label()`.
  - `test_location_in_use_cannot_be_deleted_at_db_level`: hapus `Location` yang dipakai profil → `QueryException`.
  - `test_migration_is_reversible`: `require` migrasi `300003`, `down()` → kolom hilang, `up()` → ada.
  - `ProfileWebTest::test_update_saves_location_and_copies_label_to_city`: PUT `/arsitek/profil` dengan `location_id` Kota Bandung → `location_id` tersimpan, `city === 'Kota Bandung'`.
  - `ProfileWebTest::test_unknown_location_is_rejected`: `location_id = 999999` → `assertSessionHasErrors(['location_id' => 'Pilih kota/kabupaten dari daftar.'])`.
  - `ProfileWebTest::test_submit_requires_location`: profil lengkap kecuali `location_id` → pengajuan gagal dengan galat `location_id` "Kota/kabupaten domisili wajib diisi sebelum mengajukan verifikasi.".
  - `ProfileWebTest::test_form_shows_location_select_grouped_by_province`: `assertSee('<optgroup label="Jawa Barat">', false)`, `assertSee('Kota Bandung')`.
  - Perbarui `completeData()`/data uji yang memakai `city` di `ProfileWebTest`, `ProfileApiTest` menjadi `location_id`.
  - `ProfileApiTest::test_update_accepts_location_id`: respons `data.location.label === 'Kota Bandung'`.
  - `PublicProfileSlotsTest::test_eager_loads_are_applied_to_index_and_show`: daftarkan `eagerLoad('location')` dua kali → `eagerLoads() === ['location']`; `Model::preventLazyLoading()`; GET `/arsitek` dan `/arsitek/{id}` → 200.
  - `SeederTest::test_demo_architect_has_location`: setelah `$this->seed()`, `arsitek@` → `location->label() === 'Kota Bandung'`.
- [ ] **Step 2:** `php artisan test --filter="ArchitectLocationTest|ProfileWebTest|ProfileApiTest|PublicProfileSlotsTest|SeederTest"` → test baru FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `PublicProfileWebTest::test_index_and_show_have_no_n_plus_one` dan test AdminDashboard yang membaca `city`). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Architect: kolom `location_id` (K-03), `city` = salinan label (P-09), `eagerLoad()` pada kontrak slot, `cardQuery()` sebagai kontrak baca untuk `Search`.
- [ ] **Step 6: Commit:** `[Architect] lokasi kota/kabupaten pada profil (K-03), eager load slot, dan cardQuery`

---

### Task 3: [Catalog] Skema desain dan paket layanan, model, scope publik, `Rupiah`

**Files:**
- Create: migrasi `300004`–`300006`; `app/Modules/Catalog/Enums/{ServicePackageType,DesignStatus}.php`; `app/Modules/Catalog/Models/{ServicePackage,Design,DesignImage}.php`; `app/Modules/Catalog/database/factories/{ServicePackageFactory,DesignFactory,DesignImageFactory}.php`; `app/Modules/Catalog/Support/Rupiah.php`
- Modify: `app/Modules/Catalog/Models/Category.php` (`designs()`), `app/Modules/Architect/Models/ArchitectProfile.php` (relasi P-11), README Catalog
- Test: `tests/Feature/Catalog/CatalogSchemaTest.php`, `tests/Unit/Catalog/CatalogEnumsTest.php`, `tests/Unit/Catalog/RupiahTest.php`

**Interfaces:**
- Tabel `services`: `id`; `architect_id` FK `architect_profiles` `cascadeOnDelete`; `type` enum(`consultation`,`project`); `name` string(120); `description` text nullable; `price_min` unsignedBigInteger; `price_max` unsignedBigInteger nullable; `is_active` boolean default true; timestamps; index `['architect_id','is_active']`.
- Tabel `designs`: `id`; `architect_id` FK `architect_profiles` `cascadeOnDelete`; `category_id` FK `categories` `restrictOnDelete`; `title` string(150); `description` text nullable; `price_min`, `price_max` unsignedBigInteger; `building_area`, `land_area` unsignedInteger nullable; `floors`, `bedrooms`, `bathrooms` unsignedTinyInteger nullable; `status` enum(`draft`,`published`,`hidden`) default `draft`; `published_at` timestamp nullable; `hidden_reason` text nullable; `hidden_at` timestamp nullable; `hidden_by` FK `users` nullable `nullOnDelete`; timestamps; index `['status','published_at']`, `['architect_id','status']`, `price_min`, `price_max`.
- Tabel `design_images`: `id`; `design_id` FK `designs` `cascadeOnDelete`; `image_url` string(255); `caption` string(200) nullable; `sort_order` unsignedSmallInteger default 0; timestamps; index `['design_id','sort_order']`.
- `ServicePackage` (`$table = 'services'`, `#[UseFactory]`): `$fillable = ['type','name','description','price_min','price_max','is_active']`; casts `type` → `ServicePackageType`, `is_active` → bool, harga → integer; `architectProfile(): BelongsTo` (`architect_id`); `scopeActive(Builder)`; `priceLabel(): string` — konsultasi `Rupiah::format(price_min)`; proyek tanpa max `"Mulai dari ".Rupiah::format(price_min)`; proyek dengan max `Rupiah::range(min, max)`.
- `Design` (`#[UseFactory]`; policy di Task 4): `$fillable = ['category_id','title','description','price_min','price_max','building_area','land_area','floors','bedrooms','bathrooms']`; `$attributes = ['status' => 'draft']`; casts `status` → `DesignStatus`, `published_at`/`hidden_at` → datetime, angka → integer. Relasi: `architectProfile()`, `category()`, `images()` (urut `sort_order`, `id`), `coverImage(): HasOne` (`ofMany(['sort_order' => 'min', 'id' => 'min'])`), `hider(): BelongsTo<User>` (`hidden_by`). Scope: `scopePublished(Builder)`, `scopeWithStatus(Builder, DesignStatus)`, `scopePubliclyVisible(Builder)` = published + `whereHas('architectProfile', fn ($q) => $q->publiclyVisible())`. Method: `isPubliclyVisible(): bool`, `coverUrl(): ?string`, `priceLabel(): string` (`Rupiah::range`), `startingPriceLabel(): string` (`"Mulai dari ".Rupiah::format(price_min)`).
- `DesignImage`: `$fillable = ['caption']`; `design(): BelongsTo`; `publicUrl(): string`.
- `ArchitectProfile` mendapat: `designs(): HasMany` (`Design`, `architect_id`), `publishedDesigns(): HasMany` (`designs()->published()->latest('published_at')->latest('id')`), `servicePackages(): HasMany` (`ServicePackage`, `architect_id`), `activeServices(): HasMany` (`servicePackages()->active()->orderBy('type')->orderBy('price_min')`).
- `Rupiah::format(int $amount): string` → `"Rp 1.500.000"` (`number_format($amount, 0, ',', '.')`); `Rupiah::range(int $min, ?int $max): string` → `"Rp 5.000.000 – Rp 15.000.000"`, atau satu nilai bila `$max` null / sama.
- Factory: `ServicePackageFactory` (default proyek, `architect_id => ArchitectProfile::factory()->verified()`, `price_min` 5.000.000, `price_max` null, aktif; state `consultation(int $price = 250_000)`, `inactive()`, `range(int $min, int $max)`); `DesignFactory` (default `Published`, `published_at => now()`, `architect_id` verified, `category_id => Category::factory()`, `price_min` 5.000.000–10.000.000, `price_max` = min + 10.000.000; state `draft()`, `hidden(string $reason = 'Gambar memuat watermark situs lain.')`, `withImages(int $count = 1)` (`image_url` `design-images/fake-{i}.jpg`)).

- [ ] **Step 1: Tulis test yang gagal**
  - `CatalogSchemaTest::test_tables_have_expected_columns` (`Schema::hasColumns` untuk ketiga tabel).
  - `test_deleting_design_cascades_images`; `test_deleting_architect_profile_cascades_designs_and_packages`; `test_category_in_use_cannot_be_deleted_at_db_level` (`QueryException`).
  - `test_publicly_visible_requires_published_and_visible_architect`: published milik verified+aktif (A), draft (B), hidden (C), published milik arsitek pending (D), published milik arsitek nonaktif (E) → `Design::publiclyVisible()->pluck('id')->all() === [A->id]`; `A->isPubliclyVisible()` true, `E` false.
  - `test_cover_image_is_lowest_sort_order`.
  - `test_architect_relations`: `publishedDesigns` hanya published (terbaru dulu); `activeServices` hanya aktif, konsultasi sebelum proyek.
  - `test_price_labels`: paket konsultasi 250000 → `"Rp 250.000"`; proyek 5000000 tanpa max → `"Mulai dari Rp 5.000.000"`; proyek 5–15 juta → `"Rp 5.000.000 – Rp 15.000.000"`; desain → `startingPriceLabel() === "Mulai dari Rp 5.000.000"`.
  - `RupiahTest`: `format(0) === 'Rp 0'`, `format(1500000) === 'Rp 1.500.000'`, `range(5, null) === 'Rp 5'`, `range(5, 5) === 'Rp 5'`.
  - `CatalogEnumsTest`: label/badge `DesignStatus`, `architectChoices()` = `[Draft, Published]`, label `ServicePackageType`.
- [ ] **Step 2:** `php artisan test --filter="CatalogSchemaTest|CatalogEnumsTest|RupiahTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 5:** README Catalog: tiga tabel + kolom, enum, scope `Design::publiclyVisible()` sebagai kontrak baca, model `ServicePackage` ↔ tabel `services` (P-05).
- [ ] **Step 6: Commit:** `[Catalog] tabel desain, gambar desain, dan paket layanan beserta model dan scope publik`

---

### Task 4: [Catalog] `DesignService`, penyimpanan gambar, dan policy (logika FR-12 desain)

**Files:**
- Create: `app/Modules/Catalog/Support/DesignImageStorage.php`, `app/Modules/Catalog/Services/DesignService.php`, `app/Modules/Catalog/Policies/DesignPolicy.php`
- Modify: `app/Modules/Catalog/Models/Design.php` (`#[UsePolicy(DesignPolicy::class)]`)
- Test: `tests/Feature/Catalog/DesignServiceTest.php`, `tests/Feature/Catalog/DesignPolicyTest.php`

**Interfaces:**
- `DesignImageStorage`: `store(UploadedFile $file): string` (gagal → `ValidationException(['images' => 'Foto gagal disimpan. Coba lagi.'])`); `deleteMany(array $paths): void`.
- `DesignService` (konstruktor: `DesignImageStorage`):
  - `create(ArchitectProfile $owner, array $data, array $images, array $captions = []): Design` — `$data` = 10 kolom fillable + `status` (`DesignStatus`, hanya `architectChoices()`); `Published` → `published_at = now()`.
  - `update(Design $design, array $data, array $newImages = [], array $captions = [], array $removeImageIds = []): Design` — `Hidden`: `status` di data diabaikan (tetap `Hidden`); `Draft`→`Published` mengisi `published_at = now()`; aturan gambar sama dengan `PortfolioService::update` (ID asing diabaikan; sisa < 1 → `['images' => 'Desain harus memiliki minimal 1 foto.']`; > `catalog.max_design_images` → `['images' => 'Maksimal 10 foto per desain.']`, angka dari config).
  - `delete(Design $design): void`.
  - `paginateForOwner(ArchitectProfile $owner, ?DesignStatus $status): LengthAwarePaginator` — `with(['category','coverImage'])`, `withCount('images')`, urut `updated_at` desc, `id` desc, `pagination.per_page`, `withQueryString()`.
  - `countForOwner(ArchitectProfile $owner): array<string,int>` — kunci `draft`, `published`, `hidden`, `all` (satu query GROUP BY).
- `DesignPolicy`: `view`/`update`/`delete` → allow jika `$user->architectProfile?->id === $design->architect_id`, selain itu deny `'Anda tidak memiliki akses ke fitur ini.'`.

- [ ] **Step 1: Tulis test yang gagal** (`Storage::fake('public')`, berkas `UploadedFile::fake()->create(...)`)
  - `test_create_published_sets_published_at_and_stores_files`; `test_create_draft_has_no_published_at`.
  - `test_publishing_draft_sets_published_at`: draft → update `status=Published` → `published_at` terisi.
  - `test_hidden_design_stays_hidden_on_update`: hidden → update `status=Published`, judul baru → status tetap `Hidden`, judul berubah, `hidden_reason` tetap.
  - `test_update_adds_and_removes_images`, `test_update_ignores_foreign_image_ids`, `test_update_cannot_remove_all_images`, `test_update_rejects_more_than_max_images` (`config(['teman_arsitek.catalog.max_design_images' => 2])`), `test_failed_transaction_removes_new_files` (`Design::saving(fn () => throw new RuntimeException('gagal'))` → `allFiles('design-images') === []`), `test_delete_removes_rows_and_files` — asersi seperti padanannya di `PortfolioServiceTest`.
  - `test_paginate_and_count_for_owner_only_include_own`.
  - `DesignPolicyTest`: pemilik allowed; arsitek lain & klien denied dengan pesan.
- [ ] **Step 2:** `php artisan test --filter="DesignServiceTest|DesignPolicyTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 5: Commit:** `[Catalog] DesignService, penyimpanan gambar desain, dan policy kepemilikan`

---

### Task 5: [Catalog] Halaman web "Desain Saya" (FR-12) + menu arsitek

**Files:**
- Create: `app/Modules/Catalog/Http/Requests/{StoreDesignRequest,UpdateDesignRequest,DesignIndexRequest}.php`, `app/Modules/Catalog/Http/Requests/Concerns/NormalizesRupiah.php`, `app/Modules/Catalog/Http/Controllers/Web/DesignController.php`, `app/Modules/Catalog/resources/views/designs/{index,form}.blade.php`, `docs/testing/Catalog.md`
- Modify: `app/Modules/Catalog/routes/web.php`, `app/Modules/Shared/resources/views/layouts/architect.blade.php` (**Shared**), README Catalog
- Test: `tests/Feature/Catalog/DesignWebTest.php`, `tests/Feature/Architect/ProfileWebTest.php` (menu)

**Interfaces:**
- Consumes: `DesignService`, `DesignPolicy` (Task 4); `CatalogFilterOptions::categories()` (Task 1).
- `trait NormalizesRupiah { protected function normalizeRupiah(string ...$fields): void }` — dipanggil di `prepareForValidation()`; untuk setiap field berisi string tidak kosong, buang semua karakter non-digit (`preg_replace('/\D+/', '', ...)`); dipakai juga Task 7.
- `StoreDesignRequest::rules()`: `title` required|string|max:150; `category_id` required|integer|exists:categories,id; `description` nullable|string|max:5000; `price_min` required|integer|min:1|max:`catalog.max_price`; `price_max` required|integer|gte:price_min|max:`catalog.max_price`; `building_area`, `land_area` nullable|integer|min:1|max:`catalog.max_area_m2`; `floors` nullable|integer|min:1|max:`catalog.max_floors`; `bedrooms`, `bathrooms` nullable|integer|min:0|max:`catalog.max_rooms`; `status` required + `Rule::in` nilai `DesignStatus::architectChoices()`; `images` required|array|min:1|max:`catalog.max_design_images`; `images.*` aturan unggah; `captions` nullable|array; `captions.*` nullable|string|max:200.
  Pesan: `title.required` "Judul desain wajib diisi.", `category_id.*` "Pilih kategori desain.", `price_min.required` "Harga minimum wajib diisi.", `price_max.required` "Harga maksimum wajib diisi.", `price_max.gte` "Harga maksimum tidak boleh lebih kecil dari harga minimum.", `price_*.integer` "Harga harus berupa angka rupiah.", `images.required`/`min` "Pilih minimal satu foto desain.", `images.max` "Maksimal :max foto per desain.", `images.*.mimes` "Format harus JPG atau PNG.", `images.*.max` "Ukuran foto maksimal 5 MB.", `images.*.uploaded` "Foto gagal diunggah. Pastikan ukurannya maksimal 5 MB.". Method `designData(): array` (fillable + `status` sebagai enum), `images()`, `captions()`.
- `UpdateDesignRequest extends StoreDesignRequest`: `images` nullable; `remove_image_ids` nullable|array, `.*` integer|distinct; `removeImageIds(): array<int>`.
- `DesignIndexRequest`: `status` nullable|in:draft,published,hidden,all; `status(): ?DesignStatus`; `statusParam(): string` default `'all'`.
- Controller tipis (`ownProfile` = `architectProfile()->firstOrFail()`): flash `store` "Desain disimpan.", `update` "Desain diperbarui.", `destroy` "Desain dihapus."; `edit`/`update`/`destroy` memakai `Gate::authorize`.
- View `catalog::designs.index` (layout `shared::layouts.architect`): judul "Desain Saya", subjudul "Desain yang terbit tampil di pencarian setelah profil Anda terverifikasi.", tombol "Tambah Desain", `<x-filter-tabs>` Semua/Terbit/Draf/Disembunyikan + jumlah; kartu: sampul lazy 4:3, `<x-status-badge>`, judul, "`{kategori} · {priceLabel}`", untuk hidden "Disembunyikan admin: {hidden_reason}"; "Ubah" + form DELETE "Hapus" (`data-confirm="Hapus desain ini beserta semua fotonya?"`); `<x-pagination>`; empty state "Belum ada desain. Tambahkan desain pertama Anda."; halaman di luar jangkauan "Halaman ini kosong." + tautan halaman 1.
- View `catalog::designs.form`: bagian "Informasi desain" (judul, kategori select, deskripsi), "Kisaran harga" (2 input `inputmode="numeric"`, bantuan "Perkiraan biaya jasa desain. Harga bersifat indikatif dan bukan penawaran resmi."), "Spesifikasi (opsional)" (luas bangunan m², luas tanah m², lantai, kamar tidur, kamar mandi), "Foto" (pola form portofolio: gambar lama + centang hapus, input multiple, "Foto pertama dipakai sebagai sampul"), "Status" radio "Simpan sebagai draf"/"Terbitkan" — untuk desain hidden diganti alert "Desain ini disembunyikan admin: {alasan}. Perubahan tetap disimpan, tetapi desain tidak tampil sampai dipulihkan admin.".
- Menu `layouts/architect` (Shared): sisipkan sebelum "Lihat Halaman Publik": `['Desain Saya', 'catalog.designs.index', 'home', 'catalog.designs.*']`, `['Layanan & Harga', 'catalog.packages.index', 'card', 'catalog.packages.*']` (yang kedua "Segera hadir" sampai Task 7).

- [ ] **Step 1: Tulis test yang gagal** (`DesignWebTest`)
  - `test_store_creates_design_and_redirects`: POST `/arsitek/desain` data valid + 2 foto, `status=published`, `price_min="Rp 5.000.000"`, `price_max="15.000.000"` → redirect `catalog.designs.index`, flash "Desain disimpan.", `price_min === 5000000`, `price_max === 15000000`, 2 gambar.
  - `test_store_validation_errors_keep_old_input`: tanpa kategori/harga/foto → galat `category_id`, `price_min`, `price_max`, `images`; `assertSessionHasInput('title')`; 0 desain.
  - `test_price_max_below_min_is_rejected` → `['price_max' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.']`.
  - `test_architect_cannot_choose_hidden_status` → galat `status`.
  - `test_store_rejects_image_over_5mb` → "Ukuran foto maksimal 5 MB.".
  - `test_index_lists_own_designs_with_tabs_and_hidden_reason`; `test_index_past_last_page_shows_back_link`.
  - `test_edit_update_and_destroy_by_owner`; `test_other_architect_gets_403` (edit, update, destroy).
  - `test_guest_redirected_to_login`; `test_client_and_admin_get_403`.
  - `ProfileWebTest::test_architect_menu_lists_catalog_pages`: `assertSee(route('catalog.designs.index'))`, teks "Desain Saya", "Layanan & Harga".
- [ ] **Step 2:** `php artisan test --filter="DesignWebTest|ProfileWebTest"` → FAIL.
- [ ] **Step 3:** Implementasikan. Rute `/arsitek/desain*` didaftarkan tanpa bentrok dengan `/arsitek/{architectProfile}` (`whereNumber`).
- [ ] **Step 4:** `php artisan route:list --path=arsitek` → rute desain + rute Architect lama utuh. `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Catalog: rute web desain, FR-12 (desain) → "Selesai (web)". `docs/testing/Catalog.md` (header seperti `docs/testing/Portfolio.md`) baris `CT-01`…`CT-07` (tambah terbit, harga dengan titik, kolom wajib, max < min, foto > 5 MB, daftar + alasan disembunyikan, arsitek lain 403) + `Menunggu cek manual` 360 px.
- [ ] **Step 6: Commit:** `[Catalog] halaman Desain Saya: tambah, ubah, hapus desain (FR-12) dan menu arsitek`

---

### Task 6: [Catalog] API desain milik arsitek (FR-12)

**Files:**
- Create: `app/Modules/Catalog/Http/Controllers/Api/DesignController.php`, `app/Modules/Catalog/Http/Resources/{DesignResource,DesignImageResource}.php`
- Modify: `app/Modules/Catalog/routes/api.php`, README Catalog, `docs/testing/Catalog.md`
- Test: `tests/Feature/Catalog/DesignApiTest.php`

**Interfaces:**
- Consumes: request & service Task 4–5.
- `DesignResource`: `id`, `title`, `description`, `category` (`CategoryResource`, whenLoaded), `price_min`, `price_max`, `price_label`, `building_area`, `land_area`, `floors`, `bedrooms`, `bathrooms`, `status`, `status_label`, `published_at`, `hidden_reason`, `cover_url`, `images_count` (whenCounted), `images` (`DesignImageResource`: `id`, `url`, `caption`, `sort_order`; whenLoaded), `updated_at`.
- Endpoint: `index` (filter `status` via `DesignIndexRequest`, paginasi), `store` 201 "Desain disimpan.", `show`, `update` "Desain diperbarui.", `destroy` 200 "Desain dihapus.".

- [ ] **Step 1: Tulis test yang gagal** (`DesignApiTest`): `test_index_lists_only_own_designs_with_status_filter`, `test_store_returns_201_with_images`, `test_store_validation_422_in_indonesian` (`assertJsonValidationErrors(['price_max' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.'])`), `test_update_via_post_method_put_multipart`, `test_destroy_removes_files`, `test_401_without_token`, `test_403_for_other_architect_client_and_admin`, `test_list_has_no_n_plus_one` (`Model::preventLazyLoading()`).
- [ ] **Step 2:** `php artisan test --filter=DesignApiTest` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 5:** README Catalog: rute API desain; FR-12 (desain) → "Selesai" + `DesignWebTest`, `DesignApiTest`. `docs/testing/Catalog.md` `CT-08`…`CT-10` (API tambah, API 422, API 401/403).
- [ ] **Step 6: Commit:** `[Catalog] API desain milik arsitek (FR-12)`

---

### Task 7: [Catalog] Paket layanan dan harga: service, policy, web + API (FR-12)

**Files:**
- Create: `app/Modules/Catalog/Services/ServicePackageService.php`, `app/Modules/Catalog/Policies/ServicePackagePolicy.php`, `app/Modules/Catalog/Http/Requests/StoreServicePackageRequest.php`, `app/Modules/Catalog/Http/Controllers/{Web,Api}/ServicePackageController.php`, `app/Modules/Catalog/Http/Resources/ServicePackageResource.php`, `app/Modules/Catalog/resources/views/packages/{index,form}.blade.php`
- Modify: `app/Modules/Catalog/Models/ServicePackage.php` (`#[UsePolicy]`), rute web & API, README Catalog, `docs/testing/Catalog.md`
- Test: `tests/Feature/Catalog/ServicePackageServiceTest.php`, `tests/Feature/Catalog/ServicePackageWebTest.php`, `tests/Feature/Catalog/ServicePackageApiTest.php`

**Interfaces:**
- `ServicePackageService`:
  - `create(ArchitectProfile $owner, array $data): ServicePackage` — `$data` = `type` (enum), `name`, `description`, `price_min`, `price_max`, `is_active`; konsultasi → `price_max = null`; jumlah paket ≥ `catalog.max_packages_per_architect` → `ValidationException(['name' => 'Maksimal 10 paket per arsitek.'])` (angka dari config).
  - `update(ServicePackage $package, array $data): ServicePackage` (aturan konsultasi sama).
  - `delete(ServicePackage $package): void` (P-18).
  - `listForOwner(ArchitectProfile $owner): Collection<int, ServicePackage>` (urut `type`, `price_min`, `id`).
- `ServicePackagePolicy`: sama dengan `DesignPolicy`.
- `StoreServicePackageRequest` (pakai `NormalizesRupiah`; dipakai juga untuk update): `type` required + `Rule::enum(ServicePackageType::class)`; `name` required|string|max:120; `description` nullable|string|max:1000; `price_min` required|integer|min:1|max:`catalog.max_price`; `price_max` nullable|integer|gte:price_min|max + `prohibited_if:type,consultation`; `is_active` boolean. Pesan: `type.*` "Pilih jenis paket.", `name.required` "Nama paket wajib diisi.", `price_min.required` "Harga wajib diisi.", `price_max.gte` "Harga maksimum tidak boleh lebih kecil dari harga minimum.", `price_max.prohibited_if` "Konsultasi berbayar memakai harga tetap; kosongkan harga maksimum.". `packageData(): array` (`is_active` default false bila checkbox tidak dikirim).
- Web (`shared::layouts.architect`): `catalog.packages.index` judul "Layanan & Harga", subjudul "Paket tampil di profil publik Anda. Harga paket proyek adalah acuan; nilai akhir disepakati lewat penawaran.", tabel/kartu: nama, jenis, `priceLabel()`, badge "Aktif"/"Nonaktif", Ubah/Hapus (`data-confirm="Hapus paket ini?"`); empty state "Belum ada paket. Tambahkan paket konsultasi atau paket proyek."; form: jenis (radio), nama, deskripsi, harga (label "Harga" untuk konsultasi; "Harga mulai dari" + "Harga maksimum (opsional)" untuk proyek — keduanya selalu dirender, teks bantuan menjelaskan), checkbox "Tampilkan di profil". Flash: "Paket disimpan.", "Paket diperbarui.", "Paket dihapus.".
- API `/api/v1/catalog/me/packages`: `index` (tanpa paginasi), `store` 201, `show`, `update`, `destroy`. `ServicePackageResource`: `id`, `type`, `type_label`, `name`, `description`, `price_min`, `price_max`, `price_label`, `is_active`.

- [ ] **Step 1: Tulis test yang gagal**
  - `ServicePackageServiceTest`: `test_consultation_price_max_is_forced_null`, `test_limit_per_architect` (`config([... => 2])`, paket ke-3 → `ValidationException` key `name`), `test_list_for_owner_orders_and_scopes`.
  - `ServicePackageWebTest`: `test_store_project_package_with_dotted_price` (`price_min="Rp 3.500.000"` → 3500000), `test_consultation_with_max_price_is_rejected` (pesan `prohibited_if`), `test_required_fields`, `test_inactive_when_checkbox_missing`, `test_update_and_destroy_by_owner`, `test_other_architect_403`, `test_guest_redirected_client_admin_403`.
  - `ServicePackageApiTest`: `test_crud_flow`, `test_422`, `test_401_without_token`, `test_403_for_other_architect_and_client`.
- [ ] **Step 2:** `php artisan test --filter=ServicePackage` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (menu "Layanan & Harga" kini aktif). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Catalog: rute paket, P-05/P-18; FR-12 (layanan & harga) → "Selesai" + tiga berkas test. `docs/testing/Catalog.md` `CT-11`…`CT-15`.
- [ ] **Step 6: Commit:** `[Catalog] paket layanan dan harga arsitek: web dan API (FR-12)`

---

### Task 8: [Catalog] Tampilan publik: detail desain (FR-07) dan layanan/desain di profil arsitek (FR-08)

**Files:**
- Create: `app/Modules/Catalog/Services/PublicDesignService.php`, `app/Modules/Catalog/Http/Controllers/Web/PublicDesignController.php`, `app/Modules/Catalog/Http/Controllers/Api/PublicCatalogController.php`, `app/Modules/Catalog/Http/Resources/{PublicDesignResource,DesignSummaryResource}.php`, `app/Modules/Catalog/resources/views/public/design-show.blade.php`, `app/Modules/Catalog/resources/views/components/design-card.blade.php`, `app/Modules/Catalog/resources/views/slots/{services,designs,card-price}.blade.php`
- Modify: `app/Modules/Catalog/CatalogServiceProvider.php` (`boot()`: registrasi slot, eager load, view composer), rute web & API, `public/style/public.css` (gaya kartu harga/daftar paket bila perlu, hanya token `var(--...)`), README Catalog, `docs/testing/Catalog.md`
- Test: `tests/Feature/Catalog/PublicDesignWebTest.php`, `tests/Feature/Catalog/PublicDesignApiTest.php`, `tests/Feature/Catalog/ProfileSlotsTest.php`

**Interfaces:**
- Consumes: `PublicProfileSlots` + `eagerLoad` (Task 2), relasi `activeServices`/`publishedDesigns` (Task 3).
- `PublicDesignService`:
  - `findVisible(int $id): Design` — `Design::publiclyVisible()->with(['images','category','architectProfile.user','architectProfile.location'])->findOrFail($id)`.
  - `otherDesigns(Design $design, int $limit): Collection<int, Design>` — publik, arsitek sama, selain dirinya, `published_at` desc, `with(['coverImage','category'])`.
  - `forProfile(ArchitectProfile $profile, int $limit): Collection<int, Design>` — `publishedDesigns()->with(['coverImage','category'])->limit($limit)->get()` (profil sudah diperiksa visibilitasnya oleh halaman pemanggil; pratinjau menampilkan desain terbit milik sendiri).
  - `cardRelations(): list<string>` = `['coverImage','category','architectProfile.user','architectProfile.location']` (dipakai `Search` dan beranda).
- `CatalogServiceProvider::boot()`:
  - `register(LAYANAN_HARGA, 'catalog::slots.services')`, `register(LAYANAN_HARGA, 'catalog::slots.designs')`, `register(KARTU_HARGA, 'catalog::slots.card-price')`, `eagerLoad('activeServices')`.
  - `View::composer('catalog::slots.designs', ...)` mengisi `$designs = PublicDesignService::forProfile($profile, config('teman_arsitek.catalog.profile_designs_limit'))`.
- Slot `services`: judul "Layanan dan Harga"; per paket: nama, badge jenis, `priceLabel()`, deskripsi; catatan "Harga paket proyek adalah acuan. Nilai akhir disepakati lewat penawaran arsitek."; kosong → "Arsitek ini belum menambahkan layanan.".
- Slot `designs`: judul "Desain Rumah", grid `<x-catalog::design-card>`; kosong → bagian tidak dirender.
- Slot `card-price`: `"Mulai dari ".Rupiah::format($profile->activeServices->min('price_min'))` bila ada paket aktif; selain itu kosong.
- Komponen `catalog::components.design-card` (prop `design`, relasi `cardRelations()` sudah dimuat): sampul lazy 4:3 (alt = judul) atau placeholder, judul, "`{kategori} · {lokasi label arsitek atau city}`", `startingPriceLabel()`, nama arsitek, tautan `catalog.public.designs.show`.
- Web `catalog.public.designs.show` (view `catalog::public.design-show`, `shared::layouts.public`): breadcrumb "Beranda / Cari Desain / {judul}"; galeri `scroll-snap` semua gambar (caption, `alt` = caption atau judul); judul + badge kategori; "Kisaran harga" `priceLabel()` + "Harga bersifat indikatif dan bukan penawaran resmi."; "Spesifikasi" (`dl`: Luas bangunan `{n} m²`, Luas tanah `{n} m²`, Jumlah lantai, Kamar tidur, Kamar mandi — baris null tidak dirender; semua null → bagian tidak dirender); "Tentang desain ini" (deskripsi); kartu "Dirancang oleh" (foto, nama, badge "Terverifikasi", lokasi, tautan "Lihat profil arsitek" → `architect.public.show`); "Desain lain dari {nama}" (`other_designs_limit`).
- API publik: GET `/api/v1/catalog/designs/{design}` → `PublicDesignResource` (`DesignResource` tanpa `status`, `hidden_reason`; + `architect` `{id, name, photo_url, location}`); GET `/api/v1/catalog/architects/{architectProfile}/packages` → 404 jika arsitek tidak `publiclyVisible()`, selain itu `ServicePackageResource` paket aktif. `DesignSummaryResource` (`id`, `title`, `category`, `price_min`, `price_max`, `starting_price_label`, `cover_url`, `location`, `architect` `{id, name}`, `published_at`) untuk daftar (Task 11, 13).

- [ ] **Step 1: Tulis test yang gagal**
  - `PublicDesignWebTest`: `test_shows_visible_design_with_gallery_price_and_architect` (judul, caption, "Rp 5.000.000 – Rp 15.000.000", "Harga bersifat indikatif", nama arsitek, "Kota Bandung"), `test_hides_empty_spec_rows` (hanya `floors=2` → "Jumlah lantai" tampil, "Luas tanah" tidak), `test_other_designs_limited_to_config`, `test_404_for_draft_hidden_and_non_visible_architect` (3 kasus + arsitek dinonaktifkan setelah terbit), `test_guest_can_view`, `test_no_n_plus_one` (`Model::preventLazyLoading()`).
  - `ProfileSlotsTest`: `test_profile_shows_active_packages_and_published_designs` (paket aktif tampil dengan `priceLabel`, paket nonaktif tidak; desain terbit tampil, draf/hidden tidak), `test_profile_without_packages_shows_empty_message`, `test_architect_list_card_shows_starting_price` (paket 250.000 dan 3.500.000 → "Mulai dari Rp 250.000"), `test_index_and_show_have_no_n_plus_one_with_catalog_slots` (`Model::preventLazyLoading()`, 3 arsitek dengan paket → `/arsitek` dan `/arsitek/{id}` 200), `test_preview_shows_own_published_designs` (arsitek draft → `/arsitek/halaman-publik` menampilkan desain terbitnya).
  - `PublicDesignApiTest`: `test_show_visible_design_without_moderation_fields` (`assertJsonMissingPath('data.hidden_reason')`, `data.architect.name`), `test_show_404_for_hidden`, `test_packages_for_visible_architect_only_active`, `test_packages_404_for_non_visible_architect`.
- [ ] **Step 2:** `php artisan test --filter="PublicDesign|ProfileSlotsTest"` → FAIL.
- [ ] **Step 3:** Implementasikan. Rute `/desain/{design}` memakai `whereNumber`.
- [ ] **Step 4:** `php artisan test` → semua lulus, termasuk `Architect\PublicProfileWebTest` dan `PublicProfileSlotsTest` iterasi 3 (slot `profil-aksi` masih "Segera hadir"). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Catalog: slot yang didaftarkan, rute publik, FR-07 & FR-08 → "Selesai" + berkas test. `docs/testing/Catalog.md` `CT-16`…`CT-22` (detail desain + galeri + harga, spesifikasi kosong disembunyikan, 404 draf/disembunyikan/arsitek nonaktif, layanan di profil, harga mulai dari di kartu, API detail tanpa data moderasi, API paket 404 arsitek tak publik) + `Menunggu cek manual` 360 px.
- [ ] **Step 6: Commit:** `[Catalog] detail desain publik (FR-07) serta layanan, harga, dan desain di profil arsitek (FR-08)`

---

### Task 9: [Catalog] Admin kelola kategori dan lokasi (FR-14) + sidebar admin

**Files:**
- Create: `app/Modules/Catalog/Services/{CategoryService,LocationService}.php`; `app/Modules/Catalog/Http/Requests/{SaveCategoryRequest,SaveLocationRequest,AdminReferenceIndexRequest}.php`; `app/Modules/Catalog/Http/Controllers/Web/Admin/{CategoryController,LocationController}.php`; `app/Modules/Catalog/Http/Controllers/Api/Admin/{CategoryController,LocationController}.php`; `app/Modules/Catalog/resources/views/admin/{categories,locations}/{index,edit}.blade.php`
- Modify: rute web & API Catalog; `app/Modules/Shared/resources/views/partials/admin-sidebar.blade.php` (**Shared**); `app/Modules/Shared/resources/views/components/icon.blade.php` (**Shared**: ikon `tag`, `map-pin`); `app/Modules/Catalog/Http/Resources/{CategoryResource,LocationResource}.php` (`designs_count` / `architect_profiles_count` whenCounted); README Catalog; `docs/testing/Catalog.md`
- Test: `tests/Feature/Catalog/AdminCategoryTest.php`, `tests/Feature/Catalog/AdminLocationTest.php`, `tests/Feature/Shared/PanelLayoutTest.php`

**Interfaces:**
- `CategoryService`: `create(array $data): Category` (slug unik dari nama; bentrok → akhiran `-2`, `-3`, …); `update(Category $category, array $data): Category` (slug diperbarui bila nama berubah); `delete(Category $category): void` — dipakai desain → `ValidationException(['category' => 'Kategori "{nama}" masih dipakai oleh {n} desain dan tidak bisa dihapus.'])`; `paginateForAdmin(?string $search): LengthAwarePaginator` (`withCount('designs')`, urut nama).
- `LocationService`: `create`, `update`, `delete` (dipakai profil → `['location' => 'Lokasi "{label}" masih dipakai oleh {n} arsitek dan tidak bisa dihapus.']`), `paginateForAdmin(?string $search, ?string $province): LengthAwarePaginator` (`withCount('architectProfiles')`, `ordered()`), `provinces(): list<string>`.
- `SaveCategoryRequest`: `name` required|string|max:60|`Rule::unique('categories','name')->ignore(route param)`; `description` nullable|string|max:255. Pesan "Nama kategori wajib diisi.", "Kategori dengan nama ini sudah ada.".
- `SaveLocationRequest`: `name` required|string|max:100; `type` required + `Rule::enum(LocationType::class)`; `province` required|string|max:80; unik `Rule::unique('locations','name')->where('type', $this->input('type'))->ignore(...)`. Pesan "Nama kota/kabupaten wajib diisi.", "Pilih jenis: Kota atau Kabupaten.", "Provinsi wajib diisi.", "Lokasi ini sudah terdaftar.".
- `AdminReferenceIndexRequest`: `search` nullable|string|max:100; `province` nullable|string|max:80.
- Web (`shared::layouts.admin`): index = kartu form "Tambah kategori"/"Tambah lokasi" + tabel (nama/label, provinsi, jumlah pemakai "{n} desain"/"{n} arsitek", tombol "Ubah", form DELETE "Hapus" dengan `data-confirm`), kotak cari, filter provinsi (lokasi), `<x-pagination>`, halaman kosong. Galat hapus tampil sebagai `<x-alert>` di index. Flash: "Kategori ditambahkan.", "Kategori diperbarui.", "Kategori dihapus.", "Lokasi ditambahkan.", "Lokasi diperbarui.", "Lokasi dihapus.".
- API admin: index (paginasi), store 201, update, destroy (422 dengan kunci `category`/`location` bila dipakai).
- Sidebar (Shared): `$teamMenu` menjadi 4-tuple `[label, route, icon, activePattern]` dan dirender dengan pola aktif seperti `$mainMenu`; isi: `['Moderasi Desain', 'catalog.admin.designs.index', 'image', 'catalog.admin.designs*']`, `['Kategori', 'catalog.admin.categories.index', 'tag', 'catalog.admin.categories*']`, `['Lokasi', 'catalog.admin.locations.index', 'map-pin', 'catalog.admin.locations*']`, `['Pemesanan', 'admin.orders', 'cart', 'admin.orders*']`, `['Pembayaran', 'admin.payments', 'card', 'admin.payments*']`, `['Laporan', 'admin.reports', 'chart', 'admin.reports*']`. "Paket Jasa" dihapus (P-16). Judul grup tetap "Fitur tim lain".

- [ ] **Step 1: Tulis test yang gagal**
  - `AdminCategoryTest`: `test_admin_creates_category_with_slug` ("Rumah Kecil" → slug `rumah-kecil`), `test_duplicate_slug_gets_suffix` (nama beda, slug sama → `-2`), `test_duplicate_name_rejected`, `test_rename_updates_slug`, `test_delete_unused_category`, `test_delete_in_use_category_is_refused` (2 desain → `assertSessionHasErrors(['category' => 'Kategori "X" masih dipakai oleh 2 desain dan tidak bisa dihapus.'])`, baris tetap), `test_index_search_and_counts`, `test_guest_redirected_and_non_admin_403`, `test_api_crud_422_401_403`.
  - `AdminLocationTest`: `test_admin_creates_location`, `test_same_name_different_type_allowed` (Kota & Kabupaten "Garut Uji"), `test_duplicate_type_and_name_rejected` ("Lokasi ini sudah terdaftar."), `test_delete_in_use_location_is_refused`, `test_province_filter`, `test_guest_redirected_and_non_admin_403`, `test_api_crud_422_401_403`.
  - `PanelLayoutTest::test_admin_sidebar_lists_catalog_menus`: GET `/admin/kategori` → `assertSee('href="'.route('catalog.admin.categories.index').'" class="admin-nav__link is-active" aria-current="page"', false)`; `assertDontSee('Paket Jasa')`; "Moderasi Desain" tampil "Segera hadir" (rute belum ada).
- [ ] **Step 2:** `php artisan test --filter="AdminCategoryTest|AdminLocationTest|PanelLayoutTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Catalog: rute admin, FR-14 (kategori & lokasi) → "Selesai" + berkas test. `docs/testing/Catalog.md` `CT-23`…`CT-30`.
- [ ] **Step 6: Commit** (dua commit): `[Shared] menu admin katalog (kategori, lokasi, moderasi desain) dan ikon tag/map-pin` lalu `[Catalog] admin kelola kategori dan lokasi: web dan API (FR-14)`

---

### Task 10: [Catalog] Admin moderasi desain: sembunyikan dan pulihkan (FR-14 konten)

**Files:**
- Create: `app/Modules/Catalog/Services/DesignModerationService.php`, `app/Modules/Catalog/Http/Requests/{HideDesignRequest,AdminDesignIndexRequest}.php`, `app/Modules/Catalog/Http/Controllers/Web/Admin/DesignModerationController.php`, `app/Modules/Catalog/Http/Controllers/Api/Admin/DesignModerationController.php`, `app/Modules/Catalog/resources/views/admin/designs/{index,show}.blade.php`
- Modify: rute web & API, README Catalog, `docs/testing/Catalog.md`
- Test: `tests/Feature/Catalog/DesignModerationTest.php`

**Interfaces:**
- `DesignModerationService`:
  - `hide(Design $design, User $admin, string $reason): Design` — dalam transaksi + `lockForUpdate`; hanya `Published` → selain itu `ValidationException(['status' => 'Hanya desain yang sedang terbit yang bisa disembunyikan.'])`; isi `hidden_reason`, `hidden_at`, `hidden_by`.
  - `restore(Design $design): Design` — hanya `Hidden` → `Published`, kosongkan `hidden_*`, `published_at` tetap; selain itu `['status' => 'Hanya desain yang disembunyikan yang bisa dipulihkan.']`.
  - `paginateForAdmin(?string $search, ?DesignStatus $status): LengthAwarePaginator` — cari judul atau nama arsitek (LikePattern), `with(['coverImage','category','architectProfile.user'])`, urut `updated_at` desc.
  - `countByStatus(): array<string,int>` (`published`, `hidden`, `draft`, `all`).
- `HideDesignRequest`: `reason` required|string|max:1000, pesan "Alasan wajib diisi.". `AdminDesignIndexRequest`: `search`, `status` (in:published,hidden,draft,all; web default `published`).
- Web: index (tab Terbit/Disembunyikan/Draf/Semua + jumlah, cari "Cari judul desain atau nama arsitek…", tabel sampul+judul, arsitek, kategori, harga, status, "Tinjau"); show (galeri, detail, arsitek + tautan `admin.architects.show`, kartu aksi: "Sembunyikan" membuka `<x-modal>` berisi form alasan (dibuka ulang bila ada galat `reason`) atau "Pulihkan" untuk hidden, alasan & waktu disembunyikan). Flash: "Desain \"{judul}\" disembunyikan dari publik.", "Desain \"{judul}\" dipulihkan.". Galat `status` sebagai alert.
- API: index, show, `hide` ("Desain disembunyikan."), `restore` ("Desain dipulihkan.").

- [ ] **Step 1: Tulis test yang gagal** (`DesignModerationTest`): `test_hide_published_design_removes_it_from_public` (setelah hide: `/desain/{id}` 404, pemilik melihat alasan di `/arsitek/desain`), `test_hide_requires_reason`, `test_hide_non_published_fails_with_status_error`, `test_restore_hidden_design`, `test_restore_non_hidden_fails`, `test_stale_double_hide_fails` (objek lama setelah hide → `ValidationException`), `test_index_defaults_to_published_and_searches_by_architect_name`, `test_guest_redirected_and_non_admin_403`, `test_api_hide_restore_422_401_403`, `test_sidebar_marks_moderation_active`.
- [ ] **Step 2:** `php artisan test --filter=DesignModerationTest` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Catalog: P-01 moderasi, FR-14 (moderasi konten desain) → "Selesai". `docs/testing/Catalog.md` `CT-31`…`CT-35`.
- [ ] **Step 6: Commit:** `[Catalog] moderasi desain oleh admin: sembunyikan dan pulihkan (FR-14)`

---

### Task 11: [Search] Pencarian desain: kata kunci, filter, urutan (FR-02–FR-06) web + API

**Files:**
- Create: `app/Modules/Search/Enums/{SearchSort,SearchType}.php`, `app/Modules/Search/Support/SearchCriteria.php`, `app/Modules/Search/Http/Requests/SearchRequest.php`, `app/Modules/Search/Services/DesignSearchService.php`, `app/Modules/Search/Http/Controllers/Web/SearchController.php`, `app/Modules/Search/Http/Controllers/Api/SearchController.php`, `app/Modules/Search/resources/views/index.blade.php`, `app/Modules/Search/routes/{web,api}.php`, `docs/testing/Search.md`
- Modify: `app/Modules/Shared/resources/views/layouts/public.blade.php` (**Shared**: menu "Cari Desain" → `search.index` menggantikan "Galeri Desain"), `tests/Feature/Shared/PublicLayoutTest.php`, `app/Modules/Search/README.md`
- Test: `tests/Feature/Search/DesignSearchTest.php`, `tests/Feature/Search/SearchApiTest.php`, `tests/Unit/Search/SearchEnumsTest.php`

**Interfaces:**
- Consumes: `Design::publiclyVisible()`, `PublicDesignService::cardRelations()`, `DesignSummaryResource`, `<x-catalog::design-card>` (Task 8); `CatalogFilterOptions` (Task 1); `NormalizesRupiah` (Task 5).
- `final class SearchCriteria` (readonly, konstruktor bernama): `?string $keyword`, `?int $locationId`, `?string $categorySlug`, `?int $minPrice`, `?int $maxPrice`, `SearchSort $sort` (default `Newest`), `SearchType $type` (default `Designs`); `hasFilters(): bool`.
- `SearchRequest` (pakai `NormalizesRupiah` untuk `min_price`, `max_price`; `protected $redirectRoute = 'search.index'`): `q` nullable|string|max:`search.keyword_max_length`; `location` nullable|integer|exists:locations,id; `category` nullable|string|exists:categories,slug; `min_price`, `max_price` nullable|integer|min:0|max:`catalog.max_price`; `sort` nullable + `Rule::enum(SearchSort::class)`; `type` nullable + `Rule::enum(SearchType::class)`; `page` nullable|integer|min:1. Aturan `after()`: keduanya terisi dan min > max → galat `min_price` "Harga minimum tidak boleh lebih besar dari harga maksimum.". Pesan: `location.*` "Lokasi tidak dikenal.", `category.*` "Kategori tidak dikenal.", `sort` "Urutan tidak dikenal.", `*_price.integer` "Harga harus berupa angka rupiah.". `criteria(): SearchCriteria`.
- `DesignSearchService::search(SearchCriteria $criteria): LengthAwarePaginator` — `Design::publiclyVisible()->with(cardRelations())`; kata kunci (trim, kosong = tanpa filter) cocok `title` OR `description` OR `whereHas('architectProfile.user', name)`; lokasi `whereHas('architectProfile', location_id)`; kategori `whereHas('category', slug)`; harga P-13; urutan P-13; `search.per_page`; `withQueryString()`.
- Web `search.index` (`shared::layouts.public`): judul "Cari Desain dan Arsitek"; form GET: `q` (placeholder "Cari judul desain atau nama arsitek…"), select Lokasi (`<optgroup>` per provinsi, "Semua lokasi"), select Kategori ("Semua kategori"), "Harga minimum"/"Harga maksimum" (`inputmode="numeric"`), select Urutkan (label enum), tombol "Terapkan", tautan "Reset filter" (`route('search.index')`); semua isian diisi dari query atau `old()`; galat validasi di atas form (`<x-alert>`); tab Desain/Arsitek (mempertahankan query, `type`); teks jumlah "`{n} desain ditemukan`"; grid `<x-catalog::design-card>`; `<x-pagination>`; tanpa hasil (UC-02 A2): judul "Tidak ada hasil yang cocok." + "Coba longgarkan filter: hapus batas harga, pilih lokasi lain, atau gunakan kata kunci yang lebih umum."; halaman di luar jangkauan: "Halaman ini kosong." + tautan halaman 1. Tab Arsitek diisi Task 12 (sementara menampilkan desain).
- API GET `/api/v1/search/designs` → `DesignSummaryResource::collection($paginator)->additional(['message' => 'OK'])`; parameter sama; galat → 422 JSON.

- [ ] **Step 1: Tulis test yang gagal** (`DesignSearchTest`; data: 2 kategori, 2 lokasi, arsitek A (Kota Bandung) & B (Kota Bogor) terverifikasi, desain dengan harga dan `published_at` berbeda)
  - `test_keyword_matches_title_description_and_architect_name`; `test_keyword_with_percent_and_underscore_is_literal` (`q=%` → 0 hasil, bukan semua).
  - `test_location_filter_uses_architect_location` (FR-03); `test_category_filter_by_slug` (FR-04).
  - `test_price_filter_uses_range_overlap` (FR-05): desain 5–15 jt, 20–30 jt, 40–60 jt; `min_price=12000000&max_price=25000000` → dua pertama.
  - `test_price_accepts_rupiah_format`: `min_price=Rp 20.000.000` → sama dengan `20000000`.
  - `test_min_greater_than_max_shows_error_and_keeps_input` (UC-02 A1): `get('/cari?min_price=30000000&max_price=10000000')` → redirect `/cari`; `followingRedirects()` → `assertSee('Harga minimum tidak boleh lebih besar dari harga maksimum.')` dan nilai `30000000` di input.
  - `test_unknown_location_category_and_sort_show_errors` (masing-masing pesan; tidak 500).
  - `test_sort_options` (FR-06): `price_asc`, `price_desc`, `newest` → `assertSeeInOrder` judul.
  - `test_filters_combine_with_and`.
  - `test_only_publicly_visible_designs_appear` (draf, hidden, arsitek pending, arsitek dinonaktifkan tidak muncul).
  - `test_no_results_shows_suggestion` (A2); `test_pagination_keeps_query_string` (13 desain → tautan halaman 2 memuat `category=`); `test_past_last_page_shows_back_link`.
  - `test_guest_can_search`; `test_no_n_plus_one` (`Model::preventLazyLoading()`).
  - `SearchApiTest`: `test_designs_endpoint_filters_and_paginates` (`meta.total`, `data.0.starting_price_label`), `test_422_for_min_above_max` (`assertJsonValidationErrors(['min_price' => 'Harga minimum tidak boleh lebih besar dari harga maksimum.'])`), `test_no_hidden_fields_leak`.
  - `SearchEnumsTest`: label `SearchSort`, `SearchType`.
  - `PublicLayoutTest`: menu memuat `route('search.index')` dan teks "Cari Desain" (ganti asersi `route('gallery')`).
- [ ] **Step 2:** `php artisan test --filter="DesignSearchTest|SearchApiTest|SearchEnumsTest|PublicLayoutTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Search: rute, parameter (P-14), aturan irisan harga & urutan (P-13), FR-02–FR-06 → "Selesai (desain)" + berkas test. `docs/testing/Search.md` baris `SR-01`…`SR-12` (satu per FR + A1, A2, kata kunci literal, hanya publik, paginasi) + baris `Menunggu cek manual`: 360 px dan NFR-02 (≤ 3 detik dengan 500 desain — dicek Samuel di MySQL lokal).
- [ ] **Step 6: Commit** (dua commit): `[Shared] menu publik Cari Desain` lalu `[Search] pencarian desain dengan kata kunci, filter lokasi/kategori/harga, dan urutan (FR-02–FR-06)`

---

### Task 12: [Search] Tab pencarian arsitek (FR-02–FR-06) web + API

**Files:**
- Create: `app/Modules/Search/Services/ArchitectSearchService.php`
- Modify: `app/Modules/Search/Http/Controllers/{Web,Api}/SearchController.php`, `app/Modules/Search/routes/api.php`, `app/Modules/Search/resources/views/index.blade.php`, README Search, `docs/testing/Search.md`
- Test: `tests/Feature/Search/ArchitectSearchTest.php`, `tests/Feature/Search/SearchApiTest.php`

**Interfaces:**
- Consumes: `PublicArchitectService::cardQuery()` (Task 2), relasi `publishedDesigns`/`activeServices` (Task 3), `<x-architect::architect-card>`, `PublicArchitectResource`.
- `ArchitectSearchService::search(SearchCriteria $criteria): LengthAwarePaginator` — dasar `cardQuery()`; kata kunci: nama user OR `specialization`; lokasi `location_id`; kategori `whereHas('publishedDesigns', fn ($q) => $q->whereHas('category', slug))`; harga `whereHas('activeServices', irisan [price_min, COALESCE(price_max, price_min)])`; `withMin('activeServices as starting_price', 'price_min')`; urutan `price_asc`/`price_desc` = `orderByRaw('starting_price IS NULL')` lalu `starting_price` asc/desc; `newest` = `architect_profiles.created_at` desc; pemecah seri `architect_profiles.id` desc; `search.per_page`; `withQueryString()`.
- Web: `type=architects` → teks "`{n} arsitek ditemukan`", grid `<x-architect::architect-card>`, pesan tanpa hasil sama.
- API GET `/api/v1/search/architects` → `PublicArchitectResource::collection($paginator)->additional(['message' => 'OK'])` (resource Architect tidak diubah; tanpa `phone`).

- [ ] **Step 1: Tulis test yang gagal** (`ArchitectSearchTest`): `test_architects_tab_lists_only_publicly_visible`, `test_keyword_matches_name_and_specialization`, `test_location_filter`, `test_category_filter_via_published_designs` (desain draf di kategori itu tidak dihitung), `test_price_filter_via_active_packages` (paket nonaktif diabaikan), `test_sort_by_starting_price_with_architects_without_packages_last`, `test_tab_keeps_query_string` (tautan tab Desain memuat `q=`), `test_no_n_plus_one` (`Model::preventLazyLoading()`, kartu dengan slot harga), `SearchApiTest::test_architects_endpoint` (tanpa kunci `phone`, `meta.total`).
- [ ] **Step 2:** `php artisan test --filter="ArchitectSearchTest|SearchApiTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 5:** README Search: FR-02–FR-06 → "Selesai" + `DesignSearchTest`, `ArchitectSearchTest`, `SearchApiTest`. `docs/testing/Search.md` `SR-13`…`SR-17`.
- [ ] **Step 6: Commit:** `[Search] pencarian arsitek dengan filter dan urutan yang sama (FR-02–FR-06)`

---

### Task 13: [Catalog] Beranda dan galeri dengan data nyata

**Files:**
- Create: `app/Modules/Catalog/Http/Controllers/Web/HomeController.php`
- Modify: `app/Modules/Catalog/routes/web.php` (`home` → controller; `gallery` → `Route::permanentRedirect('/gallery', '/cari')->name('gallery')`), `app/Modules/Catalog/resources/views/home.blade.php` (ditulis ulang), `app/Modules/Catalog/Services/PublicDesignService.php`, README Catalog, `docs/testing/Catalog.md`
- Delete: `app/Modules/Catalog/resources/views/gallery.blade.php`; `public/style/gallery.css` hanya jika `grep -rn "gallery.css" app resources public` tidak menemukan pemakai lain.
- Test: `tests/Feature/Catalog/HomeWebTest.php`

**Interfaces:**
- `PublicDesignService` tambahan: `latest(int $limit): Collection<int, Design>` (`publiclyVisible()`, `cardRelations()`, `published_at` desc, `id` desc); `categoriesWithCounts(): Collection<int, Category>` (`withCount(['designs as visible_designs_count' => fn ($q) => $q->publiclyVisible()])`, urut nama).
- View `catalog::home` (`shared::layouts.public`, `@section('title', 'Teman Arsitek — Temukan desain rumah dan arsitek')`): hero judul "Temukan desain rumah dan arsitek di sekitar Anda", subjudul "Saring berdasarkan lokasi, kategori, dan kisaran harga dalam satu pencarian.", form GET ke `search.index` (`q`, `location`, `category`, tombol "Cari"); "Kategori desain" — chip per kategori `"{nama} ({n})"` ke `search.index?category={slug}`; "Desain terbaru" — grid `<x-catalog::design-card>` (`catalog.home_latest_designs`) + tautan "Lihat semua desain" (`search.index`), kosong → `<x-empty-state title="Belum ada desain yang diterbitkan.">`; ajakan "Butuh arsitek terverifikasi?" + tombol "Lihat daftar arsitek" (`architect.public.index`).

- [ ] **Step 1: Tulis test yang gagal** (`HomeWebTest`): `test_home_shows_latest_visible_designs_limited_and_ordered` (10 terbit → 8 tampil, terbaru dulu; draf/hidden/arsitek nonaktif tidak), `test_home_shows_category_chips_with_visible_counts_and_links` (`assertSee(route('search.index', ['category' => 'minimalis']))`), `test_search_form_targets_search_page`, `test_empty_state_without_designs`, `test_guest_and_logged_in_can_open_home`, `test_gallery_redirects_permanently_to_search` (`assertRedirect('/cari')`, status 301), `test_no_n_plus_one`.
- [ ] **Step 2:** `php artisan test --filter=HomeWebTest` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `WebAuthTest` yang mengharapkan redirect ke `home`, `FinalReviewFixesTest` untuk `tentangkami`). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Catalog: tabel rute (home/gallery berubah perilaku, P-15), halaman lama yang belum diubah. `docs/testing/Catalog.md` `CT-36`…`CT-39`.
- [ ] **Step 6: Commit:** `[Catalog] beranda dan galeri menampilkan desain dan kategori nyata`

---

### Task 14: [Catalog] Seeder demo, dokumentasi tim, K-14, dan verifikasi akhir

**Files:**
- Create: `app/Modules/Catalog/database/seeders/CatalogDemoSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php` (urutan: `AuthSeeder`, `ArchitectProfileSeeder`, `LocationSeeder`, `CategorySeeder`, `CatalogDemoSeeder`, `PortfolioSeeder` — §3a: Auth → Architect → Catalog → Portfolio), `docs/PANDUAN-TIM.md`, `docs/MODULES.md`, `docs/decisions.md` (K-14 = tabel Keputusan perencana; K-03 status pekerjaan "Dikerjakan iterasi 4" + catatan P-09; K-07 catatan slot: `admin.service-packages` dihapus, slot katalog memakai `catalog.admin.*`), `docs/TemanArsitek.postman_collection.json` (folder "Catalog v1", "Search v1"), `CLAUDE.md` §3a **tidak** diubah (nama tabel tetap), README Catalog & Search
- Test: `tests/Feature/Catalog/CatalogDemoSeederTest.php`, `tests/Feature/Auth/SeederTest.php`

**Interfaces:**
- `CatalogDemoSeeder`: hanya memakai akun dari `AuthSeeder`; per arsitek dalam `DB::transaction`, **hanya jika arsitek belum punya desain/paket** (idempoten); gambar `DemoPng::gradient(800, 600, $seed)` ke `uploads.design_image_dir`, 2–3 per desain, caption pertama "Tampak depan".
  - `arsitek@temanarsitek.test`: paket — "Konsultasi Desain 60 Menit" (konsultasi, Rp 250.000), "Desain Denah 2D" (proyek, mulai dari Rp 3.500.000), "Desain 3D Eksterior dan Interior" (proyek, Rp 8.000.000–Rp 25.000.000), "Gambar Kerja Lengkap" (proyek, mulai dari Rp 15.000.000). Desain — terbit: "Rumah Minimalis Tipe 45 Antapani" (Minimalis, 6–12 jt, 45/72 m², 1 lantai, 2 KT, 1 KM), "Rumah Tropis Dua Lantai Dago" (Tropis, 15–30 jt), "Rumah Industrial Buah Batu" (Industrial, 12–20 jt), "Rumah Skandinavia Cigadung" (Skandinavia, 10–18 jt); draf: "Rumah Klasik Setiabudi"; disembunyikan: "Rumah Modern Arcamanik" (alasan "Gambar memuat watermark situs lain.", `hidden_by` admin demo).
  - `arsitek1@temanarsitek.test`: paket "Konsultasi Online 45 Menit" (Rp 200.000), "Paket Desain Rumah Tumbuh" (mulai dari Rp 5.000.000); desain terbit "Rumah Kontemporer Cimahi" (Kontemporer), "Rumah Modern Lahan Sempit" (Modern), "Rumah Tropis Lembang" (Tropis).
  - `arsitek2@temanarsitek.test` (pending): 1 desain terbit "Rumah Minimalis Jatinangor" (tidak tampil publik).
  - `arsitek.nonaktif@temanarsitek.test`: 1 desain terbit "Rumah Klasik Kemang" (tidak tampil publik).
- PANDUAN-TIM: header "Terakhir diperbarui: Iterasi 4 (2026-12-03)"; bagian "Setelah PR iterasi 4 di-merge" (`git merge origin/main`, `composer dump-autoload`, `php artisan migrate` lokal — migrasi data acuan mengisi lokasi/kategori, aman di DB bersama karena hanya `migrate`; `php artisan db:seed` hanya di DB lokal); akun demo + desain/paketnya; kontrak baru: `Design::publiclyVisible()`, `PublicArchitectService::cardQuery()`, `CatalogFilterOptions`, `PublicProfileSlots::eagerLoad()`, `Rupiah`; komponen `<x-catalog::design-card>`; enum baru; FK untuk Azra: `bookings.service_package_id → services.id` (+ P-18), `bookings.design_id → designs.id` (opsional); tabel rute iterasi 4; profil arsitek kini memakai `location_id` (K-03, P-09).
- MODULES.md: baris Catalog (web `/arsitek/desain`, `/arsitek/layanan`, `/desain`, `/admin/kategori|lokasi|desain`; API `/api/v1/catalog`), Search (`/cari`, `/api/v1/search`); psr-4 Catalog; urutan seeder baru.

- [ ] **Step 1: Tulis test yang gagal**
  - `CatalogDemoSeederTest::test_seeds_demo_catalog` (`Storage::fake('public')`; jalankan `AuthSeeder`, `ArchitectProfileSeeder`, `LocationSeeder`, `CategorySeeder`, `CatalogDemoSeeder`) → `arsitek@`: 4 paket, 6 desain (4 terbit, 1 draf, 1 disembunyikan dengan alasan); semua desain ≥ 2 gambar dan berkasnya ada.
  - `test_seeder_is_idempotent` (dua kali → jumlah `Design`, `DesignImage`, `ServicePackage` sama).
  - `test_demo_data_is_searchable`: GET `/cari?category=tropis` → "Rumah Tropis Dua Lantai Dago" dan "Rumah Tropis Lembang" tampil; GET `/cari?q=Jatinangor` → tanpa hasil.
  - `SeederTest::test_database_seeder_seeds_catalog`: `$this->seed()` → `Design::count() === 11`, `Design::publiclyVisible()->count() === 7`, `ServicePackage::count() === 6`, `Location::count() === 42`, `Category::count() === 7`.
- [ ] **Step 2:** `php artisan test --filter="CatalogDemoSeederTest|SeederTest"` → FAIL.
- [ ] **Step 3:** Implementasikan seeder + `DatabaseSeeder`; `composer dump-autoload`.
- [ ] **Step 4:** Perbarui dokumen (PANDUAN-TIM, MODULES, decisions K-14/K-03/K-07, Postman, README Catalog & Search bagian seeder dan status FR akhir).
- [ ] **Step 5: Verifikasi akhir (tanpa perintah DB MySQL)**
  - `php artisan test` → semua lulus, jumlah ≥ baseline + test baru, 0 gagal.
  - `./vendor/bin/pint --test` → PASS.
  - `composer dump-autoload -o` → tanpa peringatan psr-4.
  - `php artisan route:cache && php artisan route:list --except-vendor && php artisan route:clear` → memuat semua rute di Global Constraints, tanpa bentrok `/arsitek/*`.
  - `php artisan view:cache && php artisan view:clear` → sukses.
  - `grep -rn "admin.service-packages\|'Galeri Desain'" app tests docs/PANDUAN-TIM.md docs/MODULES.md` → kosong.
  - `grep -rn "verification_status.*verified" app/Modules/Catalog app/Modules/Search` → kosong (visibilitas hanya lewat scope).
  - **Jangan** menjalankan `migrate`/`db:seed`. Tulis di deskripsi PR daftar perintah untuk Samuel (setelah cek `.env`: `DB_HOST=127.0.0.1`, `DB_DATABASE=teman_arsitek_samuel`): `composer dump-autoload`, `php artisan migrate` (7 migrasi baru `Ran`), `php artisan migrate:rollback --step=7 && php artisan migrate` (cek `down()`), `php artisan migrate:fresh --seed` (DB lokal saja), `php artisan storage:link`; lalu cek manual desktop + 360 px: `/`, `/cari` (kedua tab, filter, galat min>max), `/desain/{id}`, `/arsitek/{id}` (layanan & desain), `/arsitek` (harga mulai dari), `/arsitek/desain` (+ tambah/ubah), `/arsitek/layanan`, `/arsitek/profil` (pilihan lokasi), `/admin/kategori`, `/admin/lokasi`, `/admin/desain`; NFR-02 dengan 500 desain (`Design::factory()->count(500)` lewat tinker di DB lokal). Setelah dicek, baris `Menunggu cek manual` diubah menjadi `Lulus`.
- [ ] **Step 6: Commit:** `[Catalog] seeder katalog demo, panduan tim iterasi 4, dan K-14`

---

## Catatan untuk PR `samuel → main`

- Modul milik Sandro (`Catalog`, `Search`) dikerjakan atas dasar K-12 → **review wajib Sandro**. Perubahan `Shared` (menu arsitek, menu publik, sidebar admin, ikon) → review Samuel, Sandro, Azra. Perubahan `Architect` (K-03, kontrak slot) → Samuel.
- Migrasi data acuan lokasi/kategori aman dijalankan di DB bersama dengan `php artisan migrate` (P-07); jangan `db:seed` di sana.
- Azra: paket ada di tabel `services` (model `ServicePackage`); pesanan merujuk `architect_profiles.id` + `services.id` (K-05). Paket saat ini bisa dihapus permanen (P-18) — ganti menjadi nonaktif ketika `bookings` dibuat.
- Sandro: K-14 berstatus Menunggu; P-01, P-03, P-12, P-15 paling perlu dikonfirmasi untuk TA.
