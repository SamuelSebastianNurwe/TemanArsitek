# Modul Payment

- **Pemilik:** Muhammad Azra Pratama (NIM 707012400045)
- **Namespace:** `App\Modules\Payment` · **View:** `payment::` · **Provider:** `PaymentServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Azra_Pemesanan-Pembayaran.pdf`

Skema: DP dan pelunasan dengan bukti transfer diverifikasi admin, tanpa payment gateway. Persentase DP (`payment.down_payment_percent`, bawaan 50) dan batas unggah diambil dari `config/teman_arsitek.php`. Klien mengunggah bukti, admin memverifikasi atau menolaknya; admin lalu mencatat penyaluran dana ke arsitek.

## Rute

Web (klien, middleware `auth` + `role:client`; bukti juga untuk admin):

| Nama | URL | Fungsi |
|---|---|---|
| `payment.client.index` | `GET /pembayaran` | Tagihan yang perlu dibayar dan riwayat transaksi klien |
| `payment.bookings.create` / `.store` | `GET`, `POST /pembayaran/pesanan/{booking}` | Kartu tagihan dan unggah bukti DP atau pelunasan pesanan |
| `payment.consultations.create` / `.store` | `GET`, `POST /pembayaran/konsultasi/{consultation}` | Sama untuk konsultasi berbayar |
| `payment.proofs.show` | `GET /pembayaran/bukti/{payment}` | Bukti transfer inline (klien pengunggah dan admin) |

Web admin (`auth` + `role:admin`), prefiks `/admin/pembayaran`:

| Nama | URL | Fungsi |
|---|---|---|
| `payment.admin.payments.index` | `GET /admin/pembayaran` (`?status=submitted\|verified\|rejected\|all&type=booking\|consultation&search=`) | Antrean bukti; tab bawaan Menunggu verifikasi (terlama dulu); cari nama klien/arsitek atau kode (`PSN-000012`, `KSL-000045`); filter tak dikenal dialihkan ke rute tanpa query |
| `payment.admin.payments.show` | `GET /admin/pembayaran/{payment}` | Tagihan, data pengirim, pratinjau bukti, riwayat, kartu keputusan |
| `payment.admin.payments.verify` | `POST /admin/pembayaran/{payment}/verifikasi` | Verifikasi bukti |
| `payment.admin.payments.reject` | `POST /admin/pembayaran/{payment}/tolak` | Tolak bukti dengan `reason` wajib |

API (`/api/v1/payment`, `auth.token`, rute tanpa nama): `GET bills`, `GET payments`, `POST bookings/{booking}/payments`, `POST consultations/{consultation}/payments` (klien; 201), `GET payments/{payment}/proof` (klien pengunggah dan admin). Admin (`role:admin`): `GET admin/payments`, `GET admin/payments/{payment}` (memuat `client`, `architect`, `payable`), `POST admin/payments/{payment}/verify` (200 "Pembayaran terverifikasi."), `POST admin/payments/{payment}/reject` (200 "Pembayaran ditolak."); 422 pada `status` atau `reason`.

## Verifikasi admin (FR-06, FR-09 verifikasi)

- `Services\PaymentVerificationService::verify` dalam satu transaksi: mengunci baris pembayaran, menolak bila bukan `submitted` ("Pembayaran ini sudah diproses."), meneruskan efek ke modul sumber lewat `PayableResolver::markStagePaid` (DP pesanan mulai proyek, pelunasan pesanan menunggu konfirmasi klien, DP konsultasi membuka chat; galat sumber membatalkan seluruh transaksi dengan saran menolak bukti), menandai `verified` + `reviewed_*`, lalu membuat `Payout` (P-10: pelunasan pesanan `held`, lainnya `pending` dengan `ready_at`). Pelanggaran unik `payouts.payment_id` menjadi galat `status` (C20). Event `PaymentVerified`.
- `reject` hanya untuk `submitted`: status `rejected`, `rejection_reason`, `reviewed_*`, event `PaymentRejected`; sumber tidak berubah dan klien dapat mengunggah ulang.
- `paginateForAdmin`, `countByStatus`, `oldestSubmitted` melayani antrean admin (dan dasbor pada task berikutnya).
- Test: `PaymentVerificationTest`, `AdminPaymentApiTest`.

## Penyaluran dana (FR-09)

Rute web admin (`auth` + `role:admin`): `payment.admin.payouts.index` (`GET /admin/penyaluran-dana?status=pending|held|released|cancelled&search=`, bawaan `pending` terlama dulu; filter tak dikenal dialihkan ke rute tanpa query) dan `payment.admin.payouts.release` (`POST /admin/penyaluran-dana/{payout}/salurkan`, `transfer_reference` wajib, `note` opsional). Arsitek (`role:architect`): `payment.architect.payouts.index` (`GET /arsitek/dana-saya`, menu "Dana Saya"). API (`/api/v1/payment`): `GET admin/payouts`, `POST admin/payouts/{payout}/release` (200 "Penyaluran dana dicatat."), `GET payouts` (arsitek; `meta.totals`).

- P-10: dana DP (dan DP konsultasi) langsung `pending` ("Siap disalurkan"); pelunasan pesanan `held` sampai klien mengonfirmasi selesai. Admin hanya dapat menyalurkan `pending`; `held` ditolak, dan pesanan bersengketa menunda penyaluran (`BookingBilling::isOnHold`), keduanya galat `status`.
- `Services\PayoutService::release` (transaksi + `lockForUpdate` + cek ulang status) mengisi `released_at`, `released_by`, `transfer_reference`, `note`, lalu event `PayoutReleased`.
- `cancelUnreleasedForBooking` (`held`/`pending` menjadi `cancelled`, dana yang sudah `released` tidak disentuh) dan `makeHeldReadyForBooking` (`held` menjadi `pending` + `ready_at`) disediakan untuk alur selesai/batal/sengketa pesanan.
- Ringkasan pembayaran di detail pesanan menampilkan status penyaluran hanya untuk arsitek dan admin.
- Listener `Listeners\MakeHeldPayoutsReady` (didaftarkan di `PaymentServiceProvider`) mendengarkan `BookingCompleted` dan memanggil `makeHeldReadyForBooking`: dana pelunasan yang `held` menjadi `pending` setelah klien mengonfirmasi pekerjaan selesai (P-04).
- Listener `Listeners\CancelUnreleasedPayouts` (didaftarkan di `PaymentServiceProvider`) mendengarkan `BookingCancelled` dan memanggil `cancelUnreleasedForBooking` dengan catatan "Pesanan dibatalkan: {alasan}": dana `held`/`pending` menjadi `cancelled`, dana `released` tidak ditarik; pesanan yang dibatalkan sebelum DP tidak punya payout (0 baris).
- Test: `PayoutTest`, `Booking\CompletionConfirmationTest`, `Booking\DisputeTest`.

## Unggah bukti (FR-05, FR-06)

- `Services\PaymentSubmissionService::submit` menyimpan berkas lebih dulu (`Support\ProofStorage`, disk privat `payment.proof_disk`, folder `payment.proof_dir`, nama acak), lalu di dalam transaksi mengunci baris klien, meresolusi ulang `Payable`, dan menolak bila ada sengketa, tidak ada tagihan, atau bukti tahap yang sama masih `submitted`. Nominal selalu `Payable::amountDue()` (kolom `amount` dari klien diabaikan, P-07). Bila transaksi gagal, berkas yang baru disimpan dihapus. Bukti tidak pernah dihapus selain itu.
- P-08: bukti hanya bisa dibuka admin dan klien pengunggah (`PaymentPolicy::viewProof`); arsitek tidak. Disajikan inline dengan `X-Content-Type-Options: nosniff` dan `Cache-Control: private, no-store`; berkas hilang menjadi 404. Berkas tidak berada di disk `public`.
- P-09: unggah hanya JPG/JPEG/PNG, maksimal `uploads.max_image_kb` (5 MB).
- P-14: pesanan dalam sengketa tidak bisa dibayar; halaman menampilkan alasannya tanpa formulir.
- Tampilan: `payment::partials.booking-summary` (disisipkan di detail pesanan; datanya dari `Http\Composers\BookingSummaryComposer`) dan tombol Bayar DP/Bayar pelunasan di percakapan konsultasi (data dari `Http\Composers\ConsultationBillComposer`, hanya untuk klien pada konsultasi berbayar).
- Event: `PaymentSubmitted` (dikirim setelah commit).
- Test: `PaymentSubmissionTest`, `ProofAccessTest`, `ClientPaymentApiTest`.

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

`PaymentSubmitted` (klien mengunggah bukti), `PaymentVerified` dan `PaymentRejected` (admin memutuskan; dikirim setelah commit), `PayoutReleased` (admin mencatat transfer dana ke arsitek; dikirim setelah commit).

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-05 Pembayaran DP (unggah bukti) | Selesai (unggah bukti dan verifikasi admin) | `PaymentSubmissionTest`, `ProofAccessTest`, `ClientPaymentApiTest` |
| FR-06 Pelunasan (unggah bukti dan verifikasi) | Selesai | `PaymentSubmissionTest`, `ClientPaymentApiTest`, `PaymentVerificationTest`, `AdminPaymentApiTest` |
| FR-08 Verifikasi pembayaran oleh admin | Selesai | `PaymentVerificationTest`, `AdminPaymentApiTest` |
| FR-09 Penyaluran dana ke arsitek | Selesai (pembuatan `payouts` saat verifikasi, pencatatan penyaluran oleh admin, halaman Dana Saya) | `PaymentSchemaTest`, `PaymentVerificationTest`, `PayoutTest` |

## Keputusan terkait

K-01 (konsultasi berbayar), K-02 (skema pembayaran). Lihat `docs/decisions.md`.

P-06 dan P-07 (nominal ditetapkan sistem, rupiah bulat) serta P-19 (tabel FR) dari rencana iterasi 6 sudah tercermin di atas.
