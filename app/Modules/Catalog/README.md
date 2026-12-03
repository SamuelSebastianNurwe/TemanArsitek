# Modul Catalog

- **Pemilik:** Sandro Dellino (NIM 707012400005)
- **Namespace:** `App\Modules\Catalog` · **View:** `catalog::` · **Provider:** `CatalogServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf`

Katalog desain, layanan, rentang harga, kategori, dan lokasi. Saat ini hanya berisi halaman publik statis (tanpa data) yang dipindahkan dari struktur lama; modelnya belum ada.

## Rute

| Nama | Method | URI |
|---|---|---|
| `home` | GET | `/` |
| `gallery` | GET | `/gallery` |
| `rumah` | GET | `/rumah` |
| `denah` | GET | `/denah` |
| `desaininterior` | GET | `/desaininterior` |
| `tentangkami` | GET | `/tentangkami` |

## Tabel milik modul

`locations`, `categories`, `designs`, `design_images`, `services` (belum dibuat). `locations` dan `categories` harus dibuat paling awal (CLAUDE.md §3a).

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
