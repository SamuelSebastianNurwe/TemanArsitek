# Modul Consultation

- **Pemilik:** Sandro Dellino (NIM 707012400005)
- **Namespace:** `App\Modules\Consultation` · **View:** `consultation::` · **Provider:** `ConsultationServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf`

**Belum ada kode.** Hanya `ConsultationServiceProvider` yang terdaftar. Pembayaran konsultasi berbayar (jika jadi) milik `Payment`.

## Rute

Belum ada. Prefiks API yang akan dipakai: `/api/v1/consultation/...`.

## Tabel milik modul

`consultations`, `consultation_messages` (belum dibuat).

## Event

`ConsultationRequested`, `ConsultationAnswered` (belum dibuat).

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-10 Klien mengajukan konsultasi | Belum | - |
| FR-13 Arsitek menanggapi + ubah status, percakapan | Belum | - |

## Keputusan terkait

K-01 (konsultasi). Lihat `docs/decisions.md`.
