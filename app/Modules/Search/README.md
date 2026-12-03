# Modul Search

- **Pemilik:** Sandro Dellino (NIM 707012400005)
- **Namespace:** `App\Modules\Search` · **View:** `search::` · **Provider:** `SearchServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf`

Pencarian desain untuk tamu dan semua peran (tanpa login). Hanya desain `Design::publiclyVisible()` (terbit, arsitek `verified` dan akun `active`) yang bisa ditemukan; Search tidak menulis ulang kondisi itu. Tab Arsitek diisi Task 12 (sementara menampilkan desain).

## Rute

| Metode | URL | Nama | Keterangan |
|---|---|---|---|
| GET | `/cari` | `search.index` | Halaman pencarian (`search::index`) |
| GET | `/api/v1/search/designs` | - | JSON `DesignSummaryResource` + `meta`/`links` paginasi, `message: OK` |

## Parameter query (P-14)

`q` (maks. `search.keyword_max_length`), `location` (id lokasi), `category` (slug), `min_price`, `max_price` (menerima "Rp 150.000.000"; memakai `Catalog\Http\Requests\Concerns\NormalizesRupiah`, helper publik Catalog), `sort` (`newest`/`price_asc`/`price_desc`), `type` (`designs`/`architects`), `page`.

Galat validasi: web kembali ke `/cari` (tanpa parameter, jadi tidak ada loop redirect) dengan pesan dan isian lama; API membalas 422 JSON.

## Aturan pencarian

- Kata kunci (dipangkas; kosong = tanpa filter) dicocokkan secara harfiah (`LikePattern`; `%` dan `_` bukan wildcard) dengan judul, deskripsi, atau nama arsitek.
- Lokasi memakai `architect_profiles.location_id` milik arsitek desain; kategori memakai `categories.slug`.
- Harga = irisan rentang (P-13): cocok jika `price_max >= min_price` dan `price_min <= max_price`.
- Urutan (P-13): `newest` = `published_at` desc; `price_asc` = `price_min` asc; `price_desc` = `price_max` desc; pemecah seri `id` desc.
- `search.per_page` per halaman, `withQueryString()`; relasi kartu dari `PublicDesignService::cardRelations()` (tanpa N+1).

## Tabel milik modul

Tidak ada (membaca tabel `Catalog` dan `Architect`).

## Event

Tidak ada.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-02 Pencarian kata kunci | Selesai (desain) | `tests/Feature/Search/DesignSearchTest.php`, `SearchApiTest.php` |
| FR-03 Filter lokasi kota/kabupaten | Selesai (desain) | `DesignSearchTest::test_location_filter_uses_architect_location` |
| FR-04 Filter kategori | Selesai (desain) | `DesignSearchTest::test_category_filter_by_slug` |
| FR-05 Filter rentang harga | Selesai (desain) | `DesignSearchTest::test_price_filter_uses_range_overlap`, `test_price_accepts_rupiah_format` |
| FR-06 Urutan termurah/termahal/terbaru | Selesai (desain) | `DesignSearchTest::test_sort_options` |

Test lain: `tests/Unit/Search/SearchEnumsTest.php`, `tests/Feature/Shared/PublicLayoutTest.php` (menu Cari Desain). Uji black box: `docs/testing/Search.md`.

## Keputusan terkait

K-03 (lokasi arsitek). Lihat `docs/decisions.md`.
