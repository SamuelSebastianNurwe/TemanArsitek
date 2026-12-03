# Modul Search

- **Pemilik:** Sandro Dellino (NIM 707012400005)
- **Namespace:** `App\Modules\Search` · **View:** `search::` · **Provider:** `SearchServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf`

**Belum ada kode.** Hanya `SearchServiceProvider` yang terdaftar. Hanya arsitek `verified` dan akun `active` yang boleh muncul (gunakan scope publik milik `Architect`, CLAUDE.md §3.8).

## Rute

Belum ada. Prefiks API yang akan dipakai: `/api/v1/search/...`.

## Tabel milik modul

Tidak ada (membaca tabel `Catalog` dan `Architect`).

## Event

Tidak ada.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-02 Pencarian kata kunci | Belum | - |
| FR-03 Filter lokasi kota/kabupaten | Belum | - |
| FR-04 Filter kategori | Belum | - |
| FR-05 Filter rentang harga | Belum | - |
| FR-06 Urutan termurah/termahal/terbaru | Belum | - |

## Keputusan terkait

K-03 (lokasi arsitek). Lihat `docs/decisions.md`.
