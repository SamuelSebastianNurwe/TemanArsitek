# Modul Booking

- **Pemilik:** Muhammad Azra Pratama (NIM 707012400045)
- **Namespace:** `App\Modules\Booking` · **View:** `booking::` · **Provider:** `BookingServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Azra_Pemesanan-Pembayaran.pdf`

**Belum ada kode.** Hanya `BookingServiceProvider` yang terdaftar. FK ke arsitek memakai `architect_profiles.id`, ke klien `users.id`.

## Rute

Belum ada. Prefiks API yang akan dipakai: `/api/v1/booking/...`.

## Tabel milik modul

`bookings` (belum dibuat).

## Event

`BookingCreated`, `BookingAccepted`, `BookingRejected`, `BookingCompleted` (belum dibuat).

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-01 Klien mengirim pesanan | Belum | - |
| FR-02 Status pesanan | Belum | - |
| FR-03 Arsitek menerima pesanan | Belum | - |
| FR-04 Arsitek menolak pesanan + alasan | Belum | - |
| FR-10 Ringkasan status pesanan, DP, progres, pelunasan | Belum | - |

## Keputusan terkait

K-02 (skema pembayaran), K-05 (dasar harga pesanan). Lihat `docs/decisions.md`.
