# Modul ProjectProgress

- **Pemilik:** Muhammad Azra Pratama (NIM 707012400045)
- **Namespace:** `App\Modules\ProjectProgress` · **View:** `project-progress::` · **Provider:** `ProjectProgressServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Azra_Pemesanan-Pembayaran.pdf`

Arsitek memperbarui progres proyek (judul, deskripsi, persen, lampiran foto) selama pesanan berstatus Dikerjakan. Klien, arsitek, dan admin memantau lewat bagian "Progres Proyek" pada detail pesanan (`booking.show`, partial `project-progress::partials.timeline` dengan view composer `TimelineComposer`).

## Rute

| Metode | URL | Nama | Akses |
|---|---|---|---|
| POST | `/pesanan/{booking}/progres` | `project-progress.store` | arsitek pemilik pesanan |
| POST | `/pesanan/{booking}/ajukan-selesai` | `project-progress.complete` | arsitek pemilik pesanan |
| GET | `/progres/lampiran/{progress}/{index}` | `project-progress.attachments.show` | klien/arsitek pesanan dan admin |

API (`/api/v1/project-progress`, token, tanpa nama rute): `POST bookings/{booking}/completion` (200, arsitek pemilik), `POST bookings/{booking}/updates` (201, arsitek pemilik), `GET bookings/{booking}/updates` (peserta/admin, `meta.latest_percent`), `GET updates/{progress}/attachments/{index}`.

## Tabel milik modul

`project_progress`: `booking_id` (FK `bookings`, cascade), `author_id` (FK `users`, null saat dihapus), `title`, `description`, `percent` (0-100), `attachments` (json: `path`, `name`, `mime`, `size`), indeks `booking_id,id`. Migrasi `2026_12_04_200003`.

## Aturan (P-13)

- Pembaruan hanya saat pesanan `in_progress`; persen tidak boleh lebih kecil dari pembaruan sebelumnya; maksimal 3 lampiran JPG/PNG, 5 MB per berkas (`config('teman_arsitek.project_progress')`).
- Lampiran disimpan di disk privat `local` (`project-progress/`) dan hanya dilayani lewat rute berotorisasi (inline, nosniff, `private, no-store`). Berkas hanya dihapus bila transaksi penyimpanannya gagal.
- Otorisasi: `ProjectProgressPolicy::post` (arsitek pemilik) dan `viewAttachment` (peserta pesanan atau admin).

## Pengajuan selesai (P-04)

`Services\ProjectCompletionService::request` menolak bila persen terakhir < 100 (galat `percent`: "Unggah pembaruan progres 100% sebelum mengajukan selesai."), lalu memanggil `BookingLifecycleService::requestCompletion` milik Booking (`awaiting_settlement`, atau `awaiting_confirmation` bila pelunasan sudah dibayar sebelum revisi). Tombol "Ajukan Selesai" tampil di bagian Progres Proyek untuk arsitek pemilik saat `in_progress` dan 100%. Test: `tests/Feature/ProjectProgress/CompletionTest.php`.

## Event

Tidak ada.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-07 Arsitek memperbarui progres, klien memantau | Selesai (pembaruan, pemantauan, pengajuan selesai) | `tests/Feature/ProjectProgress/ProgressTest.php`, `ProgressApiTest.php`, `ProgressSchemaTest.php`, `CompletionTest.php` |

## Keputusan terkait

K-02 (skema pembayaran). Lihat `docs/decisions.md`.
