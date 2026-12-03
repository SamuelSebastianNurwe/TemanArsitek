# Modul Catalog

- **Pemilik:** Sandro Dellino (NIM 707012400005)
- **Namespace:** `App\Modules\Catalog` · **View:** `catalog::` · **Provider:** `CatalogServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf`

Katalog desain, layanan, rentang harga, kategori, dan lokasi. Iterasi 4 selesai (dibangun Samuel atas dasar K-12; kepemilikan tetap Sandro; keputusan di K-14).

## Rute

Web arsitek (`auth`, `role:architect`, controller `DesignController`):

| Nama | Method & URI | Isi |
|---|---|---|
| `catalog.designs.index` | GET `/arsitek/desain` | Desain Saya, tab status (`?status=draft`, `published`, `hidden`) |
| `catalog.designs.create` / `.store` | GET `/arsitek/desain/tambah`, POST `/arsitek/desain` | Tambah desain + foto |
| `catalog.designs.edit` / `.update` | GET `/arsitek/desain/{design}/ubah`, PUT `/arsitek/desain/{design}` | Ubah; status desain `hidden` tidak bisa diubah arsitek |
| `catalog.designs.destroy` | DELETE `/arsitek/desain/{design}` | Hapus beserta berkas foto |
| `catalog.packages.index` | GET `/arsitek/layanan` | Layanan & Harga (tabel `services`, P-05): daftar paket milik sendiri |
| `catalog.packages.create` / `.store` | GET `/arsitek/layanan/tambah`, POST `/arsitek/layanan` | Tambah paket; maksimal `catalog.max_packages_per_architect` (10) per arsitek |
| `catalog.packages.edit` / `.update` | GET `/arsitek/layanan/{package}/ubah`, PUT `/arsitek/layanan/{package}` | Ubah paket |
| `catalog.packages.destroy` | DELETE `/arsitek/layanan/{package}` | Hapus paket (P-18) |

Aturan harga paket (K-05): konsultasi berbayar = harga tetap (`price_min`, `price_max` wajib kosong); paket proyek = "mulai dari" (`price_max` kosong) atau rentang (`price_max >= price_min`). Batas harga `catalog.max_price`.

Input harga menerima "Rp 150.000.000" atau "150.000.000": trait `Http\Requests\Concerns\NormalizesRupiah` (helper publik, dipakai juga paket layanan dan pencarian) membuang karakter non-digit di `prepareForValidation()`.

Web publik (tamu boleh):

| Nama | Method & URI | Isi |
|---|---|---|
| `catalog.public.designs.show` | GET `/desain/{design}` | Detail desain: galeri, kisaran harga, spesifikasi (baris kosong disembunyikan), deskripsi, arsitek, desain lain dari arsitek yang sama. 404 bila draf, disembunyikan, atau arsitek tidak `publiclyVisible()` |

| Nama | Method & URI | Isi |
|---|---|---|
| `home` | GET `/` | Beranda (`HomeController`, layout `shared::layouts.public`): hero + form GET ke `search.index`, chip kategori `"{nama} ({n})"` (hanya desain tampil publik), `catalog.home_latest_designs` desain terbaru (`PublicDesignService::latest()`), tautan ke daftar arsitek (`architect.public.index`) |
| `gallery` | GET `/gallery` | Redirect permanen (301) ke `/cari` (P-15); view `gallery` dan `public/style/gallery.css` dihapus |

Web (halaman statis lama, belum diubah, masih layout lama; ditinjau Sandro): `rumah`, `denah`, `desaininterior`, `tentangkami`.

API publik (tanpa token, tanpa paginasi, bentuk `{"message": "OK", "data": [...]}`):

| Method | URI | Isi |
|---|---|---|
| GET | `/api/v1/catalog/locations` | `id`, `name`, `type`, `type_label`, `province`, `label`; urut provinsi utama (`catalog.primary_province`), provinsi, tipe, nama |
| GET | `/api/v1/catalog/categories` | `id`, `name`, `slug`, `description`; urut nama |
| GET | `/api/v1/catalog/designs/{design}` | `PublicDesignResource`: `DesignResource` tanpa `status`, `status_label`, `hidden_reason`, ditambah `architect` (`id`, `name`, `photo_url`, `location`); 404 bila tidak tampil publik |
| GET | `/api/v1/catalog/architects/{architectProfile}/packages` | Paket aktif (`ServicePackageResource`); 404 bila arsitek tidak `publiclyVisible()` |

`DesignSummaryResource` (`id`, `title`, `category`, `price_min`, `price_max`, `starting_price_label`, `cover_url`, `location`, `architect`, `published_at`) dipakai daftar desain (Search, beranda); relasi `PublicDesignService::cardRelations()` harus dimuat.

API desain milik arsitek (header `Authorization: Bearer <token>`, middleware `auth.token` + `role:architect`; 401 tanpa token, 403 untuk klien/admin dan arsitek lain; 422 berbahasa Indonesia). Memakai ulang `StoreDesignRequest`/`UpdateDesignRequest`/`DesignIndexRequest` milik web. Bentuk: `{"message": "...", "data": DesignResource}`; daftar berpaginasi dengan `meta`.

| Method | URI | Isi |
|---|---|---|
| GET | `/api/v1/catalog/me/designs` | Desain milik sendiri, filter `?status=draft\|published\|hidden` |
| POST | `/api/v1/catalog/me/designs` | Tambah (multipart), 201 "Desain disimpan." |
| GET | `/api/v1/catalog/me/designs/{design}` | Detail + foto |
| PUT | `/api/v1/catalog/me/designs/{design}` | Ubah; multipart dikirim sebagai POST + `_method=PUT` |
| DELETE | `/api/v1/catalog/me/designs/{design}` | Hapus beserta berkas foto, "Desain dihapus." |

API paket layanan milik arsitek (`auth.token` + `role:architect`; 401/403/422; tanpa paginasi; `ServicePackageResource`: `id`, `type`, `type_label`, `name`, `description`, `price_min`, `price_max`, `price_label`, `is_active`):

| Method | URI | Isi |
|---|---|---|
| GET | `/api/v1/catalog/me/packages` | Semua paket milik sendiri |
| POST | `/api/v1/catalog/me/packages` | Tambah, 201 "Paket disimpan." |
| GET | `/api/v1/catalog/me/packages/{package}` | Detail |
| PUT | `/api/v1/catalog/me/packages/{package}` | Ubah, "Paket diperbarui." |
| DELETE | `/api/v1/catalog/me/packages/{package}` | Hapus, "Paket dihapus." |

## Tabel milik modul

`locations`, `categories`, `services`, `designs`, `design_images` (semua sudah dibuat).

**`locations`**: `id`, `name` (100, tanpa awalan "Kota"/"Kabupaten"), `type` (`kota`/`kabupaten`), `province` (80), timestamps. Unik `(type, name)`, indeks `(province, name)`. Label tampilan "Kota Bandung" lewat `Location::label()`.

**`categories`**: `id`, `name` (60, unik), `slug` (80, unik), `description` (255, nullable), timestamps.

**`services`** (model `ServicePackage`, P-05): `id`, `architect_id` (FK `architect_profiles`, cascade), `type` (`consultation`/`project`), `name` (120), `description` (nullable), `price_min`, `price_max` (nullable), `is_active` (default true), timestamps. Indeks `(architect_id, is_active)`. Konsultasi = harga tetap; proyek = "Mulai dari" atau rentang.

**`designs`**: `id`, `architect_id` (FK, cascade), `category_id` (FK `categories`, restrict), `title` (150), `description`, `price_min`, `price_max`, `building_area`, `land_area`, `floors`, `bedrooms`, `bathrooms` (semua nullable), `status` (`draft`/`published`/`hidden`, default `draft`), `published_at`, `hidden_reason`, `hidden_at`, `hidden_by` (FK `users`, nullOnDelete), timestamps. Indeks `(status, published_at)`, `(architect_id, status)`, `price_min`, `price_max`.

**`design_images`**: `id`, `design_id` (FK, cascade), `image_url` (255), `caption` (200, nullable), `sort_order` (default 0), timestamps. Indeks `(design_id, sort_order)`.

### Enum

`LocationType`, `ServicePackageType` (`consultation` "Konsultasi berbayar", `project` "Paket proyek"), `DesignStatus` (`draft` "Draf", `published` "Terbit", `hidden` "Disembunyikan admin"; `architectChoices()` = Draft, Published).

### Kontrak baca

`Design::publiclyVisible()` (terbit + arsitek `ArchitectProfile::publiclyVisible()`) dan `Design::isPubliclyVisible()` adalah satu-satunya definisi visibilitas desain; jangan tulis ulang. `ArchitectProfile` memiliki relasi `designs`, `publishedDesigns`, `servicePackages`, `activeServices` (P-11). Format rupiah: `Catalog\Support\Rupiah::format()` / `range()`.

### Data acuan (P-07)

Migrasi `2026_12_03_300002_insert_reference_locations_and_categories` memanggil `LocationSeeder` (42 lokasi, Jawa Barat 27) dan `CategorySeeder` (7 kategori) secara idempoten, karena `db:seed` dilarang di database bersama. Akibatnya setiap database (termasuk database test) sudah berisi data ini; jangan mengasumsikan tabel kosong. `down()` menghapus baris berdasarkan pasangan (type, name) dan slug dari konstanta seeder (kota dan kabupaten bisa bernama sama), sehingga lokasi tambahan tidak ikut terhapus. `DatabaseSeeder` memanggil seeder yang sama setelah `AuthSeeder`.

## Kontrak untuk modul lain

`App\Modules\Catalog\Contracts\CatalogFilterOptions` (singleton, implementasi `FilterOptionsService`):
- `locationsByProvince(): array<string, Collection<Location>>` diurutkan `Location::ordered()`.
- `categories(): Collection<Category>` diurutkan nama.

### Slot profil arsitek yang didaftarkan Catalog

Didaftarkan di `CatalogServiceProvider::boot()` lewat `PublicProfileSlots` milik `Architect` (setelah `parent::boot()`):

| Slot | View | Isi |
|---|---|---|
| `layanan-harga` | `catalog::slots.services` | "Layanan dan Harga": paket aktif (`priceLabel()`), catatan harga acuan, pesan kosong |
| `layanan-harga` | `catalog::slots.designs` | "Desain Rumah": desain terbit arsitek (maks `catalog.profile_designs_limit`); view composer mengisi `$designs`; tidak dirender bila kosong |
| `kartu-harga` | `catalog::slots.card-price` | "Mulai dari Rp X" (harga terendah paket aktif) pada kartu arsitek |

Eager load yang diminta: `activeServices`. Komponen `<x-catalog::design-card :design="$design" />` membaca `PublicDesignService::cardRelations()`.

## Admin: kategori dan lokasi (FR-14)

Middleware `auth` + `role:admin` (tamu diarahkan ke login, bukan admin 403), layout `shared::layouts.admin`.

| Nama | Method & URI | Isi |
|---|---|---|
| `catalog.admin.categories.index` / `.store` | GET/POST `/admin/kategori` | Daftar (cari nama, jumlah desain, paginasi) + form tambah |
| `catalog.admin.categories.edit` / `.update` / `.destroy` | GET `/admin/kategori/{category}/ubah`, PUT/DELETE `/admin/kategori/{category}` | Slug dibuat dari nama (bentrok: `-2`, `-3`) dan diperbarui bila nama berubah |
| `catalog.admin.locations.*` (5 aksi sama) | `/admin/lokasi`, `/admin/lokasi/{location}/ubah`, `/admin/lokasi/{location}` | Daftar (cari, filter provinsi, jumlah arsitek), unik per (jenis, nama) |

Hapus kategori yang dipakai desain atau lokasi yang dipakai profil arsitek ditolak oleh `CategoryService`/`LocationService` dengan `ValidationException` (kunci `category`/`location`; web: alert di index, API: 422). FK `restrictOnDelete` hanya pengaman terakhir.

API admin (`auth.token` + `role:admin`): GET/POST `/api/v1/catalog/admin/categories`, PUT/DELETE `.../categories/{category}`; sama untuk `locations`. Daftar berpaginasi; `designs_count` / `architect_profiles_count` ikut disertakan.

Perubahan `Shared` (perlu ditinjau ketiga pemilik): `admin-sidebar.blade.php` (`$teamMenu` kini 4-tuple dengan pola aktif; menu Moderasi Desain, Kategori, Lokasi ditambah; "Paket Jasa" dihapus) dan ikon `tag`, `map-pin` di `icon.blade.php`.

## Admin: moderasi desain (FR-14, P-01)

Desain tidak perlu disetujui sebelum tampil; admin dapat menyembunyikan desain terbit (takedown) dengan alasan dan memulihkannya. Logika di `DesignModerationService` (`hide`, `restore`, `paginateForAdmin`, `countByStatus`; transisi dalam transaksi dengan `lockForUpdate`). Menyembunyikan mengisi `hidden_reason`, `hidden_at`, `hidden_by`; memulihkan mengembalikan ke `published`, mengosongkan `hidden_*`, `published_at` tetap. Arsitek tidak bisa membatalkan sendiri (status desain `hidden` diabaikan pada form ubah) dan melihat alasan di Desain Saya.

| Nama | Method & URI | Isi |
|---|---|---|
| `catalog.admin.designs.index` | GET `/admin/desain` | Daftar, tab Terbit (default)/Disembunyikan/Draf/Semua + jumlah, cari judul atau nama arsitek |
| `catalog.admin.designs.show` | GET `/admin/desain/{design}` | Galeri, detail, arsitek, aksi Sembunyikan (modal alasan) atau Pulihkan |
| `catalog.admin.designs.hide` / `.restore` | POST `/admin/desain/{design}/sembunyikan`, `/pulihkan` | Aksi moderasi |

API admin: GET `/api/v1/catalog/admin/designs` (`?status=published|hidden|draft|all`, `?search=`), GET `.../designs/{design}`, POST `.../designs/{design}/hide` (`reason`), POST `.../designs/{design}/restore`. Resource `AdminDesignResource` menambah `architect`, `hidden_at`, `hidden_by`.

## Seeder demo

`CatalogDemoSeeder` (dipanggil `DatabaseSeeder` setelah `LocationSeeder` dan `CategorySeeder`) mengisi desain dan paket untuk akun arsitek dari `AuthSeeder`: `arsitek@` (4 paket, 6 desain: 4 terbit, 1 draf, 1 disembunyikan), `arsitek1@` (2 paket, 3 desain), `arsitek2@` dan `arsitek.nonaktif@` (1 desain terbit masing-masing, tidak tampil publik). Gambar PNG gradasi (`DemoPng`) 2 sampai 3 per desain. Hanya mengisi arsitek yang belum punya desain maupun paket, sehingga aman diulang. Total 11 desain (7 publik) dan 6 paket. Test: `tests/Feature/Catalog/CatalogDemoSeederTest.php`, `tests/Feature/Auth/SeederTest.php`.

## Event

Tidak ada yang ditetapkan.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-07 Detail desain + galeri + rentang harga | Selesai (web + API) | `tests/Feature/Catalog/PublicDesignWebTest.php`, `PublicDesignApiTest.php` |
| FR-08 (layanan & harga di profil arsitek) | Selesai (slot profil + kartu, API paket) | `tests/Feature/Catalog/ProfileSlotsTest.php`, `PublicDesignApiTest.php` |
| FR-12 (desain, layanan, harga oleh arsitek) | Selesai (desain dan layanan & harga, web + API) | `tests/Feature/Catalog/DesignWebTest.php`, `DesignApiTest.php`, `ServicePackageServiceTest.php`, `ServicePackageWebTest.php`, `ServicePackageApiTest.php` |
| FR-14 (kategori, lokasi, moderasi desain) | Selesai (kategori, lokasi, dan moderasi desain; web + API admin) | `tests/Feature/Catalog/AdminCategoryTest.php`, `AdminLocationTest.php`, `DesignModerationTest.php`, `tests/Feature/Shared/PanelLayoutTest.php` |

## Keputusan terkait

K-03 (lokasi), K-04 (desain vs portofolio), K-05 (dasar harga), K-11 (nama tabel), K-14 (iterasi 4). Lihat `docs/decisions.md`.
