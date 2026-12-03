# Modul Catalog

- **Pemilik:** Sandro Dellino (NIM 707012400005)
- **Namespace:** `App\Modules\Catalog` · **View:** `catalog::` · **Provider:** `CatalogServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf`

Katalog desain, layanan, rentang harga, kategori, dan lokasi. Iterasi 4 sedang dikerjakan bertahap (dibangun Samuel atas dasar K-12; kepemilikan tetap Sandro). Tahap ini: lokasi dan kategori.

## Rute

Web (halaman statis lama): `home` GET `/`, `gallery` GET `/gallery`, `rumah`, `denah`, `desaininterior`, `tentangkami`.

API publik (tanpa token, tanpa paginasi, bentuk `{"message": "OK", "data": [...]}`):

| Method | URI | Isi |
|---|---|---|
| GET | `/api/v1/catalog/locations` | `id`, `name`, `type`, `type_label`, `province`, `label`; urut provinsi utama (`catalog.primary_province`), provinsi, tipe, nama |
| GET | `/api/v1/catalog/categories` | `id`, `name`, `slug`, `description`; urut nama |

## Tabel milik modul

`locations`, `categories` (sudah dibuat); `designs`, `design_images`, `services` (belum dibuat).

**`locations`**: `id`, `name` (100, tanpa awalan "Kota"/"Kabupaten"), `type` (`kota`/`kabupaten`), `province` (80), timestamps. Unik `(type, name)`, indeks `(province, name)`. Label tampilan "Kota Bandung" lewat `Location::label()`.

**`categories`**: `id`, `name` (60, unik), `slug` (80, unik), `description` (255, nullable), timestamps.

### Data acuan (P-07)

Migrasi `2026_12_03_300002_insert_reference_locations_and_categories` memanggil `LocationSeeder` (42 lokasi, Jawa Barat 27) dan `CategorySeeder` (7 kategori) secara idempoten, karena `db:seed` dilarang di database bersama. Akibatnya setiap database (termasuk database test) sudah berisi data ini; jangan mengasumsikan tabel kosong. `down()` menghapus baris berdasarkan pasangan (type, name) dan slug dari konstanta seeder (kota dan kabupaten bisa bernama sama), sehingga lokasi tambahan tidak ikut terhapus. `DatabaseSeeder` memanggil seeder yang sama setelah `AuthSeeder`.

## Kontrak untuk modul lain

`App\Modules\Catalog\Contracts\CatalogFilterOptions` (singleton, implementasi `FilterOptionsService`):
- `locationsByProvince(): array<string, Collection<Location>>` diurutkan `Location::ordered()`.
- `categories(): Collection<Category>` diurutkan nama.

## Event

Tidak ada yang ditetapkan.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-07 Detail desain + galeri + rentang harga | Belum | - |
| FR-08 (layanan & harga di profil arsitek) | Belum | - |
| FR-12 (desain, layanan, harga oleh arsitek) | Belum | - |
| FR-14 (kategori, lokasi) | Belum | - |

## Keputusan terkait

K-03 (lokasi), K-04 (desain vs portofolio), K-05 (dasar harga), K-11 (nama tabel). Lihat `docs/decisions.md`.
