# Modul Payment

- **Pemilik:** Muhammad Azra Pratama (NIM 707012400045)
- **Namespace:** `App\Modules\Payment` · **View:** `payment::` · **Provider:** `PaymentServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Azra_Pemesanan-Pembayaran.pdf`

Skema: DP dan pelunasan dengan bukti transfer diverifikasi admin, tanpa payment gateway. Persentase DP (`payment.down_payment_percent`, bawaan 50) dan batas unggah diambil dari `config/teman_arsitek.php`. Sampai Task 4, modul baru berisi skema, enum, model, dan aturan nominal; rute, service, dan halaman menyusul.

## Rute

Belum ada. Prefiks API yang akan dipakai: `/api/v1/payment/...`.

## Tabel milik modul

### `payments`

Satu baris per bukti transfer. Tepat satu dari `booking_id` atau `consultation_id` terisi (dijaga `Payment::payableType()`).

| Kolom | Keterangan |
|---|---|
| `booking_id`, `consultation_id` | FK nullable `restrictOnDelete` ke `bookings` / `consultations` |
| `client_id` (`users`), `architect_id` (`architect_profiles`) | FK `restrictOnDelete`; disalin dari sumber pembayaran |
| `stage` | `down_payment` atau `settlement` |
| `amount` | rupiah bulat (`unsignedBigInteger`), ditetapkan sistem lewat `PaymentSplit` |
| `status` | `submitted` (bawaan), `verified`, `rejected` |
| `sender_bank`, `sender_account_name`, `transferred_on` | data transfer dari pengirim |
| `proof_path`, `proof_original_name`, `proof_mime` | bukti di disk privat `local` |
| `rejection_reason`, `reviewed_at`, `reviewed_by` | hasil tinjauan admin (`reviewed_by` FK `users`, `nullOnDelete`) |

Indeks: `(status, created_at)`, `(booking_id, stage, status)`, `(consultation_id, stage, status)`, `(client_id, created_at)`.

### `payouts`

Satu penyaluran dana ke arsitek per pembayaran terverifikasi (`payment_id` unik, `restrictOnDelete`).

| Kolom | Keterangan |
|---|---|
| `architect_id` | FK `architect_profiles`, `restrictOnDelete` |
| `amount` | rupiah bulat |
| `status` | `held`, `pending` (bawaan), `released`, `cancelled` |
| `transfer_reference`, `note` | diisi admin saat menyalurkan atau membatalkan |
| `ready_at`, `released_at`, `cancelled_at`, `released_by` | stempel waktu dan admin (`released_by` FK `users`, `nullOnDelete`) |

Indeks: `(status, created_at)`, `(architect_id, status)`.

### Enum dan aturan nominal

- `PaymentStage` (`down_payment`, `settlement`; `label()` menyusun persen dari config: "DP 50%", "Pelunasan 50%"), `PaymentStatus`, `PayoutStatus`, `PayableType` (`booking`, `consultation`).
- `Support\PaymentSplit` adalah satu-satunya tempat rumus: DP = `intdiv(total * persen, 100)`, pelunasan = total dikurangi DP, sehingga sisa rupiah ganjil masuk pelunasan (17.500.001 menjadi 8.750.000 + 8.750.001). Total negatif melempar `InvalidArgumentException`. `Consultation::downPayment()` mendelegasikan ke sini.
- Nomor referensi: pesanan memakai `BookingCode` (`PSN-000012`), konsultasi memakai `payment.consultation_code_prefix` (`KSL-000045`).

### Catatan FK hapus

Semua FK ke `users`, `architect_profiles`, `bookings`, dan `consultations` memakai `restrictOnDelete`: akun atau pesanan yang sudah punya pembayaran sengaja tidak bisa dihapus (menghapus klien dengan pembayaran konsultasi melempar `QueryException`). Belum ada alur hapus akun; perilaku ini diterima dan diuji (`PaymentSchemaTest::test_deleting_client_with_paid_consultation_payment_fails`).

## Tagihan dan kontrak

- `Support\Payable` (`final readonly`): tipe, id, referensi, judul (nama paket atau "Konsultasi: {topik}"), klien, arsitek, total, `dueStage`, `onHold`; `amountDue()` memakai `PaymentSplit`, `isPayable()` = ada tahap jatuh tempo dan tidak ditahan.
- `Services\PayableResolver` menyusun `Payable` lewat kontrak pemilik sumbernya (`BookingBilling`, `ConsultationBilling`): `forBooking`, `forConsultation`, `resolve(Payment)`, `markStagePaid(Payment)` (DP pesanan memanggil `markDownPaymentPaid`, pelunasan pesanan `markSettlementPaid`, DP konsultasi `markPaid`, pelunasan konsultasi tidak mengubah status), `initialPayoutStatus(Payment)` (pelunasan pesanan `held`, lainnya `pending`; P-10), dan `dueForClient(User)` yang menggabungkan kedua sumber dengan satu query `whereIn` untuk pembayaran konsultasi (C17).
- P-11: pelunasan konsultasi jatuh tempo bila status `completed`, DP `verified` ada, dan pelunasan `verified` belum ada.
- `Contracts\PaymentLedger` (singleton, diikat ke `PaymentQueryService`): `hasPendingSubmission(PayableType, int)` dan `forSource(PayableType, int)` (urut id, dengan `payout`). Dipakai Booking untuk menolak pembatalan saat bukti DP sedang ditinjau.
- Test: `PayableResolverTest`.

## Event

`PaymentSubmitted`, `PaymentVerified`, `PaymentRejected`, `PayoutReleased` (belum dibuat).

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-05 Pembayaran DP (unggah bukti) | Sebagian (skema, nominal DP) | `PaymentSchemaTest`, `PaymentSplitTest` |
| FR-06 Pelunasan (unggah bukti) | Sebagian (skema, nominal pelunasan) | `PaymentSchemaTest`, `PaymentSplitTest` |
| FR-08 Verifikasi pembayaran oleh admin | Belum | - |
| FR-09 Penyaluran dana ke arsitek | Sebagian (tabel `payouts`) | `PaymentSchemaTest` |

## Keputusan terkait

K-01 (konsultasi berbayar), K-02 (skema pembayaran). Lihat `docs/decisions.md`.

P-06 dan P-07 (nominal ditetapkan sistem, rupiah bulat) serta P-19 (tabel FR) dari rencana iterasi 6 sudah tercermin di atas.
