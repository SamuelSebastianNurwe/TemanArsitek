# Modul Payment

- **Pemilik:** Muhammad Azra Pratama (NIM 707012400045)
- **Namespace:** `App\Modules\Payment` · **View:** `payment::` · **Provider:** `PaymentServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Azra_Pemesanan-Pembayaran.pdf`

**Belum ada kode.** Hanya `PaymentServiceProvider` yang terdaftar. Skema: DP 50% dan pelunasan 50% dengan bukti transfer diverifikasi admin, tanpa payment gateway. Persentase dan batas unggah diambil dari `config/teman_arsitek.php`.

## Rute

Belum ada. Prefiks API yang akan dipakai: `/api/v1/payment/...`.

## Tabel milik modul

`payments`, `payouts` (belum dibuat).

## Event

`PaymentSubmitted`, `PaymentVerified`, `PaymentRejected`, `PayoutReleased` (belum dibuat).

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-05 Pembayaran DP 50% (unggah bukti) | Belum | - |
| FR-06 Pelunasan 50% (unggah bukti) | Belum | - |
| FR-08 Verifikasi pembayaran oleh admin | Belum | - |
| FR-09 Penyaluran dana ke arsitek | Belum | - |

## Keputusan terkait

K-01 (konsultasi berbayar), K-02 (skema pembayaran). Lihat `docs/decisions.md`.
