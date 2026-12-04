# Iterasi 6 — Pemesanan, Pembayaran, dan Progres Proyek (Azra) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyelesaikan seluruh FR Azra: klien memesan paket proyek arsitek (FR-01, FR-02), arsitek mengirim penawaran atau menolak dengan alasan (FR-03, FR-04), pencatatan DP 50% dan pelunasan 50% dengan bukti transfer (FR-05, FR-08), verifikasi admin dan penyaluran dana ke arsitek (FR-06, FR-09), progres proyek (FR-07), ringkasan status untuk aktor berwenang (FR-10), sengketa (K-02), serta mengganti penandaan DP konsultasi sementara dari iterasi 5 dengan modul `Payment` yang sebenarnya.

**Architecture:** `Booking` memiliki `bookings`, mesin status pesanan (`BookingStatus` + tabel transisi), sengketa, dan kontrak `BookingBilling` yang dipanggil `Payment`. `Payment` memiliki `payments` (dua FK nullable: `booking_id` / `consultation_id`) dan `payouts`, menghitung nominal tahap lewat `PaymentSplit` (satu sumber aturan uang), menyimpan bukti di disk privat, dan memanggil `BookingBilling` / `ConsultationBilling` di dalam transaksi verifikasi. `ProjectProgress` memiliki `project_progress` (lampiran di kolom JSON, disk privat) dan memanggil `Booking` untuk pengajuan selesai. Halaman ringkasan `booking.show` (FR-10) menyertakan partial `Payment` dan `ProjectProgress` (ketiganya milik Azra). Perubahan modul lain dibatasi: `Consultation` (kontrak billing, hapus rute sementara, tombol bayar), `Catalog` (tombol pesan di detail desain), `AdminDashboard` (kontrak perluasan dasbor), `Shared` (menu, ikon).

**Tech Stack:** Laravel 12.41, PHP 8.2, Blade + `public/style/panel.css` + `public/style/public.css`, PHPUnit 11, Pint, MySQL lokal (`teman_arsitek_samuel`), SQLite `:memory:` untuk test. GD tidak terpasang. Tanpa dependensi baru.

**Spec:** `docs/ta/TA_Azra_Pemesanan-Pembayaran.pdf` (Tabel 3 FR-01–FR-10; Tabel 4 NFR-01–NFR-05; Tabel 5 UC "Mengatur Alur Pembayaran" + alternatif 5a/9a; Tabel 6 UC "Mengelola Pemesanan Arsitek" + 11a/13a; Gambar 5 BPMN to-be; §1.4 batasan masalah; §3.3.3 antarmuka klien/arsitek/admin; Bab IV riwayat transaksi, pembayaran konsultasi vs proyek) · `docs/decisions.md` K-02 (direvisi), K-04, K-05, K-11, K-12, K-14, K-15 · `docs/plans/2026-12-03-iterasi4-katalog-pencarian.md` (`ServicePackage`, `Design::publiclyVisible()`, `Rupiah`, `NormalizesRupiah`, `PublicProfileSlots`) · `docs/plans/2026-12-04-iterasi5-konsultasi-ulasan.md` (`ConsultationBilling`, rute sementara `consultation.admin.mark-paid`, `ConsultationCompleted`, `ReviewEligibilityCheck`; **kode nyata di `app/Modules/Consultation` dan `app/Modules/Engagement` menang bila berbeda dari rencana iterasi 5** — nama yang sudah diverifikasi ada di Global Constraints "Antarmuka iterasi 5 yang dipakai") · `docs/plans/2026-12-03-iterasi3-portofolio-profil-publik-admin.md` (`DashboardService`, `DashboardQueueItem`, pola moderasi).

---

## Keputusan perencana

Dicatat di sini dan, pada Task 15, di `docs/decisions.md` sebagai **K-16** (status: Menunggu persetujuan Azra; P-11 juga Sandro; P-15 Samuel; dikerjakan Samuel atas dasar K-12). Menjawab K-02 "Belum ditentukan" 2 dan K-05 "Belum ditentukan".

| # | Keputusan | Alasan |
|---|---|---|
| P-01 | Pesanan wajib memilih **satu paket proyek aktif** (`services.type = project`) milik arsitek `publiclyVisible()`; desain katalog **opsional** (harus milik arsitek yang sama dan `Design::publiclyVisible()`). Nama paket, label harga paket, dan judul desain **disalin** ke `bookings` saat diajukan; FK `service_id`/`design_id` `nullOnDelete`, sehingga K-14 P-18 (paket boleh dihapus) tetap berlaku. | K-04, K-05; ringkasan pesanan tidak berubah bila katalog diubah. |
| P-02 | "Arsitek menerima" (TA: status *Disetujui*) = arsitek **mengirim penawaran**: nominal, lingkup, durasi (hari). Klien lalu menyetujui (→ menunggu DP) atau menolak penawaran (→ dibatalkan dengan alasan). Penawaran **boleh** di luar rentang paket; tidak ada revisi penawaran (klien menolak lalu memesan ulang). | K-05 langkah 2–4; menjawab K-05 "Belum ditentukan" (rentang hanya acuan). |
| P-03 | 10 status pesanan dengan tabel transisi tetap di `BookingStatus::transitions()`; setiap aksi memeriksa status asal di dalam transaksi + `lockForUpdate`. Satu pesanan **belum-DP** (`pending`/`offered`) per klien–arsitek (penjaga klik ganda). Klien boleh membatalkan saat `pending`, `offered`, `awaiting_down_payment` (selama tidak ada bukti DP yang sedang diverifikasi). Setelah DP terverifikasi, pembatalan hanya lewat sengketa. | Mesin status eksplisit dan teruji; dana yang sudah masuk tidak bisa hilang lewat tombol batal. |
| P-04 | **(ditetapkan controller, mengikuti K-02/CLAUDE.md)** Urutan penyelesaian: arsitek **mengajukan selesai** (syarat: progres terakhir 100%) → `awaiting_settlement`: klien mengunggah bukti pelunasan → admin memverifikasi → pesanan `awaiting_confirmation`, `settlement_paid_at` terisi, payout pelunasan dibuat **`held`** (ditahan, tidak bisa disalurkan) → klien **mengonfirmasi** selesai → `completed` + `BookingCompleted` → payout pelunasan menjadi `pending` (siap disalurkan) → admin menyalurkan dengan nomor referensi. Klien boleh **minta revisi** (catatan wajib) → `in_progress`, dana tetap ditahan; arsitek mengajukan selesai lagi → langsung `awaiting_confirmation` (tanpa pembayaran kedua, karena `settlement_paid_at` sudah terisi). Tidak ada konfirmasi otomatis karena batas waktu; klien yang tidak merespons ditangani lewat sengketa. | K-02 (pelunasan ditahan admin sampai klien mengonfirmasi selesai); menjawab K-02 "Belum ditentukan" 2. |
| P-05 | **Sengketa**: klien atau arsitek membuka sengketa (alasan wajib) saat `in_progress`/`awaiting_confirmation`/`awaiting_settlement` → `disputed` (status asal disimpan). Selama sengketa: progres, pengajuan bukti bayar, dan penyaluran dana diblokir. Dana pelunasan yang `held` tetap dibekukan. Admin menyelesaikan dengan hasil `continue` (kembali ke status asal), `complete` (pelunasan sudah dibayar → `completed` + `BookingCompleted`, dana ditahan menjadi siap disalurkan; belum dibayar → `awaiting_settlement`), atau `cancel` (→ `cancelled`, event baru `BookingCancelled` → payout `pending` dan `held` dibatalkan). Pengembalian dana ke klien dicatat sebagai catatan resolusi (transfer manual di luar sistem). | K-02 "Perlindungan klien"; admin tetap bisa menonaktifkan akun arsitek lewat FR-09 Samuel. |
| P-06 | Satu tabel `payments` untuk proyek dan konsultasi dengan **dua FK nullable** (`booking_id`, `consultation_id`; tepat satu terisi, dijaga service + test), bukan polymorphic. FK keuangan `restrictOnDelete`; baris `payments`/`payouts` tidak pernah dihapus. Karena `consultations` meng-cascade dari `users`/`architect_profiles`, menghapus akun/profil yang punya pembayaran memicu galat FK — diterima, belum ada alur hapus (Global Constraints). | Integritas FK (pola K-15 P-11); jejak audit keuangan. |
| P-07 | Uang = **rupiah bulat** (`unsignedBigInteger`, cast `integer`, tanpa float). DP = `intdiv(total × payment.down_payment_percent, 100)` (dibulatkan ke bawah), pelunasan = `total − DP` (sisa rupiah ganjil masuk pelunasan; DP + pelunasan selalu = total). Nominal ditetapkan sistem, **tidak diketik klien**. `Payment\Support\PaymentSplit` satu-satunya tempat rumus; `Consultation::downPayment()` mendelegasikan ke sana (tetap `?int`, null bila `price` null) dan konstanta `Consultation::DOWN_PAYMENT_PERCENT` dihapus beserta semua pemakainya (Task 4). | K-02; mencegah selisih nominal. |
| P-08 | **(ditetapkan controller, mengikuti K-02/CLAUDE.md)** Bukti transfer: hanya JPG/JPEG/PNG ≤ 5120 KB (CLAUDE.md §4, K-02; PDF ditolak), disimpan di disk **privat** `local` folder `payment-proofs`, diunduh hanya lewat rute berotorisasi (klien pemilik + admin; arsitek **tidak** — bukti memuat rekening klien), `Content-Disposition: inline` + `X-Content-Type-Options: nosniff`. Bukti tidak pernah dihapus (termasuk yang ditolak). Klien juga mengisi bank pengirim, nama pemilik rekening, dan tanggal transfer. | Data sensitif; UC 5a/9a (unggah ulang setelah ditolak). |
| P-09 | Maksimal satu pembayaran `submitted` per (sumber, tahap); ditolak → klien mengunggah ulang (baris baru, riwayat tetap); tahap yang sudah `verified` tertutup. Serialisasi: pengajuan mengunci baris `users` klien; verifikasi/tolak mengunci baris `payments`; status sumber diperiksa ulang oleh kontrak billing di transaksi yang sama. | Mencegah DP ganda dan verifikasi ganda. |
| P-10 | **(ditetapkan controller, mengikuti K-02/CLAUDE.md)** Setiap pembayaran terverifikasi langsung membuat **payout** di transaksi verifikasi: DP proyek, DP konsultasi, dan pelunasan konsultasi → `pending` ("Siap disalurkan"; DP "langsung disalurkan", K-02); pelunasan proyek → `held` ("Ditahan admin") sampai `BookingCompleted` (listener `MakeHeldPayoutsReady` → `pending`). Admin mencatat transfer ke arsitek (nomor referensi wajib) → `released` + `PayoutReleased`; hanya `pending` yang bisa disalurkan. Nominal payout = nominal pembayaran (tanpa potongan platform). Rilis ditolak selama pesanan bersengketa. | TA UC langkah 11–12 (riwayat penyaluran); FR-09. |
| P-11 | Konsultasi berbayar: verifikasi DP memanggil `ConsultationBilling::markPaid()` di dalam transaksi (menggantikan rute sementara `consultation.admin.mark-paid` + API-nya, yang **dihapus**). Pelunasan konsultasi jatuh tempo bila konsultasi `completed`, punya DP terverifikasi, dan belum punya pelunasan terverifikasi — diturunkan dari data, sehingga `ConsultationCompleted` tidak perlu listener. Konsultasi tanpa DP (mode `require_payment = false`) tidak pernah ditagih. | K-15 P-05/P-06; satu sumber kebenaran status. |
| P-12 | `booking.show` (FR-10) dipakai klien, arsitek, dan admin (layout sesuai peran) dan menyertakan `payment::partials.booking-summary` dan `project-progress::partials.timeline` via `@include` + view composer di modul masing-masing (ketiganya milik Azra, pola K-15 P-12). Pesanan yang sudah ada tetap bisa dilihat/dibayar walau arsitek kemudian dinonaktifkan; pesanan **baru** mensyaratkan arsitek publik. | Satu halaman ringkasan tanpa query lintas modul di controller `Booking`. |
| P-13 | Progres: hanya arsitek pemilik saat `in_progress`; persen bulat 0–100 dan **tidak boleh turun** dari pembaruan sebelumnya; lampiran ≤ 3 gambar (JPG/JPEG/PNG ≤ 5120 KB, CLAUDE.md §4) disimpan di kolom JSON `attachments` (tanpa tabel baru, CLAUDE.md §3a) di disk privat, diunduh peserta pesanan + admin. Pembaruan progres tidak bisa diubah/dihapus (jejak audit). | FR-07; batasan masalah 5 (progres sebagai acuan penyelesaian). |
| P-14 | Kode referensi transfer diturunkan dari id (tanpa kolom): pesanan `PSN-000123`, konsultasi `KSL-000045`. Rekening tujuan dari config `payment.bank_accounts` (nilai contoh, diganti sebelum produksi). | Admin mencocokkan mutasi; tanpa `env()` baru. |
| P-15 | Dasbor admin diperluas lewat kontrak bertag `AdminDashboard\Contracts\DashboardExtension` (`queueItems()`, `stats()`); `Payment` mendaftarkan antrean bukti + statistik dana, `Booking` antrean sengketa + statistik pesanan. `DashboardQueueItem::$type` menjadi string bebas. | Dasbor milik Samuel tidak membaca tabel Azra secara langsung (§3.2). |
| P-16 | Menu: topbar klien + "Pesanan Saya", "Pembayaran"; panel arsitek + "Pesanan Masuk", "Dana Saya"; sidebar admin: slot `admin.orders`/`admin.payments` diganti `booking.admin.index`/`payment.admin.payments.index`, tambah "Penyaluran Dana"; "Laporan" tetap placeholder. Ikon baru `wallet`, `flag`. | K-07 catatan slot; TA §3.3.3. |
| P-17 | Event: `BookingCreated`, `BookingAccepted` (penawaran dikirim), `BookingRejected`, `BookingCompleted`, **baru** `BookingCancelled`; `PaymentSubmitted`, `PaymentVerified`, `PaymentRejected`, `PayoutReleased`; semua `ShouldDispatchAfterCommit`. Tidak ada sistem notifikasi: "notifikasi" TA = status + penghitung "perlu tindakan" di daftar. `BookingCancelled` diusulkan untuk CLAUDE.md §3.6 (PR tiga pemilik). | CLAUDE.md §3.6; ruang lingkup. |
| P-18 | Kelayakan ulasan: `Booking\Support\CompletedBookingReviewCheck` (klien punya pesanan `completed` dengan arsitek itu) didaftarkan dengan tag `ReviewEligibilityCheck::TAG`. Pesan tolak `ReviewEligibility::denyMessage()` (Engagement) diperluas menyebut pesanan selesai: "Ulasan hanya bisa diberikan setelah Anda menyelesaikan konsultasi berbayar atau pesanan dengan arsitek ini." | K-15 P-13. |
| P-19 | Penomoran FR mengikuti TA Tabel 3: FR-05 pencatatan DP (klien), FR-06 verifikasi DP (admin), FR-07 progres, FR-08 pencatatan pelunasan (klien), FR-09 verifikasi pelunasan + penyaluran dana (admin). Tabel status README `Payment` diperbaiki. Timestamp migrasi `2026_12_04_2000xx`. | Laporan Azra mengutip nomor TA. |

## Global Constraints

- Kerjakan di branch `samuel`. Jangan membuat branch/worktree lain (CLAUDE.md §6).
- **Prasyarat:** iterasi 4 dan 5 sudah selesai di branch ini (`ServicePackage`, `Design::publiclyVisible()`, `Rupiah`, `NormalizesRupiah`, `PublicProfileSlots::eagerLoad()`/`extendCardQuery()`, `ConsultationBilling`, `ConsultationCompleted`, `ReviewEligibilityCheck`, rute `consultation.admin.mark-paid`). Task 1 Step 1: `git log --oneline samuel | grep "K-15"` (commit `ba28aa1 [Consultation] seeder konsultasi demo, panduan tim iterasi 5, dan K-15`); jika kosong, **berhenti dan laporkan** (jangan lanjut).
- **Baseline test = hasil `php artisan test` saat mulai** (setelah iterasi 5: **727 test atau lebih**, 0 gagal; bila lebih kecil, berhenti dan laporkan). Catat di awal Task 1; setiap task: jumlah test ≥ task sebelumnya dan 0 gagal.
- **Jangan menjalankan `migrate`, `migrate:*`, `db:seed`, `db:wipe` terhadap MySQL.** Skema diverifikasi hanya lewat `php artisan test` (SQLite `:memory:` + `RefreshDatabase`). Perintah DB dicantumkan untuk Samuel di Task 15.
- Migrasi baru (tidak mengedit yang ada), masing-masing dengan `down()` benar. Timestamp wajib **setelah** migrasi terakhir iterasi 5 (`Engagement/.../2026_12_04_100003_create_reviews_table.php`) karena `payments.consultation_id` → `consultations` (`100000`); urutan `2026_12_04_2000xx` memenuhi itu:
  - `app/Modules/Booking/database/migrations/2026_12_04_200000_create_bookings_table.php`
  - `app/Modules/Payment/database/migrations/2026_12_04_200001_create_payments_table.php`
  - `app/Modules/Payment/database/migrations/2026_12_04_200002_create_payouts_table.php`
  - `app/Modules/ProjectProgress/database/migrations/2026_12_04_200003_create_project_progress_table.php`
- `composer.json` psr-4: `App\\Modules\\{Booking,Payment,ProjectProgress}\\Database\\Factories\\` → `app/Modules/<Modul>/database/factories/`, `...\\Database\\Seeders\\` → `.../seeders/` (sisipkan setelah baris `Engagement\\Database\\Seeders\\` yang saat ini terakhir; jangan lupa koma).
- **FK hapus (diterima, dicatat):** `consultations.client_id` dan `consultations.architect_id` memakai `cascadeOnDelete` (iterasi 5), sedangkan `payments.consultation_id` (dan semua FK keuangan) `restrictOnDelete` (P-06). Akibatnya, menghapus `users`/`architect_profiles` yang punya konsultasi berbayar dengan baris `payments` (atau pesanan) akan gagal dengan galat FK (`QueryException`). Ini **diterima**: saat ini tidak ada alur hapus akun/profil (admin hanya menonaktifkan, FR-09 Samuel). Catat di README Payment dan K-16; alur hapus akun di masa depan wajib menangani data keuangan lebih dulu.
- **Konvensi rute (hasil review iterasi 4):** parameter id memakai `->where('<param>', '[0-9]{1,18}')` (**bukan** `whereNumber()`), seperti `app/Modules/Consultation/routes/web.php`. Di berkas rute API (yang memakai `Route::prefix('v1/<modul>')`) pola yang sama dipasang per rute.
- **FormRequest daftar/filter** (`BookingIndexRequest`, `ArchitectBookingIndexRequest`, `AdminBookingIndexRequest`, `AdminPaymentIndexRequest`, `PayoutIndexRequest`) wajib `protected $redirectRoute = '<rute index itu sendiri>';` (pola `Consultation\Http\Requests\ConsultationIndexRequest`): nilai filter tidak dikenal → redirect ke index **tanpa query** (bukan `back()`, yang bisa berulang ke URL yang sama). Test per daftar: `test_invalid_filter_redirects_without_query`.
- **ID black-box:** `BK-`/`PY-`/`PP-` dimulai dari 01 di berkas baru dan **berurutan tanpa celah**; rentang di tiap task adalah perkiraan — task berikutnya melanjutkan dari ID terakhir yang benar-benar dipakai (cek `tail` berkas), bukan dari angka di rencana. Baris di berkas modul lain melanjutkan ID terakhirnya: `docs/testing/Consultation.md` terakhir `KS-42`, `docs/testing/Engagement.md` terakhir `EG-27`; baris lama yang tidak berlaku lagi diubah statusnya, tidak dihapus/dinomori ulang.
- **Uang:** semua nominal `int` rupiah (kolom `unsignedBigInteger`, cast `integer`); dilarang `float`/`round()`; rumus hanya di `PaymentSplit` (P-07); contoh wajib: total 17.500.001 → DP 8.750.000, pelunasan 8.750.001. Input nominal (penawaran, anggaran) memakai `App\Modules\Catalog\Http\Requests\Concerns\NormalizesRupiah`; batas `catalog.max_price`. Tampilan lewat `Catalog\Support\Rupiah`.
- Kunci config baru di `config/teman_arsitek.php` (tanpa `env()`):
  ```php
  'booking' => [
      'requirements_min_length' => 20,
      'text_max_length' => 3000,      // kebutuhan, lingkup penawaran
      'reason_max_length' => 1000,    // alasan tolak/batal/revisi/sengketa/resolusi
      'max_duration_days' => 365,
      'code_prefix' => 'PSN',
  ],
  'payment' => [
      'down_payment_percent' => 50,
      'proof_disk' => 'local',
      'proof_dir' => 'payment-proofs',
      'proof_mimes' => 'jpg,jpeg,png',
      'consultation_code_prefix' => 'KSL',
      'bank_accounts' => [
          ['bank' => 'Bank BCA', 'number' => '1234567890', 'holder' => 'Teman Arsitek (rekening contoh)'],
          ['bank' => 'Bank Mandiri', 'number' => '1300012345678', 'holder' => 'Teman Arsitek (rekening contoh)'],
      ],
  ],
  'project_progress' => [
      'max_attachments' => 3,
      'attachment_disk' => 'local',
      'attachment_dir' => 'project-progress',
      'attachment_mimes' => 'jpg,jpeg,png',
  ],
  ```
  Batas ukuran berkas = `uploads.max_image_kb` (5120).
- Enum (semua `label()`; yang ber-badge `badgeVariant()` ∈ `success|warning|danger|neutral|info`):
  - `App\Modules\Booking\Enums\BookingStatus`: `Pending='pending'` "Menunggu persetujuan" `warning`; `Offered='offered'` "Penawaran dikirim" `info`; `Rejected='rejected'` "Ditolak" `danger`; `AwaitingDownPayment='awaiting_down_payment'` "Menunggu DP" `warning`; `InProgress='in_progress'` "Dikerjakan" `success`; `AwaitingConfirmation='awaiting_confirmation'` "Menunggu konfirmasi klien" `info`; `AwaitingSettlement='awaiting_settlement'` "Menunggu pelunasan" `warning`; `Completed='completed'` "Selesai" `neutral`; `Cancelled='cancelled'` "Dibatalkan" `neutral`; `Disputed='disputed'` "Sengketa" `danger`.
    `transitions(): list<self>`: Pending→[Offered, Rejected, Cancelled]; Offered→[AwaitingDownPayment, Cancelled]; AwaitingDownPayment→[InProgress, Cancelled]; InProgress→[AwaitingSettlement, AwaitingConfirmation, Disputed] (AwaitingConfirmation hanya bila `settlement_paid_at` terisi, setelah revisi); AwaitingSettlement→[AwaitingConfirmation, Disputed]; AwaitingConfirmation→[Completed, InProgress, Disputed]; Disputed→[InProgress, AwaitingSettlement, AwaitingConfirmation, Completed, Cancelled]; Rejected/Completed/Cancelled→[]. `canTransitionTo(self): bool`; `isOpen(): bool` (bukan Rejected/Completed/Cancelled); `static preDownPayment(): list<self>` = [Pending, Offered]; `canBeDisputed(): bool` (InProgress, AwaitingSettlement, AwaitingConfirmation).
  - `DisputeOutcome`: `Continue='continue'` "Lanjutkan pekerjaan", `Complete='complete'` "Nyatakan pekerjaan selesai", `Cancel='cancel'` "Batalkan pesanan".
  - `App\Modules\Payment\Enums\PayableType`: `Booking='booking'` "Pesanan proyek", `Consultation='consultation'` "Konsultasi berbayar".
  - `PaymentStage`: `DownPayment='down_payment'` "DP 50%", `Settlement='settlement'` "Pelunasan 50%" (angka label dari config).
  - `PaymentStatus`: `Submitted='submitted'` "Menunggu verifikasi" `warning`, `Verified='verified'` "Terverifikasi" `success`, `Rejected='rejected'` "Ditolak" `danger`.
  - `PayoutStatus`: `Held='held'` "Ditahan admin" `info`, `Pending='pending'` "Siap disalurkan" `warning`, `Released='released'` "Disalurkan" `success`, `Cancelled='cancelled'` "Dibatalkan" `neutral`; `isReleasable(): bool` (hanya Pending); `static unreleased(): list<self>` = [Held, Pending].
- Rute web baru (`->where('<param>', '[0-9]{1,18}')` untuk semua `{booking}`, `{payment}`, `{payout}`, `{progress}`, `{architectProfile}`, `{consultation}`; `{index}` → `->where('index', '[0-9]{1,2}')`; jangan `whereNumber()`):
  | Nama | Method & URI | Middleware |
  |---|---|---|
  | `booking.client.create` / `.store` | GET/POST `/pesan/{architectProfile}` (GET `?paket=&desain=`) | `auth`, `role:client` |
  | `booking.client.index` | GET `/pesanan` | `auth`, `role:client` |
  | `booking.client.accept-offer` / `.decline-offer` / `.cancel` | POST `/pesanan/{booking}/setujui-penawaran`, `/tolak-penawaran`, `/batalkan` | `auth`, `role:client` |
  | `booking.client.confirm-completion` / `.request-revision` | POST `/pesanan/{booking}/konfirmasi-selesai`, `/minta-revisi` | `auth`, `role:client` |
  | `booking.show` | GET `/pesanan/{booking}` | `auth`, `role:client,architect,admin` + policy |
  | `booking.disputes.store` | POST `/pesanan/{booking}/sengketa` | `auth`, `role:client,architect` |
  | `booking.architect.index` | GET `/arsitek/pesanan` | `auth`, `role:architect` |
  | `booking.architect.accept` / `.reject` | POST `/arsitek/pesanan/{booking}/terima`, `/tolak` | `auth`, `role:architect` |
  | `booking.admin.index` | GET `/admin/pesanan` | `auth`, `role:admin` |
  | `booking.admin.disputes.resolve` | POST `/admin/pesanan/{booking}/selesaikan-sengketa` | `auth`, `role:admin` |
  | `payment.client.index` | GET `/pembayaran` | `auth`, `role:client` |
  | `payment.bookings.create` / `.store` | GET/POST `/pembayaran/pesanan/{booking}` | `auth`, `role:client` |
  | `payment.consultations.create` / `.store` | GET/POST `/pembayaran/konsultasi/{consultation}` | `auth`, `role:client` |
  | `payment.proofs.show` | GET `/pembayaran/{payment}/bukti` | `auth`, `role:client,admin` + policy |
  | `payment.architect.payouts.index` | GET `/arsitek/dana` | `auth`, `role:architect` |
  | `payment.admin.payments.index` / `.show` | GET `/admin/pembayaran`, `/admin/pembayaran/{payment}` | `auth`, `role:admin` |
  | `payment.admin.payments.verify` / `.reject` | POST `/admin/pembayaran/{payment}/verifikasi`, `/tolak` | `auth`, `role:admin` |
  | `payment.admin.payouts.index` / `.release` | GET `/admin/penyaluran`, POST `/admin/penyaluran/{payout}/salurkan` | `auth`, `role:admin` |
  | `project-progress.store` / `.complete` | POST `/arsitek/pesanan/{booking}/progres`, `/ajukan-selesai` | `auth`, `role:architect` |
  | `project-progress.attachments.show` | GET `/progres/{progress}/lampiran/{index}` | `auth`, `role:client,architect,admin` + policy |
  **Dihapus:** `consultation.admin.mark-paid` (POST `/admin/konsultasi/{consultation}/tandai-dibayar`) + API POST `/api/v1/consultation/admin/consultations/{consultation}/mark-paid` (rincian di Task 7).
- Rute API baru (tanpa nama; berkas rute menulis `v1/<modul>`):
  - `/api/v1/booking` — `role:client`: POST `bookings`, POST `bookings/{booking}/accept-offer|decline-offer|cancel|confirm-completion|request-revision`; `role:client,architect,admin`: GET `bookings` (milik peran; admin semua, `?status=`), GET `bookings/{booking}` (ringkasan FR-10); `role:client,architect`: POST `bookings/{booking}/disputes`; `role:architect`: POST `bookings/{booking}/accept`, `bookings/{booking}/reject`; `role:admin`: POST `admin/bookings/{booking}/resolve-dispute`.
  - `/api/v1/payment` — `role:client`: GET `bills`, GET `payments`, POST `bookings/{booking}/payments`, POST `consultations/{consultation}/payments` (multipart); `role:client,admin`: GET `payments/{payment}/proof`; `role:architect`: GET `payouts`; `role:admin`: GET `admin/payments` (`?status=&type=`), GET `admin/payments/{payment}`, POST `admin/payments/{payment}/verify`, POST `admin/payments/{payment}/reject`, GET `admin/payouts` (`?status=`), POST `admin/payouts/{payout}/release`.
  - `/api/v1/project-progress` — `role:architect`: POST `bookings/{booking}/updates` (multipart), POST `bookings/{booking}/completion`; `role:client,architect,admin`: GET `bookings/{booking}/updates`, GET `updates/{progress}/attachments/{index}`.
  - Semua grup: `auth.token`. Bentuk respons `{"message": ..., "data": ...}`; koleksi `Resource::collection($paginator)->additional(['message' => 'OK'])`; buat = 201; 404 `{"message": "Data tidak ditemukan."}`; 403 kebijakan `'Anda tidak memiliki akses ke fitur ini.'`; galat status = 422 dengan kunci `status`.
- Semua perubahan status: `DB::transaction` + `lockForUpdate()` + cek status asal; gagal → `ValidationException` kunci `status` berbahasa Indonesia (bukan 500, tanpa event). Event `ShouldDispatchAfterCommit`. Penulisan lintas modul hanya lewat kontrak/service pemilik (CLAUDE.md §3).
- **Antarmuka iterasi 5 yang dipakai (sudah diverifikasi terhadap kode di branch `samuel`; pakai nama persis ini):**
  - `App\Modules\Consultation\Contracts\ConsultationBilling` (singleton di `ConsultationServiceProvider::register()`): `findAwaitingPayment(int $consultationId): ?Consultation` (jenis `paid` + status `awaiting_payment`, selain itu null); `markPaid(int $consultationId): Consultation` — membuka `DB::transaction` sendiri + `lockForUpdate` (di dalam transaksi Payment menjadi savepoint), `awaiting_payment` → `active` (`paid_at`, `started_at`, `last_message_at`) + pesan sistem "Pembayaran DP terverifikasi. Percakapan dibuka.", **tanpa event**; selain `awaiting_payment` (atau id tidak ada/bukan `paid`) melempar `ValidationException` kunci `status` "Konsultasi ini tidak sedang menunggu pembayaran.".
  - `Consultation` (tabel `consultations`): kolom `type` (`ConsultationType::Quick|Paid`), `status`, `client_id` (cascade), `architect_id` **nullable** (Tanya Singkat; cascade), `service_id`, `package_name`, `price` (nullable, bulat rupiah), `topic`, `paid_at`, `completed_at`; scope `paid()`, `quick()`, `open()`, `forClient(User)`, `forArchitect(ArchitectProfile)`; `priceLabel(): ?string`; `downPayment(): ?int` (**null bila `price` null**). `ConsultationStatus`: `Requested`, `AwaitingPayment`, `Active`, `Completed`, `Rejected`, `Cancelled`, `Answered`. Factory state: `awaitingPayment()`, `active()`, `completed()`, `rejected()`, `cancelled()`, `quick()`, `forClient(User)`, `forArchitect(ArchitectProfile)`. Rute: `consultation.show` GET `/konsultasi/{consultation}` (`role:client,architect`; admin 403), `consultation.client.create` GET `/konsultasi/ajukan/{architect}` (**parameter `{architect}`**, bukan `{architectProfile}`: `route('consultation.client.create', ['architect' => $profile->id])` atau argumen posisi).
  - `ConsultationCompleted` (`final`, `ShouldDispatchAfterCommit`, `public readonly Consultation $consultation`) dikirim `ConsultationService::complete()`; Payment **tidak** mendengarkannya (P-11).
  - `App\Modules\Engagement\Contracts\ReviewEligibilityCheck`: `TAG = 'engagement.review-eligibility'`, `allows(User $client, ArchitectProfile $architect): bool`; didaftarkan di **`register()`** provider: `$this->app->tag([Kelas::class], ReviewEligibilityCheck::TAG)` (pola `ConsultationServiceProvider` + `Consultation\Support\CompletedConsultationReviewCheck`). `Engagement\Services\ReviewEligibility::canWrite(User, ArchitectProfile)` dan `denyMessage()` (saat ini hanya menyebut konsultasi berbayar; diubah di Task 12). Rute ulasan: `engagement.reviews.edit` GET `/arsitek/{architectProfile}/ulasan/tulis`, `engagement.reviews.save` PUT `/arsitek/{architectProfile}/ulasan` (`role:client`).
  - `App\Modules\Architect\Contracts\PublicProfileSlots`: konstanta `LAYANAN_HARGA='layanan-harga'`, `ULASAN='ulasan'`, `PROFIL_AKSI='profil-aksi'`, `KARTU_HARGA='kartu-harga'`, `KARTU_RATING='kartu-rating'`; `register(string $slot, string $view)`, `extendCardQuery(Closure)`/`cardQueryExtensions()`, `eagerLoad(string)`/`eagerLoads()`, `viewsFor(string)`. View slot hanya menerima **`$profile`** (`<x-architect::slot>` meng-`@include` dengan `['profile' => $profile]`); mode pratinjau dideteksi di view sendiri: `request()->routeIs('architect.public.preview')` (pola `consultation::slots.profile-actions`). Relasi `activeServices` sudah di-`eagerLoad` oleh Catalog dan Consultation (Booking cukup memfilter koleksi `activeServices` per `type`, tanpa kueri baru). View slot dirender berurutan sesuai urutan provider di `bootstrap/providers.php` (Consultation → Engagement → Booking), jadi tombol Pesan muncul setelah tombol konsultasi dan favorit.
  - **Shared:** topbar klien = `$clientMenu` di `app/Modules/Shared/resources/views/layouts/public.blade.php`, tuple **2 elemen** `[label, routeName]` (aktif = `routeIs($routeName)` persis; dirender hanya bila `Route::has`), isi saat ini `['Konsultasi Saya', 'consultation.client.index']`, `['Favorit Saya', 'engagement.favorites.index']`. Panel arsitek = `$architectMenu` di `layouts/architect.blade.php`, tuple **4 elemen** `[label, routeName, icon, activePattern]`, isi: Profil Saya, Portofolio Saya, Desain Saya, Layanan & Harga, Permintaan Konsultasi (`consultation.architect.index`), Lihat Halaman Publik. Sidebar admin = `$teamMenu` di `partials/admin-sidebar.blade.php`, tuple 4 elemen, isi: Moderasi Desain, Kategori, Lokasi, Konsultasi (`consultation.admin.index`, `chat`), Moderasi Ulasan (`engagement.admin.reviews.index`, `star`), **placeholder** `['Pemesanan', 'admin.orders', 'cart', 'admin.orders*']`, `['Pembayaran', 'admin.payments', 'card', 'admin.payments*']`, `['Laporan', 'admin.reports', 'chart', 'admin.reports*']` (rute tak ada → "Segera hadir"; "Laporan" tetap placeholder sehingga asersi `assertSee('Segera hadir')` di `PanelLayoutTest`/`RoleAccessTest` tetap lulus). Ikon yang sudah ada di `components/icon.blade.php`: home, shield, image, users, user, grid, box, cart, card, chart, logout, search, eye, upload, check, x, info, alert, menu, ruler, arrow-left, chevron-left, chevron-right, inbox, tag, map-pin, chat, heart, star, clock — `wallet` dan `flag` **belum ada** (ditambah Task 2).
  - **Config yang sudah ada:** `pagination.per_page` (10), `uploads.max_image_kb` (5120), `uploads.image_mimes`, `catalog.max_price`, `catalog.max_area_m2`, `consultation.*` (`require_payment`, `quick_limit`, `quick_period_days`, `topic_max_length`, `message_min_length`, `message_max_length`, `reason_max_length`, `messages_page_size`, `poll_interval_seconds`, `quick_answers.{cost,duration,permit,process,payment,other}`), `engagement.*` (`review_min_length`, `review_max_length`, `profile_reviews_limit`, `favorites_per_page`). Blok baru `booking`, `payment`, `project_progress` ditambahkan di akhir array, setelah `engagement`.
- Visibilitas tidak pernah ditulis ulang: `ArchitectProfile::publiclyVisible()`/`isPubliclyVisible()`, `Design::publiclyVisible()`/`isPubliclyVisible()`, `ServicePackage::active()`.
- Berkas uji: `Storage::fake('local')` (bukti, lampiran) dan `UploadedFile::fake()->create('bukti.jpg', 10, 'image/jpeg')` (PDF untuk uji penolakan: `->create('bukti.pdf', 10, 'application/pdf')`); > 5 MB: `->create('besar.jpg', 5121, 'image/jpeg')`. Jangan `->image()` (GD tidak ada).
- Layout: klien `shared::layouts.public`, arsitek `shared::layouts.architect`, admin `shared::layouts.admin`; halaman bersama memilih `$layout` di controller (pola K-15). Teks UI Bahasa Indonesia; tanggal `locale('id')->translatedFormat('d F Y')`.
- Setiap task: `php artisan test` hijau, `./vendor/bin/pint --test` bersih, `php artisan view:cache && php artisan view:clear` bila menyentuh view, lalu commit. Pesan commit diawali tag modul, diakhiri baris kosong + trailer:
  `git commit -m "[Booking] ..." -m "Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"`
  Perubahan modul lain (`Shared`, `Consultation`, `Catalog`, `AdminDashboard`) → commit terpisah bertag modul itu.
- DoD per FR (CLAUDE.md §5): feature test berhasil + validasi gagal + 401 (API) / redirect login (web) + 403; README modul (FR → Selesai + berkas test); baris black-box di `docs/testing/Booking.md` (`BK-xx`), `docs/testing/Payment.md` (`PY-xx`), `docs/testing/ProjectProgress.md` (`PP-xx`) dengan kolom `| ID | FR | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil aktual | Status |`; "Hasil aktual" = `Sesuai (otomatis: \`KelasTest::test_x\`)` + `Lulus`; cek peramban = `Menunggu cek manual` (desktop + 360 px).

## Review Focus

- **Nominal ganjil dan nominal yang diutak-atik**: total 17.500.001 → tagihan DP 8.750.000, pelunasan 8.750.001, payout sama persis, jumlah = total; field `amount` yang disisipkan klien di form/API diabaikan → test di Task 4, Task 6, Task 7.
- **Klik ganda / permintaan basi pada uang dan status** (verifikasi dua kali, verifikasi setelah ditolak, verifikasi setelah pesanan dibatalkan/bersengketa, unggah bukti kedua saat masih diverifikasi, setujui penawaran dua kali, salurkan dana dua kali, salurkan dana pelunasan yang masih `held`): yang kedua 422/galat `status`, tanpa payout/event ganda → test di Task 3, Task 6, Task 7, Task 8, Task 11.
- **Akses berkas privat dan jenis berkas** (bukti transfer oleh klien lain, arsitek, tamu; lampiran progres oleh orang luar; unggahan PDF/GIF ditolak; tebakan URL `/storage/payment-proofs/...`): 403 / login / 404, berkas tidak berada di disk `public` → test di Task 6, Task 9.
- **Transisi tidak sah lewat POST/API langsung** (bayar DP untuk pesanan `pending`, progres saat `awaiting_down_payment`, konfirmasi selesai saat `in_progress` atau `awaiting_settlement` (sebelum pelunasan terverifikasi), sengketa pada `completed`, bayar saat `disputed`, ajukan selesai dengan progres < 100%): 422 berbahasa Indonesia, data tetap → test di Task 1 (tabel transisi), Task 3, Task 6, Task 9, Task 10, Task 11.
- **Orang ketiga dan perubahan visibilitas** (arsitek lain/klien lain membuka `booking.show`, arsitek dinonaktifkan setelah pesanan berjalan, desain disembunyikan setelah dipesan): 403 untuk orang luar; pesanan berjalan tetap bisa dilihat/dibayar; pesanan baru ke arsitek tidak publik 404; daftar tanpa N+1 → test di Task 2, Task 12.

---

## Struktur berkas (ringkas)

```
app/Modules/Booking/
  Enums/{BookingStatus,DisputeOutcome}.php, Models/Booking.php, Policies/BookingPolicy.php      (T1, T2)
  Services/{BookingService,BookingResponseService,BookingLifecycleService,DisputeService,
            BookingBillingService,BookingQueryService}.php                                       (T2, T3, T5, T10–T12)
  Contracts/BookingBilling.php, Support/{BookingCode,CompletedBookingReviewCheck,
            BookingDashboardExtension}.php                                                       (T1, T5, T12, T13)
  Events/{BookingCreated,BookingAccepted,BookingRejected,BookingCompleted,BookingCancelled}.php (T2, T3, T5, T11)
  Http/..., resources/views/{client,architect,admin,show,slots,partials}/..., routes/{web,api}.php
  database/{migrations,factories,seeders}/...
app/Modules/Payment/
  Enums/{PayableType,PaymentStage,PaymentStatus,PayoutStatus}.php, Models/{Payment,Payout}.php  (T4)
  Support/{PaymentSplit,Payable,ProofStorage,PaymentDashboardExtension}.php                     (T4–T6, T13)
  Services/{PayableResolver,PaymentSubmissionService,PaymentVerificationService,PayoutService,
            PaymentQueryService}.php, Policies/PaymentPolicy.php, Listeners/{CancelUnreleasedPayouts,MakeHeldPayoutsReady}.php (T5–T8, T10, T11)
  Events/{PaymentSubmitted,PaymentVerified,PaymentRejected,PayoutReleased}.php                  (T6–T8)
  Http/..., resources/views/{client,admin,architect,partials}/..., routes/{web,api}.php, database/...
app/Modules/ProjectProgress/
  Models/ProjectProgress.php, Services/{ProgressService,ProjectCompletionService}.php,
  Support/AttachmentStorage.php, Policies/ProjectProgressPolicy.php, Http/..., resources/views/partials/timeline.blade.php,
  routes/{web,api}.php, database/...                                                             (T9, T10)
app/Modules/Consultation/ (ConsultationBilling + 2 method, downPayment + ConsultationResponseService + teks DP, hapus mark-paid, tombol bayar) (T4, T5, T6, T7)
app/Modules/Engagement/Services/ReviewEligibility.php (denyMessage menyebut pesanan selesai)  (T12)
config/teman_arsitek.php (blok booking/payment/project_progress T1; quick_answers tanpa "50%" T4)
app/Modules/Catalog/resources/views/public/design-show.blade.php (tombol pesan)                 (T2)
app/Modules/AdminDashboard/ (Contracts/DashboardExtension, DashboardService, view)               (T13)
app/Modules/Shared/ (menu klien/arsitek, sidebar admin, ikon wallet/flag)                        (T2, T3, T7, T8)
docs/testing/{Booking,Payment,ProjectProgress}.md
```

---

### Task 1: [Booking] Skema pesanan, mesin status, model, factory, config

**Files:**
- Create: migrasi `200000`; `app/Modules/Booking/Enums/{BookingStatus,DisputeOutcome}.php`; `app/Modules/Booking/Models/Booking.php`; `app/Modules/Booking/Support/BookingCode.php`; `app/Modules/Booking/database/factories/BookingFactory.php`
- Modify: `composer.json` (psr-4 tiga modul), `config/teman_arsitek.php` (blok `booking`, `payment`, `project_progress`), `app/Modules/Booking/README.md`
- Test: `tests/Feature/Booking/BookingSchemaTest.php`, `tests/Unit/Booking/BookingStatusTest.php`

**Interfaces:**
- Tabel `bookings`: `id`; `client_id` FK `users` `restrictOnDelete`; `architect_id` FK `architect_profiles` `restrictOnDelete`; `service_id` FK `services` nullable `nullOnDelete`; `design_id` FK `designs` nullable `nullOnDelete`; `package_name` string(120); `package_price_label` string(80); `design_title` string(150) nullable; `status` enum(10 nilai) default `pending`; `site_location` string(150); `land_area`, `building_area` unsignedInteger nullable; `budget` unsignedBigInteger nullable; `requirements` text; `offer_amount` unsignedBigInteger nullable; `offer_scope` text nullable; `offer_duration_days` unsignedSmallInteger nullable; `rejection_reason`, `cancellation_reason`, `revision_note`, `dispute_reason`, `dispute_resolution` text nullable; `cancelled_by`, `disputed_by`, `dispute_resolved_by` FK `users` nullable `nullOnDelete`; `status_before_dispute` string(30) nullable; `dispute_outcome` string(20) nullable; `responded_at`, `offer_accepted_at`, `started_at`, `completion_requested_at`, `settlement_paid_at`, `completion_confirmed_at`, `completed_at`, `cancelled_at`, `disputed_at`, `dispute_resolved_at` timestamp nullable; timestamps; index `['client_id','status']`, `['architect_id','status']`, `['status','updated_at']`.
- `Booking` (`#[UseFactory]`; policy di Task 2): `$fillable = []` (diisi service via `forceFill`); casts enum `status`, `status_before_dispute` (`BookingStatus`), `dispute_outcome` (`DisputeOutcome`), timestamp → datetime, angka → integer. Relasi: `client(): BelongsTo<User>`, `architectProfile(): BelongsTo` (`architect_id`), `servicePackage(): BelongsTo<ServicePackage>` (`service_id`), `design(): BelongsTo<Design>`. Scope: `scopeForClient(Builder, User)`, `scopeForArchitect(Builder, ArchitectProfile)`, `scopeWithStatus(Builder, BookingStatus ...$statuses)`, `scopeOpen(Builder)`. Method: `code(): string` (`BookingCode::for($this->id)`), `isParticipant(User $user): bool` (klien = `client_id`; arsitek = `architect_id === $user->architectProfile?->id`), `moveTo(BookingStatus $to): void` (melempar `LogicException` bila `! $this->status->canTransitionTo($to)`; hanya mengisi `status`), `offerLabel(): ?string` (`Rupiah::format`).
- `BookingCode::for(int $id): string` → `"PSN-".str_pad($id, 6, '0', STR_PAD_LEFT)` (prefiks dari `booking.code_prefix`).
- `BookingFactory` default `pending` (`client_id => User::factory()->client()`, `architect_id => ArchitectProfile::factory()->verified()`, `service_id => ServicePackage::factory()` milik arsitek yang sama, salinan `package_name`/`package_price_label`, `site_location` "Kota Bandung, Antapani", `requirements` 1 paragraf). State: `offered(int $amount = 18_000_000)` (offer_* + `responded_at`), `rejected(string $reason = 'Jadwal saya penuh sampai akhir tahun.')`, `awaitingDownPayment(int $amount = 18_000_000)`, `inProgress(...)`, `awaitingConfirmation(...)`, `awaitingSettlement(...)`, `completed(...)`, `cancelled()`, `disputed(BookingStatus $from = BookingStatus::InProgress)`, `settlementPaid()` (mengisi `settlement_paid_at`; dipakai `awaitingConfirmation()` dan `completed()` secara bawaan), `forClient(User)`, `forArchitect(ArchitectProfile)`, `withDesign(Design)`. Setiap state mengisi stempel waktu yang sesuai.

- [ ] **Step 1: Prasyarat dan baseline** — `git log --oneline samuel | grep "K-15"` harus menemukan commit; jika tidak, berhenti dan laporkan. `php artisan test` → catat jumlah lulus.
- [ ] **Step 2: Tulis test yang gagal**
  - `BookingSchemaTest::test_table_has_expected_columns` (`Schema::hasColumns`).
  - `test_snapshot_survives_package_and_design_deletion`: hapus paket dan desain → `service_id`/`design_id` null, `package_name`/`design_title` tetap.
  - `test_client_and_architect_cannot_be_deleted_while_booked`: hapus `User` klien → `QueryException`.
  - `test_scopes_and_participant`: `forClient`, `forArchitect`, `open()`; `isParticipant` true untuk klien & arsitek pemilik, false untuk klien lain, arsitek lain, admin.
  - `test_code_is_zero_padded`: id 12 → `"PSN-000012"`.
  - `test_move_to_rejects_illegal_transition`: `pending` → `moveTo(Completed)` → `LogicException`; `moveTo(Offered)` ok.
  - `test_migration_is_reversible`: `require` migrasi → `down()` → tabel hilang → `up()`.
  - `BookingStatusTest`: label + badge 10 nilai; `test_transition_table` — untuk **setiap** pasangan (from, to) dari 10×10 nilai, `canTransitionTo` sama dengan tabel di Global Constraints (dataset eksplisit); status akhir tidak punya transisi; `canBeDisputed()` hanya 3 nilai; `preDownPayment()`; `DisputeOutcome` label.
- [ ] **Step 3:** `composer dump-autoload`; `php artisan test --filter="BookingSchemaTest|BookingStatusTest"` → FAIL.
- [ ] **Step 4:** Implementasikan migrasi, enum, model, `BookingCode`, factory, config.
- [ ] **Step 5:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 6:** README Booking: tabel `bookings` + kolom, enum + tabel transisi, P-01/P-03, kode `PSN-`.
- [ ] **Step 7: Commit:** `[Booking] tabel pesanan, mesin status, model, dan factory`

---

### Task 2: [Booking] Klien mengajukan pesanan (FR-01, FR-02), halaman pesanan, tombol Pesan + menu klien

**Files:**
- Create: `app/Modules/Booking/Services/BookingService.php`, `app/Modules/Booking/Policies/BookingPolicy.php`, `app/Modules/Booking/Events/BookingCreated.php`, `app/Modules/Booking/Http/Requests/{StoreBookingRequest,BookingIndexRequest}.php`, `app/Modules/Booking/Http/Controllers/Web/{ClientBookingController,BookingController}.php`, `app/Modules/Booking/Http/Controllers/Api/BookingController.php`, `app/Modules/Booking/Http/Resources/BookingResource.php`, `app/Modules/Booking/resources/views/client/{index,create}.blade.php`, `app/Modules/Booking/resources/views/show.blade.php`, `app/Modules/Booking/resources/views/components/booking-row.blade.php`, `app/Modules/Booking/resources/views/slots/profile-order.blade.php`, `app/Modules/Booking/resources/views/partials/design-order-button.blade.php`, `app/Modules/Booking/routes/{web,api}.php`, `docs/testing/Booking.md`
- Modify: `BookingServiceProvider` (slot `PROFIL_AKSI`), `Models/Booking.php` (`#[UsePolicy]`), `app/Modules/Catalog/resources/views/public/design-show.blade.php` (**Catalog**: `@includeWhen(Route::has('booking.client.create'), 'booking::partials.design-order-button', ['design' => $design])`), `app/Modules/Shared/resources/views/layouts/public.blade.php` (**Shared**: menu klien), `app/Modules/Shared/resources/views/components/icon.blade.php` (**Shared**: ikon `wallet`, `flag`), `tests/Feature/Shared/PublicLayoutTest.php`, README Booking
- Test: `tests/Feature/Booking/BookingRequestTest.php`, `tests/Feature/Booking/BookingApiTest.php`, `tests/Feature/Booking/OrderButtonTest.php`

**Interfaces:**
- `BookingService`:
  - `create(User $client, ArchitectProfile $architect, ServicePackage $package, ?Design $design, array $brief): Booking` — arsitek `isPubliclyVisible()` (selain itu `ModelNotFoundException`); paket milik arsitek, `type = Project`, aktif (selain itu `ValidationException(['service_id' => 'Pilih paket proyek arsitek ini.'])`); desain (bila ada) milik arsitek dan `isPubliclyVisible()` (selain itu `['design_id' => 'Desain tidak tersedia untuk dipesan.']`); di dalam transaksi + `lockForUpdate` baris `users` klien: sudah ada pesanan `preDownPayment()` klien–arsitek → `['service_id' => 'Anda masih punya pesanan yang menunggu tanggapan arsitek ini.']`; salin `package_name`, `package_price_label` (`priceLabel()`), `design_title`; `$brief` = `site_location`, `land_area`, `building_area`, `budget`, `requirements`; dispatch `BookingCreated`.
  - `projectPackages(ArchitectProfile $architect): Collection<int, ServicePackage>` — `activeServices` bertipe proyek.
  - `paginateForClient(User $client, string $filter): LengthAwarePaginator` — filter `open` (bawaan), `closed`, `all`; `with('architectProfile.user')`; urut `updated_at` desc, `id` desc; `pagination.per_page`; `withQueryString()`. `countForClient(User): array<string,int>`.
- `BookingCreated|...` (semua event Booking): `final class X implements ShouldDispatchAfterCommit { public function __construct(public readonly Booking $booking) {} }`.
- `BookingPolicy`: `view` = `isParticipant()` atau admin; aksi klien (`decideOffer`, `cancel`, `confirmCompletion`) = klien pemilik; `respond`, `postProgress` = arsitek pemilik; `dispute` = peserta. Deny → `'Anda tidak memiliki akses ke fitur ini.'`.
- `StoreBookingRequest` (pakai `NormalizesRupiah` untuk `budget`): `service_id` required|integer; `design_id` nullable|integer; `site_location` required|string|max:150; `land_area`, `building_area` nullable|integer|min:1|max:`catalog.max_area_m2`; `budget` nullable|integer|min:1|max:`catalog.max_price`; `requirements` required|string|min:`booking.requirements_min_length`|max:`booking.text_max_length`. Pesan: "Pilih paket proyek.", "Lokasi lahan wajib diisi.", "Jelaskan kebutuhan proyek minimal :min karakter.", "Anggaran harus berupa angka rupiah.". `brief(): array`.
- Web `booking.client.create` (`shared::layouts.public`, judul "Pesan Jasa Arsitek"): arsitek tidak publik → 404; tanpa paket proyek aktif → `<x-empty-state title="Arsitek ini belum membuka paket proyek.">` + tautan "Ajukan konsultasi" (`Route::has('consultation.client.create')` → `route('consultation.client.create', ['architect' => $architect->id])`; parameter rute Consultation bernama `{architect}`); `?desain=` tidak valid → diabaikan; kartu arsitek; radio paket (nama, `priceLabel()`, deskripsi; `?paket=` terpilih); desain terpilih ditampilkan (sampul + judul + hidden `design_id`, tautan "Hapus pilihan desain"); isian brief; catatan "Harga paket adalah acuan. Arsitek akan mengirim penawaran nominal, lingkup, dan durasi. Anda membayar DP 50% setelah menyetujui penawaran."; tombol "Kirim Pesanan". `store` → redirect `booking.show` + flash "Pesanan terkirim. Arsitek akan menanggapi pesanan Anda.".
- Web `booking.client.index` (judul "Pesanan Saya"): `<x-filter-tabs>` Berjalan/Selesai/Semua + jumlah; `booking-row`: kode, `<x-status-badge>`, paket (+ desain), nama arsitek, nominal penawaran bila ada, diperbarui; label "Perlu tindakan Anda" bila status ∈ {Offered, AwaitingDownPayment, AwaitingConfirmation, AwaitingSettlement}; kosong → "Belum ada pesanan. Pilih arsitek lalu tekan Pesan Jasa Arsitek.".
- Web `booking.show` (versi dasar; dilengkapi Task 3, 6, 9–12): `$layout` per peran; kepala: kode, status, paket/desain, arsitek & klien, brief (`dl`), penawaran bila ada.
- Slot `profile-order` (didaftarkan di `boot()`: `$slots->register(PublicProfileSlots::PROFIL_AKSI, 'booking::slots.profile-order')`; view hanya menerima `$profile`; `$isPreview = request()->routeIs('architect.public.preview')` dihitung di view seperti `consultation::slots.profile-actions`; paket proyek = `$profile->activeServices->where('type', ServicePackageType::Project)` (`App\Modules\Catalog\Enums\ServicePackageType`) tanpa kueri baru): paket proyek aktif ada → tombol "Pesan Jasa Arsitek" (`booking.client.create`) untuk klien dan tamu (middleware membawa ke login); peran lain → tidak dirender; pratinjau → `disabled`. Partial `design-order-button`: "Pesan desain ini" → `booking.client.create` dengan `desain={id}`, aturan peran sama.
- Menu klien topbar (**Shared**, `$clientMenu` di `layouts/public.blade.php`, tuple 2 elemen): tambah `['Pesanan Saya', 'booking.client.index']`, `['Pembayaran', 'payment.client.index']` setelah "Favorit Saya" (layout sudah memakai `Route::has`; aktif hanya pada rute index persis).
- `BookingIndexRequest` (`filter` in:open,closed,all, bawaan `open`): `protected $redirectRoute = 'booking.client.index';`. Ikon `wallet`, `flag` (SVG garis 24×24 sesuai ikon yang ada).
- `BookingResource`: `id`, `code`, `status`, `status_label`, `package_name`, `package_price_label`, `design_title`, `design_id`, `site_location`, `land_area`, `building_area`, `budget`, `requirements`, `offer_amount`, `offer_label`, `offer_scope`, `offer_duration_days`, `rejection_reason`, `cancellation_reason`, `revision_note`, `dispute_reason`, `dispute_outcome`, `dispute_resolution`, `architect` `{id, name}` / `client` `{id, name}` (whenLoaded), stempel waktu. API POST `bookings` (body `service_id` → arsitek diambil dari paket) → 201; GET `bookings` klien.

- [ ] **Step 1: Tulis test yang gagal**
  - `BookingRequestTest`: `test_client_books_project_package_with_snapshot` (`Event::fake([BookingCreated::class])`; status pending, `package_name`, `package_price_label` "Mulai dari Rp 3.500.000", `budget="Rp 150.000.000"` → 150000000, redirect `booking.show`, event 1×); `test_booking_with_design_copies_title`; `test_package_must_be_active_project_package_of_that_architect` (paket konsultasi, nonaktif, milik arsitek lain → galat `service_id`); `test_hidden_or_foreign_design_rejected`; `test_second_pending_booking_with_same_architect_rejected` (dua POST → 1 baris, event 1×); `test_new_booking_allowed_after_previous_rejected`; `test_non_visible_architect_404` (pending, dinonaktifkan); `test_form_without_project_package_shows_empty_state`; `test_validation_errors_keep_input` (requirements 5 karakter); `test_index_tabs_and_action_label`; `test_show_visible_to_participants_and_admin` + `test_show_403_for_other_client_and_architect`; `test_show_still_available_after_architect_deactivated`; `test_guest_redirected_architect_admin_403_on_create`; `test_index_has_no_n_plus_one` (`Model::preventLazyLoading()`).
  - `BookingApiTest`: `test_store_201`, `test_store_422_for_consultation_package`, `test_index_lists_only_own`, `test_show_403_for_outsider`, `test_401_without_token`, `test_403_for_architect_on_store`.
  - `OrderButtonTest`: `test_profile_shows_order_button_with_project_package`, `test_no_button_without_project_package`, `test_guest_link_leads_to_login`, `test_architect_sees_no_order_button`, `test_preview_button_disabled`, `test_design_detail_has_order_button_with_design_param`, `test_profile_has_no_n_plus_one`.
  - `PublicLayoutTest::test_client_menu_has_booking_and_payment_links` (rute pembayaran belum ada → hanya "Pesanan Saya"; `test_client_menu_links` yang ada — Konsultasi Saya, Favorit Saya — tetap lulus).
  - `BookingRequestTest::test_invalid_filter_redirects_without_query` (`/pesanan?filter=xyz` → redirect `booking.client.index`).
- [ ] **Step 2:** `php artisan test --filter="BookingRequestTest|BookingApiTest|OrderButtonTest|PublicLayoutTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `ProfileActionsSlotTest` Consultation, `PublicDesignWebTest` Catalog). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Booking: rute, slot, FR-01/FR-02 → "Selesai" + berkas test. `docs/testing/Booking.md` (header seperti `docs/testing/Portfolio.md`) `BK-01`…`BK-09` + `Menunggu cek manual`.
- [ ] **Step 6: Commit** (tiga commit): `[Shared] menu Pesanan Saya dan Pembayaran untuk klien serta ikon wallet/flag`, `[Catalog] tombol Pesan desain ini di detail desain`, `[Booking] pengajuan pesanan jasa arsitek oleh klien dan halaman Pesanan Saya (FR-01, FR-02)`

---

### Task 3: [Booking] Arsitek mengirim penawaran atau menolak (FR-03, FR-04), keputusan klien, pembatalan

**Files:**
- Create: `app/Modules/Booking/Services/BookingResponseService.php`, `app/Modules/Booking/Events/{BookingAccepted,BookingRejected,BookingCancelled}.php`, `app/Modules/Booking/Http/Requests/{SendOfferRequest,ReasonRequest,ArchitectBookingIndexRequest}.php`, `app/Modules/Booking/Http/Controllers/Web/ArchitectBookingController.php`, `app/Modules/Booking/resources/views/architect/index.blade.php`, `app/Modules/Booking/resources/views/partials/actions.blade.php`
- Modify: `BookingService` (`paginateForArchitect`, `countForArchitect`), `ClientBookingController` + `Api/BookingController` (aksi klien & arsitek), `show.blade.php` (panel aksi), rute, `app/Modules/Shared/resources/views/layouts/architect.blade.php` (**Shared**), README, `docs/testing/Booking.md`
- Test: `tests/Feature/Booking/BookingResponseTest.php`, `tests/Feature/Booking/BookingApiTest.php`

**Interfaces:**
- `BookingResponseService` (semua: transaksi + `lockForUpdate` + cek status asal; galat `ValidationException` kunci `status`):
  - `sendOffer(Booking $b, ArchitectProfile $architect, int $amount, string $scope, int $durationDays): Booking` — hanya `Pending` (galat "Pesanan ini sudah ditanggapi atau dibatalkan."); → `Offered`, `offer_*`, `responded_at`; `BookingAccepted`.
  - `reject(Booking $b, ArchitectProfile $architect, string $reason): Booking` — hanya `Pending`; → `Rejected`, `rejection_reason`, `responded_at`; `BookingRejected`.
  - `acceptOffer(Booking $b, User $client): Booking` — hanya `Offered` (galat "Penawaran ini tidak bisa disetujui lagi."); → `AwaitingDownPayment`, `offer_accepted_at`.
  - `declineOffer(Booking $b, User $client, ?string $reason): Booking` — hanya `Offered`; → `Cancelled`, `cancellation_reason` = alasan atau "Klien menolak penawaran.", `cancelled_by`; `BookingCancelled`.
  - `cancel(Booking $b, User $client, string $reason): Booking` — hanya `Pending`/`AwaitingDownPayment`; `AwaitingDownPayment` dengan pembayaran `submitted` (cek lewat `Payment\Contracts\PaymentLedger::hasPendingSubmission(PayableType::Booking, $id)` — kontrak dibuat Task 5; sampai Task 5 kondisi ini belum diperiksa dan **Task 5 menambahkannya**) → galat "Bukti pembayaran sedang diverifikasi admin; pesanan belum bisa dibatalkan."; → `Cancelled`; `BookingCancelled`.
- `BookingService::paginateForArchitect(ArchitectProfile $a, string $filter): LengthAwarePaginator` — filter `pending` (bawaan), `offered`, `active` (AwaitingDownPayment, InProgress, AwaitingConfirmation, AwaitingSettlement, Disputed), `closed`, `all`; `with('client')`. `countForArchitect(ArchitectProfile): array<string,int>`. Filter divalidasi `ArchitectBookingIndexRequest` (`$redirectRoute = 'booking.architect.index'`, pola `ArchitectConsultationIndexRequest`); tambahkan berkas ini ke Create.
- `SendOfferRequest` (pakai `NormalizesRupiah` untuk `offer_amount`): `offer_amount` required|integer|min:1|max:`catalog.max_price`; `offer_scope` required|string|max:`booking.text_max_length`; `offer_duration_days` required|integer|min:1|max:`booking.max_duration_days`. Pesan "Nominal penawaran wajib diisi.", "Nominal penawaran harus berupa angka rupiah.", "Lingkup pekerjaan wajib diisi.", "Durasi pengerjaan 1–365 hari.". `ReasonRequest`: `reason` required|string|max:`booking.reason_max_length` ("Alasan wajib diisi."); untuk `decline-offer` `reason` nullable (aturan dipilih per rute lewat `isRequired()` berbasis nama rute).
- Web `booking.architect.index` (`shared::layouts.architect`, judul "Pesanan Masuk", subjudul "Kirim penawaran atau tolak pesanan klien. Proyek dimulai setelah DP klien diverifikasi admin."): tab + jumlah; baris: kode, klien, paket, lokasi lahan, anggaran, status, tautan "Buka" (`booking.show`).
- Panel aksi di `booking.show` (`partials/actions`): arsitek + `Pending` → form penawaran (nominal `inputmode="numeric"`, lingkup textarea, durasi hari, teks bantuan "Acuan paket: {package_price_label}") dan tombol "Tolak" (`<x-modal>` alasan; dibuka ulang bila galat `reason`); klien + `Offered` → ringkasan penawaran + DP (dihitung `PaymentSplit` mulai Task 4; sampai itu tampil nominal saja) + "Setujui Penawaran" (`data-confirm`) / "Tolak Penawaran" (modal alasan opsional); klien + `Pending`/`AwaitingDownPayment` → "Batalkan Pesanan" (modal alasan). Flash: "Penawaran terkirim.", "Pesanan ditolak.", "Penawaran disetujui. Silakan bayar DP.", "Penawaran ditolak.", "Pesanan dibatalkan.". Galat `status` → `<x-alert>`.
- Menu arsitek (**Shared**, `$architectMenu` tuple 4 elemen di `layouts/architect.blade.php`): sisipkan setelah "Permintaan Konsultasi" dan sebelum "Lihat Halaman Publik": `['Pesanan Masuk', 'booking.architect.index', 'cart', 'booking.architect.*']`.
- API: POST `bookings/{b}/accept` (body offer) → 200 "Penawaran terkirim."; `reject` → "Pesanan ditolak."; `accept-offer`, `decline-offer`, `cancel` → 200; GET `bookings` peran arsitek (filter sama).

- [ ] **Step 1: Tulis test yang gagal**
  - `BookingResponseTest`: `test_architect_sends_offer_with_dotted_amount` (`offer_amount="Rp 17.500.001"` → 17500001, `Event::fake` → `BookingAccepted` 1×); `test_offer_validation` (kosong, 0, durasi 400); `test_offer_outside_package_range_is_allowed` (P-02); `test_reject_requires_reason`; `test_double_offer_or_offer_after_cancel_fails` (galat `status`, event 0× kedua); `test_client_accepts_offer_once` (kedua kali galat `status`); `test_client_declines_offer_with_default_reason` (`BookingCancelled` 1×); `test_client_cancels_pending_and_awaiting_down_payment`; `test_cannot_cancel_in_progress` (galat `status`); `test_other_architect_and_other_client_403`; `test_inbox_tabs_counts_and_only_own`; `test_inbox_invalid_filter_redirects_without_query`; `test_menu_shows_incoming_orders_link`; `test_guest_redirected_client_cannot_respond_403`.
  - `BookingApiTest`: `test_architect_offer_and_reject`, `test_offer_422`, `test_client_accept_decline_cancel`, `test_401`, `test_403_wrong_role_and_owner`.
- [ ] **Step 2:** `php artisan test --filter="BookingResponseTest|BookingApiTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk test menu arsitek iterasi 3–5). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README: FR-03/FR-04 → "Selesai" + berkas test; event `BookingAccepted`/`BookingRejected`/`BookingCancelled` (P-17). `docs/testing/Booking.md` `BK-10`…`BK-18`.
- [ ] **Step 6: Commit** (dua commit): `[Shared] menu Pesanan Masuk di panel arsitek` lalu `[Booking] penawaran dan penolakan arsitek, keputusan klien, dan pembatalan pesanan (FR-03, FR-04)`

---

### Task 4: [Payment] Skema pembayaran dan penyaluran, enum, model, `PaymentSplit`

**Files:**
- Create: migrasi `200001`, `200002`; `app/Modules/Payment/Enums/{PayableType,PaymentStage,PaymentStatus,PayoutStatus}.php`; `app/Modules/Payment/Models/{Payment,Payout}.php`; `app/Modules/Payment/Support/PaymentSplit.php`; `app/Modules/Payment/database/factories/{PaymentFactory,PayoutFactory}.php`
- Modify (**Consultation**, satu commit): `app/Modules/Consultation/Models/Consultation.php` (`downPayment()` → `$this->price === null ? null : PaymentSplit::downPayment($this->price)`; hapus `DOWN_PAYMENT_PERCENT`); `app/Modules/Consultation/Services/ConsultationResponseService.php` (`accept()`, pesan sistem `sprintf('... Silakan bayar DP %d%% (%s) ...', Consultation::DOWN_PAYMENT_PERCENT, ...)` sekitar baris 27–31 → ganti argumen persen dengan `(int) config('teman_arsitek.payment.down_payment_percent')`); `app/Modules/Consultation/resources/views/client/create.blade.php` (baris 43 "Anda membayar DP 50% lewat transfer bank" → persen dari `config('teman_arsitek.payment.down_payment_percent')`); README Consultation (baris "Dasar tagihan" dan P-04: rumus kini `PaymentSplit`, konstanta dihapus)
- Modify (**config**, `config/teman_arsitek.php`): `consultation.quick_answers.process` dan `.payment` saat ini menulis "DP 50%"/"lunasi 50%" secara tetap, dan `process` menyebut pelunasan **setelah** konfirmasi (bertentangan dengan P-04). Ubah keduanya menjadi teks bertoken `:dp` dan `:settlement` (mis. `payment` → "Pembayaran memakai transfer bank: DP :dp% di awal dan pelunasan :settlement% saat arsitek mengajukan pekerjaan selesai. Unggah bukti transfer di Teman Arsitek, lalu admin memverifikasinya. Pelunasan ditahan admin sampai Anda mengonfirmasi pekerjaan selesai."; `process` → "... terima penawaran, bayar DP :dp%, pantau progres, lunasi :settlement% saat arsitek mengajukan selesai, lalu konfirmasi pekerjaan selesai."), dan di `Consultation\Services\QuickQuestionService` (baris ~86, tempat `quick_answers` dibaca) ganti token dengan `strtr($answer, [':dp' => $p, ':settlement' => 100 - $p])`, `$p = (int) config('teman_arsitek.payment.down_payment_percent')` (commit Consultation). Test `QuickQuestionServiceTest`/`QuickQuestionApiTest` membandingkan dengan `config('...quick_answers.cost'|'permit')` (tanpa token) sehingga tetap lulus; tambahkan `QuickQuestionServiceTest::test_payment_answer_uses_configured_percent` (config 30 → jawaban memuat "DP 30%" dan "pelunasan 70%", tanpa ":dp").
- Modify: README Payment (+ perbaikan tabel FR, P-19)
- Test: `tests/Feature/Payment/PaymentSchemaTest.php`, `tests/Unit/Payment/PaymentSplitTest.php`, `tests/Unit/Payment/PaymentEnumsTest.php`

**Interfaces:**
- Tabel `payments`: `id`; `booking_id` FK `bookings` nullable `restrictOnDelete`; `consultation_id` FK `consultations` nullable `restrictOnDelete`; `client_id` FK `users` `restrictOnDelete`; `architect_id` FK `architect_profiles` `restrictOnDelete`; `stage` enum(`down_payment`,`settlement`); `amount` unsignedBigInteger; `status` enum(`submitted`,`verified`,`rejected`) default `submitted`; `sender_bank` string(60); `sender_account_name` string(100); `transferred_on` date; `proof_path` string(255); `proof_original_name` string(255); `proof_mime` string(100); `rejection_reason` text nullable; `reviewed_at` timestamp nullable; `reviewed_by` FK `users` nullable `nullOnDelete`; timestamps; index `['status','created_at']`, `['booking_id','stage','status']`, `['consultation_id','stage','status']`, `['client_id','created_at']`.
- Tabel `payouts`: `id`; `payment_id` FK `payments` **unique** `restrictOnDelete`; `architect_id` FK `architect_profiles` `restrictOnDelete`; `amount` unsignedBigInteger; `status` enum(`held`,`pending`,`released`,`cancelled`) default `pending`; `transfer_reference` string(100) nullable; `note` text nullable; `ready_at`, `released_at`, `cancelled_at` timestamp nullable; `released_by` FK `users` nullable `nullOnDelete`; timestamps; index `['status','created_at']`, `['architect_id','status']`.
- `Payment` (`#[UseFactory]`; policy Task 6): `$fillable = []`; casts enum, `amount` integer, `transferred_on` date, `reviewed_at` datetime. Relasi: `booking()`, `consultation()`, `client()`, `architectProfile()` (`architect_id`), `reviewer()` (`reviewed_by`), `payout(): HasOne`. Method: `payableType(): PayableType` (dari FK yang terisi; keduanya/tidak ada → `LogicException`), `sourceId(): int`, `reference(): string` (`BookingCode::for` atau `"KSL-"` + 6 digit dari `payment.consultation_code_prefix`). Scope `scopeWithStatus`, `scopeForSource(Builder, PayableType, int $id)`, `scopeStage(Builder, PaymentStage)`.
- `Payout`: casts; `payment()`, `architectProfile()`, `releaser()`; scope `scopeWithStatus`.
- `final class PaymentSplit`: `static downPayment(int $total): int` = `intdiv($total * config('teman_arsitek.payment.down_payment_percent'), 100)`; `static settlement(int $total): int` = `$total - self::downPayment($total)`; `static amountFor(PaymentStage $stage, int $total): int`. `$total < 0` → `InvalidArgumentException`.
- `PaymentStage::label()` menyusun persen dari config: DP "DP 50%", pelunasan "Pelunasan 50%" (`100 − percent`).
- Factory: `PaymentFactory` default DP `submitted` untuk `Booking::factory()->awaitingDownPayment()` (salin `client_id`/`architect_id`, `amount = PaymentSplit::downPayment(offer_amount)`, `proof_path` `payment-proofs/fake.jpg`, `sender_bank` "Bank BCA", `sender_account_name` = nama klien, `transferred_on` hari ini); state `forBooking(Booking)`, `forConsultation(Consultation)`, `settlement()`, `verified(?User $admin = null)`, `rejected(string $reason = 'Nominal pada bukti tidak sesuai tagihan.')`. `PayoutFactory`: dari `Payment::factory()->verified()`; state `held()`, `released()`, `cancelled()`.

- [ ] **Step 1: Tulis test yang gagal**
  - `PaymentSplitTest`: `18_000_000` → 9.000.000 / 9.000.000; `17_500_001` → 8.750.000 / 8.750.001; `1` → 0 / 1; `0` → 0 / 0; `config(['teman_arsitek.payment.down_payment_percent' => 30])`, `1000` → 300 / 700; untuk 200 total acak `downPayment + settlement === total`; negatif → exception.
  - `PaymentEnumsTest`: label + badge; `PaymentStage::DownPayment->label() === 'DP 50%'`.
  - `PaymentSchemaTest`: `test_tables_have_expected_columns`; `test_one_payout_per_payment` (payout kedua untuk payment sama → `QueryException`); `test_booking_with_payments_cannot_be_deleted`; `test_payable_type_and_reference` (booking id 12 → `PSN-000012`; konsultasi id 45 → `KSL-000045`); `test_payable_type_throws_when_both_or_none_set`; `test_consultation_down_payment_uses_payment_split` (harga 250001 → 125000; config 30 → 75000; harga null → null); `test_migrations_are_reversible`; `test_deleting_client_with_paid_consultation_payment_fails` (hapus `User` klien → `QueryException`; dokumentasi perilaku FK yang diterima).
  - `ArchitectInboxTest` (Consultation, ada): asersi `'Silakan bayar DP 50%'` tetap lulus (config bawaan 50); tambahkan `test_accept_message_uses_configured_percent` (config 30 → pesan sistem "DP 30%").
  - Setelah Step 3: `grep -rn "DOWN_PAYMENT_PERCENT" app tests` → kosong; `grep -n "50%" config/teman_arsitek.php` → kosong.
- [ ] **Step 2:** `composer dump-autoload`; `php artisan test --filter="PaymentSchemaTest|PaymentSplitTest|PaymentEnumsTest|ConsultationBillingTest|QuickQuestionServiceTest|ArchitectInboxTest"` → test baru FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `ConsultationBillingTest::test_down_payment_is_half_of_price`, `ArchitectInboxTest`). Pint bersih.
- [ ] **Step 5:** README Payment: tabel + kolom, enum, P-06/P-07/P-19 (tabel FR diperbaiki), catatan FK hapus yang diterima (Global Constraints).
- [ ] **Step 6: Commit** (dua commit): `[Payment] tabel pembayaran dan penyaluran dana, enum, model, dan aturan nominal DP/pelunasan` lalu `[Consultation] DP konsultasi memakai PaymentSplit dan persen DP dari config` (Consultation.php, ConsultationResponseService, client/create, QuickQuestionService, `config/teman_arsitek.php` quick_answers, test)

---

### Task 5: Kontrak billing: `BookingBilling`, perluasan `ConsultationBilling`, `PayableResolver`, `PaymentLedger`

**Files:**
- Create: `app/Modules/Booking/Contracts/BookingBilling.php`, `app/Modules/Booking/Services/BookingBillingService.php`, `app/Modules/Booking/Events/BookingCompleted.php`, `app/Modules/Payment/Support/Payable.php`, `app/Modules/Payment/Services/PayableResolver.php`, `app/Modules/Payment/Contracts/PaymentLedger.php`, `app/Modules/Payment/Services/PaymentQueryService.php`
- Modify: `app/Modules/Consultation/Contracts/ConsultationBilling.php` + `Services/ConsultationBillingService.php` (**Consultation**), `BookingServiceProvider`, `PaymentServiceProvider` (bind singleton), `BookingResponseService::cancel` (cek `hasPendingSubmission`), README ketiga modul
- Test: `tests/Feature/Booking/BookingBillingTest.php`, `tests/Feature/Payment/PayableResolverTest.php`, `tests/Feature/Consultation/ConsultationBillingTest.php`

**Interfaces:**
- ```php
  interface BookingBilling
  {
      public function find(int $bookingId): ?Booking;
      /** awaiting_down_payment → in_progress (started_at). Selain itu ValidationException key 'status'. Mengunci baris. */
      public function markDownPaymentPaid(int $bookingId): Booking;
      /** awaiting_settlement → awaiting_confirmation (settlement_paid_at). Tidak men-dispatch BookingCompleted (menunggu konfirmasi klien). Selain itu ValidationException key 'status'. */
      public function markSettlementPaid(int $bookingId): Booking;
      /** true bila status disputed. */
      public function isOnHold(int $bookingId): bool;
      /** @return Collection<int, Booking> pesanan klien berstatus AwaitingDownPayment/AwaitingSettlement, with architectProfile.user */
      public function dueForClient(User $client): Collection;
  }
  ```
  Galat status: "Pesanan ini tidak sedang menunggu DP." / "Pesanan ini tidak sedang menunggu pelunasan.". Dipanggil di dalam transaksi pemanggil (transaksi bersarang = savepoint).
- `ConsultationBilling` saat ini: `findAwaitingPayment(int): ?Consultation` dan `markPaid(int): Consultation` (galat `ValidationException` kunci `status` "Konsultasi ini tidak sedang menunggu pembayaran."; transaksi sendiri, tanpa event) — keduanya **tetap** (tanda tangan tidak diubah). Ditambah: `findPaid(int $consultationId): ?Consultation` (`Consultation::query()->paid()->find()`, status apa pun) dan `billableForClient(User $client): Collection<int, Consultation>` (`paid()->forClient($client)`, status `AwaitingPayment` atau `Completed`, `with('architectProfile.user')`). Docblock `@throws` mengikuti gaya kontrak yang ada. `PayableResolver::forConsultation` memakai `findPaid` (tidak ada → `ModelNotFoundException`); title `"Konsultasi: {$c->topic}"`; `total = $c->price` (konsultasi `paid` selalu punya `price` dan `architect_id`; bila null → `LogicException`).
- `final readonly class Payable`: `PayableType $type`, `int $id`, `string $reference`, `string $title` (paket / "Konsultasi: {topik}"), `int $clientId`, `int $architectId`, `string $architectName`, `?int $total`, `?PaymentStage $dueStage`, `bool $onHold`; `amountDue(): ?int` (`PaymentSplit::amountFor`), `isPayable(): bool` (`dueStage !== null && ! onHold`).
- `PayableResolver`:
  - `forBooking(int $id): Payable` — `dueStage`: `AwaitingDownPayment` → DP; `AwaitingSettlement` → Settlement; selain itu null; `total = offer_amount`; `onHold = isOnHold()`. Tidak ditemukan → `ModelNotFoundException`.
  - `forConsultation(int $id): Payable` — `AwaitingPayment` → DP; `Completed` + DP `verified` ada + pelunasan `verified` belum ada → Settlement (P-11); `total = price`.
  - `resolve(Payment $payment): Payable`.
  - `markStagePaid(Payment $payment): void` — Booking DP → `markDownPaymentPaid`; Booking Settlement → `markSettlementPaid`; Konsultasi DP → `ConsultationBilling::markPaid`; Konsultasi Settlement → tidak ada (P-11).
  - `initialPayoutStatus(Payment $payment): PayoutStatus` — Booking Settlement → `Held`; lainnya → `Pending` (P-10).
  - `dueForClient(User $client): list<Payable>` — gabungan `BookingBilling::dueForClient` + `ConsultationBilling::billableForClient`, hanya yang `dueStage !== null`.
- `interface PaymentLedger { public function hasPendingSubmission(PayableType $type, int $sourceId): bool; /** @return Collection<int, Payment> */ public function forSource(PayableType $type, int $sourceId): Collection; }` — implementasi `PaymentQueryService` (urut `id`, `with('payout')`).

- [ ] **Step 1: Tulis test yang gagal**
  - `BookingBillingTest`: `test_contract_bound`; `test_mark_down_payment_paid_moves_to_in_progress`; `test_mark_down_payment_paid_twice_fails`; `test_mark_settlement_paid_awaits_confirmation_without_completing` (`Event::fake([BookingCompleted::class])` → 0×; `settlement_paid_at` terisi); `test_mark_settlement_paid_from_disputed_fails`; `test_is_on_hold`; `test_due_for_client_only_awaiting_payment_statuses`; `test_cancel_blocked_while_down_payment_submitted` (Task 3 rule).
  - `ConsultationBillingTest` (berkas ada; lima test lama `test_contract_is_bound`, `test_find_awaiting_payment_returns_only_that_status`, `test_mark_paid_activates_and_adds_system_message`, `test_mark_paid_twice_fails_without_second_message`, `test_down_payment_is_half_of_price` tetap): tambah `test_find_paid_ignores_quick_questions`; `test_billable_for_client`.
  - `PayableResolverTest`: `test_booking_due_stage_per_status` (dataset 10 status); `test_booking_amount_due_for_odd_total` (17.500.001 → DP 8.750.000; settlement 8.750.001); `test_disputed_booking_is_on_hold_and_not_payable`; `test_consultation_down_payment_due_when_awaiting_payment` (harga 250.000 → 125.000); `test_consultation_settlement_due_only_after_completed_with_verified_dp` (completed tanpa DP → null; dengan DP verified → Settlement 125.000; dengan pelunasan verified → null); `test_mark_stage_paid_dispatches_to_owner_contracts` (booking DP → in_progress; booking pelunasan → awaiting_confirmation; konsultasi DP → active); `test_initial_payout_status` (pelunasan proyek → Held; tiga kombinasi lain → Pending); `test_due_for_client_merges_both_sources`.
- [ ] **Step 2:** `php artisan test --filter="BookingBillingTest|PayableResolverTest|ConsultationBillingTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 5:** README Booking (kontrak `BookingBilling`, event `BookingCompleted` — dikirim saat klien mengonfirmasi, Task 10), Consultation (dua method baru, bagian "Untuk Payment" diperbarui), Payment (`PayableResolver`, `PaymentLedger`, P-11).
- [ ] **Step 6: Commit** (tiga commit): `[Consultation] perluasan kontrak ConsultationBilling untuk tagihan klien`, `[Booking] kontrak BookingBilling untuk modul Payment`, `[Payment] resolver tagihan proyek dan konsultasi serta PaymentLedger`

---

### Task 6: [Payment] Klien mengunggah bukti DP dan pelunasan (FR-05, FR-08), berkas privat, Pembayaran Saya

**Files:**
- Create: `app/Modules/Payment/Support/ProofStorage.php`, `app/Modules/Payment/Services/PaymentSubmissionService.php`, `app/Modules/Payment/Policies/PaymentPolicy.php`, `app/Modules/Payment/Events/PaymentSubmitted.php`, `app/Modules/Payment/Http/Requests/SubmitPaymentRequest.php`, `app/Modules/Payment/Http/Controllers/Web/{ClientPaymentController,ProofController}.php`, `app/Modules/Payment/Http/Controllers/Api/{ClientPaymentController,ProofController}.php`, `app/Modules/Payment/Http/Resources/{PaymentResource,PayableResource}.php`, `app/Modules/Payment/resources/views/client/{index,create}.blade.php`, `app/Modules/Payment/resources/views/partials/booking-summary.blade.php`, `app/Modules/Payment/routes/{web,api}.php`, `docs/testing/Payment.md`
- Modify: `PaymentServiceProvider` (view composer `payment::partials.booking-summary`), `app/Modules/Booking/resources/views/show.blade.php` (`@include('payment::partials.booking-summary', ['booking' => $booking])`), `app/Modules/Consultation/resources/views/chat/show.blade.php` (**Consultation**: banner yang **sudah ada** — `awaiting_payment` "Menunggu pembayaran DP {Rupiah downPayment()}. Percakapan dibuka setelah pembayaran diverifikasi." dan `completed`/`cancelled` "Percakapan ditutup dan hanya bisa dibaca." — dipertahankan; tambahkan tombol klien "Bayar DP" (`awaiting_payment`) / "Bayar pelunasan" (`completed`, hanya bila tagihan pelunasan jatuh tempo) → `route('payment.consultations.create', $consultation->id)` bila `Route::has`, di baris tombol yang sama dengan "Beri ulasan"; status tagihan disediakan view composer **Payment** untuk `consultation::chat.show` (`PayableResolver::forConsultation`), bukan kueri di controller Consultation; arsitek tidak melihat tombol), README Payment
- Test: `tests/Feature/Payment/PaymentSubmissionTest.php`, `tests/Feature/Payment/ProofAccessTest.php`, `tests/Feature/Payment/ClientPaymentApiTest.php`

**Interfaces:**
- `ProofStorage`: `store(UploadedFile $file): string` (disk `payment.proof_disk`, folder `payment.proof_dir`, nama acak; gagal → `ValidationException(['proof' => 'Bukti gagal disimpan. Coba lagi.'])`); `delete(string $path): void` (hanya untuk rollback); `response(Payment $p): StreamedResponse` (inline, nama `"bukti-{reference}-{stage}.{ext}"`, header `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`).
- `PaymentSubmissionService::submit(User $client, Payable $payable, array $data, UploadedFile $proof): Payment` — klien = `payable->clientId` (selain itu `AuthorizationException`); berkas disimpan sebelum transaksi dan dihapus bila transaksi gagal; dalam transaksi: `lockForUpdate` baris `users` klien, **resolusi ulang** `Payable` (status terkini); `onHold` → `['status' => 'Pesanan sedang dalam sengketa. Pembayaran ditunda sampai admin memutuskan.']`; `dueStage` null → `['status' => 'Tidak ada tagihan yang perlu dibayar untuk transaksi ini.']`; ada `submitted` untuk (sumber, tahap) → `['status' => 'Bukti pembayaran sebelumnya masih diverifikasi admin.']`; buat `Payment` dengan `amount = amountDue()` (P-07), FK sumber sesuai tipe, `client_id`, `architect_id`, data pengirim, metadata berkas; dispatch `PaymentSubmitted`.
- `PaymentSubmitted|PaymentVerified|PaymentRejected`: `final class X implements ShouldDispatchAfterCommit { public function __construct(public readonly Payment $payment) {} }`.
- `PaymentPolicy`: `viewProof` = admin atau `client_id === user.id` (arsitek **tidak**, P-08).
- `SubmitPaymentRequest`: `sender_bank` required|string|max:60; `sender_account_name` required|string|max:100; `transferred_on` required|date|before_or_equal:today; `proof` required|file|mimes:`payment.proof_mimes`|max:`uploads.max_image_kb`. Pesan: "Nama bank pengirim wajib diisi.", "Nama pemilik rekening wajib diisi.", "Tanggal transfer tidak boleh di masa depan.", "Unggah bukti transfer.", "Format bukti harus JPG atau PNG.", "Ukuran bukti maksimal 5 MB.", `proof.uploaded` "Bukti gagal diunggah. Pastikan ukurannya maksimal 5 MB.". Kolom `amount` tidak ada di aturan (diabaikan).
- Web `payment.bookings.create` / `payment.consultations.create` (`shared::layouts.public`, judul "Bayar {stage label}"): bukan milik klien → 403; tidak `isPayable()` → halaman dengan `<x-alert>` alasan (sengketa / tidak ada tagihan) tanpa form; kartu tagihan: `{reference}`, judul, arsitek, total, tahap, **nominal yang harus ditransfer** (besar), daftar rekening `payment.bank_accounts`, instruksi "Transfer tepat {Rupiah} dan tulis {reference} di berita transfer."; riwayat bukti sebelumnya untuk sumber ini (status + alasan tolak); form unggah. `store` → redirect ke detail sumber (`booking.show` / `consultation.show`, keduanya parameter posisi id) + flash "Bukti pembayaran terkirim dan menunggu verifikasi admin.".
- Web `payment.client.index` (judul "Pembayaran", subjudul "Tagihan yang perlu dibayar dan riwayat transaksi Anda."): bagian "Tagihan" (`dueForClient`: reference, judul, tahap, nominal, tombol "Bayar"; menunggu verifikasi → badge); bagian "Riwayat" (paginasi `payments` klien: tanggal, reference, tahap, nominal, status, alasan tolak, tautan bukti); kosong → "Belum ada tagihan atau transaksi.".
- Partial `booking-summary` (composer: `Payable` + `PaymentLedger::forSource`): total kesepakatan; baris DP dan pelunasan (nominal dari `PaymentSplit`, status: "Belum jatuh tempo" / "Menunggu pembayaran" / status pembayaran terakhir + alasan tolak); tombol "Bayar DP"/"Bayar pelunasan" untuk klien bila `isPayable()`; tautan bukti hanya bila `can('viewProof')`; status payout (termasuk "Ditahan admin sampai klien mengonfirmasi selesai") tampil untuk arsitek & admin (Task 7–8 mengisi); klien + `awaiting_settlement` → catatan "Dana pelunasan ditahan admin sampai Anda mengonfirmasi pekerjaan selesai.". Sebelum penawaran disetujui → "Pembayaran tersedia setelah penawaran disetujui.".
- Web `payment.proofs.show` → `ProofStorage::response()`; berkas hilang → 404.
- API: GET `bills` (`PayableResource`: `type`, `id`, `reference`, `title`, `stage`, `stage_label`, `total`, `amount_due`, `amount_due_label`, `on_hold`), GET `payments` (`PaymentResource`: `id`, `reference`, `type`, `stage`, `stage_label`, `amount`, `amount_label`, `status`, `status_label`, `sender_bank`, `sender_account_name`, `transferred_on`, `rejection_reason`, `proof_url` (rute API, hanya bila boleh), `payout` whenLoaded, `created_at`, `reviewed_at`), POST `bookings/{booking}/payments` / `consultations/{consultation}/payments` → 201, GET `payments/{payment}/proof`.

- [ ] **Step 1: Tulis test yang gagal** (`Storage::fake('local')`, `Storage::fake('public')`)
  - `PaymentSubmissionTest`: `test_client_submits_down_payment_for_booking` (`Event::fake([PaymentSubmitted::class])`; total 17.500.001 → `amount === 8750000`; `Storage::disk('local')->assertExists($p->proof_path)`; `Storage::disk('public')->assertMissing($p->proof_path)`; redirect `booking.show`); `test_amount_field_from_client_is_ignored` (kirim `amount=1`); `test_validation_errors` (tanpa bukti, `.pdf` → "Format bukti harus JPG atau PNG.", `.gif`, 5121 KB, tanggal besok); `test_second_submission_while_pending_rejected` (1 baris, event 1×); `test_resubmission_after_rejection_creates_new_row`; `test_cannot_pay_pending_offered_in_progress_or_completed_booking` (galat `status`, berkas tidak tertinggal di disk); `test_cannot_pay_disputed_booking`; `test_settlement_amount_for_awaiting_settlement` (8.750.001); `test_consultation_down_payment_and_settlement` (awaiting_payment → 125.000; completed + DP verified → pelunasan 125.000); `test_other_client_403_and_architect_admin_403_on_form`; `test_guest_redirected`; `test_payments_page_lists_bills_and_history`; `test_booking_show_has_payment_summary_and_pay_button`; `test_consultation_chat_shows_pay_button`.
  - `ProofAccessTest`: `test_owner_and_admin_can_view_proof_inline` (`assertHeader('X-Content-Type-Options', 'nosniff')`, `Content-Disposition` diawali `inline`); `test_architect_other_client_403`; `test_guest_redirected`; `test_missing_file_404`; `test_proof_not_reachable_via_public_storage_url` (`get('/storage/'.$p->proof_path)` → 404).
  - `ClientPaymentApiTest`: `test_bills_and_history`, `test_submit_201_multipart`, `test_submit_422_when_pending_exists`, `test_proof_endpoint_403_for_architect`, `test_401_without_token`, `test_403_for_architect_on_submit`.
- [ ] **Step 2:** `php artisan test --filter="PaymentSubmissionTest|ProofAccessTest|ClientPaymentApiTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `ChatWebTest`, `PublicLayoutTest` — tautan "Pembayaran" kini muncul). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Payment: rute, P-08/P-09/P-14, FR-05 dan FR-08 (pencatatan) → "Selesai" + berkas test. `docs/testing/Payment.md` `PY-01`…`PY-12` + `Menunggu cek manual` (unggah dari ponsel 360 px, gambar bukti tampil inline).
- [ ] **Step 6: Commit** (dua commit): `[Consultation] tombol bayar DP dan pelunasan di halaman konsultasi` lalu `[Payment] unggah bukti transfer DP dan pelunasan oleh klien dengan penyimpanan privat (FR-05, FR-08)`

---

### Task 7: [Payment] Admin memverifikasi atau menolak bukti (FR-06, FR-09 verifikasi) + ganti penandaan DP sementara

**Files:**
- Create: `app/Modules/Payment/Services/PaymentVerificationService.php`, `app/Modules/Payment/Events/{PaymentVerified,PaymentRejected}.php`, `app/Modules/Payment/Http/Requests/{RejectPaymentRequest,AdminPaymentIndexRequest}.php`, `app/Modules/Payment/Http/Controllers/Web/Admin/PaymentController.php`, `app/Modules/Payment/Http/Controllers/Api/Admin/PaymentController.php`, `app/Modules/Payment/resources/views/admin/payments/{index,show}.blade.php`
- Modify: rute web & API Payment; partial `booking-summary` (status payout); **Consultation** (hapus penandaan sementara, semuanya bertanda komentar "Sementara"):
  - `app/Modules/Consultation/routes/web.php`: rute `POST /admin/konsultasi/{consultation}/tandai-dibayar` → `markPaid` (`->name('mark-paid')` di grup `consultation.admin.`) + komentarnya.
  - `app/Modules/Consultation/routes/api.php`: `POST consultations/{consultation}/mark-paid` di grup `admin` (`/api/v1/consultation/admin/...`) + komentarnya.
  - `Http/Controllers/Web/Admin/ConsultationController.php` dan `Http/Controllers/Api/Admin/ConsultationController.php`: hapus method `markPaid(int $consultation)` beserta dependensi konstruktor `ConsultationBilling $billing` dan `use` yang tidak terpakai (`RedirectResponse`, `JsonResponse`, `ConsultationBilling`); `index()` tetap.
  - `resources/views/admin/index.blade.php` (baris ~62–70): hapus form `route('consultation.admin.mark-paid', ...)` + tombol "Tandai DP diterima (sementara)" dan catatannya; kolom aksi diganti tautan "Lihat pembayaran" → `route('payment.admin.payments.index', ['type' => 'consultation', 'search' => 'KSL-'.str_pad($consultation->id, 6, '0', STR_PAD_LEFT)])` bila `Route::has` (kolom "DP" tetap memakai `downPayment()`).
  - `tests/Feature/Consultation/AdminConsultationTest.php`: `test_index_defaults_to_awaiting_payment_without_message_bodies` (asersi `assertSee('Tandai DP diterima')` → `assertDontSee`), hapus `test_mark_paid_button_only_when_payment_required`, `test_admin_marks_paid`, `test_mark_paid_again_shows_error`; `test_guest_redirected_and_non_admin_403` (hapus POST `.../tandai-dibayar`); `test_api_index_mark_paid_422_401_403` → ganti nama `test_api_index_401_403` tanpa POST `mark-paid`. Perilaku `markPaid` tetap teruji di `ConsultationBillingTest` dan `PaymentVerificationTest`.
  - `docs/testing/Consultation.md`: KS-24 (penandaan sementara) dan bagian "tandai dibayar" KS-26 → kolom "Hasil aktual" "Dihapus pada iterasi 6; diganti verifikasi admin di modul Payment (lihat `docs/testing/Payment.md`)" dan Status `Tidak berlaku`; baris baru `KS-43` untuk `test_temporary_mark_paid_route_is_removed`.
  - README Consultation: baris rute `consultation.admin.mark-paid` dan API `mark-paid` dihapus; paragraf "Sementara, harus dihapus saat Payment rilis" diganti "Dihapus iterasi 6; DP diverifikasi lewat `payment.admin.payments.*` yang memanggil `ConsultationBilling::markPaid`"; tabel seeder (`klien1@` … "tombol Tandai DP diterima") → "bukti DP di `/admin/pembayaran`".
- Modify: **Shared** `partials/admin-sidebar.blade.php`; README Payment; `docs/testing/Payment.md`
- Test: `tests/Feature/Payment/PaymentVerificationTest.php`, `tests/Feature/Payment/AdminPaymentApiTest.php`, `tests/Feature/Consultation/AdminConsultationTest.php`

**Interfaces:**
- `PaymentVerificationService`:
  - `verify(Payment $payment, User $admin): Payment` — transaksi; `Payment::lockForUpdate()->findOrFail()`; status ≠ `Submitted` → `['status' => 'Pembayaran ini sudah diproses.']`; `PayableResolver::markStagePaid($payment)` (galat status sumber dibiarkan naik → seluruh transaksi batal; pesan di UI: galat sumber + "Tolak bukti ini bila pesanan sudah berubah."); `status = Verified`, `reviewed_at`, `reviewed_by`; buat `Payout` (`status = PayableResolver::initialPayoutStatus($payment)`, `amount = payment.amount`, `architect_id`; `ready_at` = now bila `pending`) (P-10); dispatch `PaymentVerified`.
  - `reject(Payment $payment, User $admin, string $reason): Payment` — hanya `Submitted`; `Rejected`, `rejection_reason`, `reviewed_*`; dispatch `PaymentRejected` (UC 5a/9a). Sumber tidak berubah (klien mengunggah ulang).
  - `paginateForAdmin(?PaymentStatus $status, ?PayableType $type, ?string $search): LengthAwarePaginator` — cari nama klien/arsitek atau reference (`LikePattern`; reference `PSN-000012` → `booking_id` 12, `KSL-000045` → `consultation_id` 45), `with(['client','architectProfile.user','payout'])`, `submitted` terlama dulu, lainnya terbaru; `countByStatus(): array<string,int>`; `oldestSubmitted(int $limit): Collection` (untuk dasbor, Task 13).
- `RejectPaymentRequest`: `reason` required|string|max:1000 ("Alasan penolakan wajib diisi."). `AdminPaymentIndexRequest`: `status` in:submitted,verified,rejected,all (bawaan `submitted`), `type` nullable enum `PayableType`, `search` nullable|max:100; `$redirectRoute = 'payment.admin.payments.index'` (nilai tak dikenal → index tanpa query).
- Web `payment.admin.payments.index` (`shared::layouts.admin`, judul "Pembayaran", subjudul "Verifikasi bukti transfer DP dan pelunasan."): tab status + jumlah, filter jenis, cari; tabel: reference, jenis, tahap, klien, arsitek, nominal, tanggal transfer, diajukan, status, "Periksa". `show`: detail tagihan (`Payable`: total, tahap, nominal seharusnya) vs data pengirim; pratinjau bukti (`<img>` + tautan buka) dari `payment.proofs.show`; riwayat pembayaran sumber yang sama; kartu aksi untuk `submitted`: "Verifikasi" (`data-confirm` DP: "Verifikasi pembayaran {nominal}? Dana akan dicatat siap disalurkan ke arsitek."; pelunasan proyek: "Verifikasi pelunasan {nominal}? Dana ditahan sampai klien mengonfirmasi pekerjaan selesai.") dan "Tolak" (`<x-modal>` alasan, dibuka ulang bila galat `reason`). Flash "Pembayaran {reference} terverifikasi.", "Pembayaran ditolak. Klien diminta mengunggah ulang.". Galat `status` → alert.
- Sidebar (**Shared**) `$teamMenu` (tuple 4 elemen `[label, routeName, icon, activePattern]`; urutan item lain — Moderasi Desain, Kategori, Lokasi, Konsultasi, Moderasi Ulasan — dan placeholder `['Laporan', 'admin.reports', 'chart', 'admin.reports*']` tidak diubah): `['Pemesanan', 'admin.orders', 'cart', 'admin.orders*']` → `['Pemesanan', 'booking.admin.index', 'cart', 'booking.admin*']`; `['Pembayaran', 'admin.payments', 'card', 'admin.payments*']` → `['Pembayaran', 'payment.admin.payments.index', 'card', 'payment.admin.payments*']`; tambah `['Penyaluran Dana', 'payment.admin.payouts.index', 'wallet', 'payment.admin.payouts*']` setelahnya.
- API admin: GET `admin/payments`, GET `admin/payments/{p}` (`PaymentResource` + `client`, `architect`, `payable` (`PayableResource`)), POST `verify` → 200 "Pembayaran terverifikasi.", POST `reject` → 200 "Pembayaran ditolak.", 422 status/alasan.

- [ ] **Step 1: Tulis test yang gagal**
  - `PaymentVerificationTest`: `test_verify_booking_down_payment_starts_project_and_creates_pending_payout` (`Event::fake([PaymentVerified::class])`; booking `in_progress`, `started_at`; payout `pending` `amount === 8750000` untuk total 17.500.001; event 1×); `test_verify_settlement_holds_payout_until_confirmation` (booking `awaiting_confirmation`, `settlement_paid_at` terisi, `BookingCompleted` 0×; payout `held` 8.750.001); `test_verify_consultation_down_payment_activates_chat` (konsultasi `active`, pesan sistem "Pembayaran DP terverifikasi"); `test_verify_consultation_settlement_creates_pending_payout`; `test_double_verify_fails_without_second_payout` (objek basi → galat `status`, `Payout::count() === 1`); `test_verify_after_booking_cancelled_rolls_back` (payment tetap `submitted`, 0 payout); `test_reject_requires_reason_and_allows_resubmission` (`PaymentRejected` 1×; klien bisa unggah lagi); `test_reject_after_verify_fails`; `test_index_defaults_to_submitted_oldest_first_and_search_by_reference`; `test_show_displays_expected_amount_and_proof_preview`; `test_guest_redirected_and_non_admin_403`; `test_sidebar_links_payment_menus` (`assertSee('href="'.route('payment.admin.payments.index').'" class="admin-nav__link is-active" aria-current="page"', false)`; "Penyaluran Dana" tampil "Segera hadir" sampai Task 8).
  - `AdminPaymentApiTest`: `test_index_show_verify_reject`, `test_422_double_verify`, `test_401`, `test_403_client_and_architect`.
  - `AdminConsultationTest`: `test_temporary_mark_paid_route_is_removed` (`Route::has('consultation.admin.mark-paid') === false`; admin POST `/admin/konsultasi/{id}/tandai-dibayar` dan `/api/v1/consultation/admin/consultations/{id}/mark-paid` → 404/405; konsultasi tetap `awaiting_payment`); `test_index_links_to_consultation_payments` ("Lihat pembayaran" → `payment.admin.payments.index?type=consultation`); perubahan test lama sesuai daftar Modify di atas.
  - `PanelLayoutTest`/`RoleAccessTest` (ada): asersi `assertSee('Segera hadir')` tetap lulus karena "Laporan" masih placeholder.
- [ ] **Step 2:** `php artisan test --filter="PaymentVerificationTest|AdminPaymentApiTest|AdminConsultationTest|PanelLayoutTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. `grep -rn "mark-paid\|markPaid" app/Modules/Consultation/routes app/Modules/Consultation/Http` → kosong. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Payment: FR-06 → "Selesai", FR-09 (verifikasi pelunasan) → "Selesai (verifikasi)", event; README Consultation: rute sementara dihapus (K-15 P-05). `docs/testing/Payment.md` `PY-13`…`PY-22` (lanjutkan dari ID terakhir yang benar-benar dipakai); `docs/testing/Consultation.md` KS-24/KS-26 → `Tidak berlaku`, baris baru `KS-43`.
- [ ] **Step 6: Commit** (tiga commit): `[Shared] menu admin Pemesanan, Pembayaran, dan Penyaluran Dana`, `[Consultation] hapus penandaan DP sementara; verifikasi lewat modul Payment`, `[Payment] verifikasi dan penolakan bukti pembayaran oleh admin (FR-06, FR-09)`

---

### Task 8: [Payment] Penyaluran dana ke arsitek (FR-09) + Dana Saya

**Files:**
- Create: `app/Modules/Payment/Services/PayoutService.php`, `app/Modules/Payment/Events/PayoutReleased.php`, `app/Modules/Payment/Http/Requests/{ReleasePayoutRequest,PayoutIndexRequest}.php`, `app/Modules/Payment/Http/Controllers/Web/Admin/PayoutController.php`, `app/Modules/Payment/Http/Controllers/Web/ArchitectPayoutController.php`, `app/Modules/Payment/Http/Controllers/Api/{Admin/PayoutController,ArchitectPayoutController}.php`, `app/Modules/Payment/Http/Resources/PayoutResource.php`, `app/Modules/Payment/resources/views/admin/payouts/index.blade.php`, `app/Modules/Payment/resources/views/architect/payouts.blade.php`
- Modify: rute; partial `booking-summary` (status payout untuk arsitek/admin); **Shared** `layouts/architect.blade.php` (menu "Dana Saya"); README; `docs/testing/Payment.md`
- Test: `tests/Feature/Payment/PayoutTest.php`

**Interfaces:**
- `PayoutService`:
  - `release(Payout $payout, User $admin, string $reference, ?string $note): Payout` — transaksi + `lockForUpdate`; hanya `Pending` (`Held` → `['status' => 'Dana pelunasan masih ditahan sampai klien mengonfirmasi pekerjaan selesai.']`; lainnya → `['status' => 'Dana ini sudah disalurkan atau dibatalkan.']`); sumber booking `isOnHold()` → `['status' => 'Pesanan sedang dalam sengketa; penyaluran ditunda.']`; `Released`, `transfer_reference`, `note`, `released_at`, `released_by`; dispatch `PayoutReleased` (`public readonly Payout $payout`).
  - `cancelUnreleasedForBooking(int $bookingId, string $note): int` — dipakai Task 11; `Held`/`Pending` → `Cancelled`, `cancelled_at`, `note`; kembalikan jumlah.
  - `makeHeldReadyForBooking(int $bookingId): int` — dipakai Task 10; `Held` → `Pending`, `ready_at`; kembalikan jumlah.
  - `paginateForAdmin(?PayoutStatus $status, ?string $search): LengthAwarePaginator` (bawaan `pending`, terlama dulu; `with(['payment','architectProfile.user'])`), `countByStatus()`, `totals(): array{held:int, pending:int, released:int}` (jumlah rupiah).
  - `paginateForArchitect(ArchitectProfile $a): LengthAwarePaginator`, `totalsForArchitect(ArchitectProfile): array{held:int, pending:int, released:int}`.
- `ReleasePayoutRequest`: `transfer_reference` required|string|max:100 ("Nomor referensi transfer wajib diisi."), `note` nullable|string|max:1000. `PayoutIndexRequest`: `status` in:held,pending,released,cancelled (bawaan `pending`), `search` nullable|max:100, `$redirectRoute = 'payment.admin.payouts.index'`.
- Web `payment.admin.payouts.index` (judul "Penyaluran Dana", subjudul "Catat transfer dana DP dan pelunasan ke rekening arsitek."): kartu total "Siap disalurkan {Rupiah}" / "Ditahan {Rupiah}" / "Sudah disalurkan {Rupiah}"; tab Siap disalurkan/Ditahan/Disalurkan/Dibatalkan; baris `held` tanpa tombol, keterangan "Menunggu konfirmasi klien"; tabel: arsitek, reference sumber, tahap, nominal, diverifikasi, status; baris `pending`: tombol "Catat penyaluran" (`<x-modal>` nomor referensi + catatan; bersengketa → tombol nonaktif + badge "Sengketa"). Flash "Penyaluran {Rupiah} ke {arsitek} dicatat.".
- Web `payment.architect.payouts.index` (`shared::layouts.architect`, judul "Dana Saya", subjudul "Dana DP dan pelunasan dari klien yang sudah diverifikasi admin."): total ditahan/siap/sudah disalurkan; daftar: reference, tahap, nominal, status, tanggal & nomor referensi transfer. Menu arsitek (**Shared**, `$architectMenu` tuple 4 elemen): `['Dana Saya', 'payment.architect.payouts.index', 'wallet', 'payment.architect.*']` setelah "Pesanan Masuk" (sebelum "Lihat Halaman Publik").
- API: GET `admin/payouts`, POST `admin/payouts/{payout}/release` → 200 "Penyaluran dana dicatat."; GET `payouts` (arsitek, `meta.totals`).

- [ ] **Step 1: Tulis test yang gagal** (`PayoutTest`): `test_admin_releases_pending_payout_with_reference` (`Event::fake([PayoutReleased::class])` 1×); `test_release_requires_reference`; `test_double_release_fails`; `test_held_payout_cannot_be_released` (galat `status`, tetap `held`); `test_release_blocked_while_booking_disputed`; `test_cancel_unreleased_for_booking_cancels_held_and_pending_skips_released`; `test_make_held_ready_for_booking`; `test_admin_page_totals_and_tabs`; `test_architect_sees_only_own_payouts_and_totals`; `test_booking_summary_shows_payout_status_to_architect_not_proof`; `test_guest_redirected_and_wrong_role_403` (admin page: klien/arsitek; Dana Saya: klien/admin); `test_api_release_index_401_403`; `test_sidebar_and_architect_menu_links`.
- [ ] **Step 2:** `php artisan test --filter=PayoutTest` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Payment: FR-09 → "Selesai" + berkas test, P-10, event `PayoutReleased`. `docs/testing/Payment.md` `PY-23`…`PY-28`.
- [ ] **Step 6: Commit** (dua commit): `[Shared] menu Dana Saya di panel arsitek` lalu `[Payment] penyaluran dana ke arsitek dan halaman Dana Saya (FR-09)`

---

### Task 9: [ProjectProgress] Pembaruan progres oleh arsitek dan pemantauan klien (FR-07)

**Files:**
- Create: migrasi `200003`; `app/Modules/ProjectProgress/Models/ProjectProgress.php`; `app/Modules/ProjectProgress/database/factories/ProjectProgressFactory.php`; `app/Modules/ProjectProgress/Support/AttachmentStorage.php`; `app/Modules/ProjectProgress/Services/ProgressService.php`; `app/Modules/ProjectProgress/Policies/ProjectProgressPolicy.php`; `app/Modules/ProjectProgress/Http/Requests/StoreProgressRequest.php`; `app/Modules/ProjectProgress/Http/Controllers/Web/{ProgressController,AttachmentController}.php`; `app/Modules/ProjectProgress/Http/Controllers/Api/{ProgressController,AttachmentController}.php`; `app/Modules/ProjectProgress/Http/Resources/ProjectProgressResource.php`; `app/Modules/ProjectProgress/resources/views/partials/timeline.blade.php`; `app/Modules/ProjectProgress/routes/{web,api}.php`; `docs/testing/ProjectProgress.md`
- Modify: `ProjectProgressServiceProvider` (composer partial), `app/Modules/Booking/resources/views/show.blade.php` (`@include('project-progress::partials.timeline', ['booking' => $booking])`), README ProjectProgress
- Test: `tests/Feature/ProjectProgress/ProgressTest.php`, `tests/Feature/ProjectProgress/ProgressApiTest.php`, `tests/Feature/ProjectProgress/ProgressSchemaTest.php`

**Interfaces:**
- Tabel `project_progress`: `id`; `booking_id` FK `bookings` `cascadeOnDelete`; `author_id` FK `users` nullable `nullOnDelete`; `title` string(150); `description` text; `percent` unsignedTinyInteger; `attachments` json nullable; timestamps; index `['booking_id','id']`.
- `ProjectProgress` (`$table = 'project_progress'`, `#[UseFactory]`): casts `attachments` → array, `percent` → integer; `booking()`, `author()`; `attachment(int $index): ?array{path:string,name:string,mime:string,size:int}`.
- `ProgressService`:
  - `post(Booking $booking, User $architect, array $data, array $files): ProjectProgress` — berkas disimpan sebelum transaksi (hapus bila gagal); transaksi + `Booking::lockForUpdate()` (baca model Booking milik Azra); status ≠ `InProgress` → `['status' => 'Progres hanya bisa diperbarui saat proyek sedang dikerjakan.']`; `percent < latestPercent` → `['percent' => 'Progres tidak boleh lebih kecil dari pembaruan sebelumnya ({n}%).']`; `count($files) > max_attachments` → `['attachments' => 'Maksimal 3 lampiran per pembaruan.']`.
  - `latestPercent(Booking $booking): int` (0 bila belum ada); `timeline(Booking $booking): Collection` (terbaru dulu, `with('author')`).
- `ProjectProgressPolicy`: `post` = arsitek pemilik pesanan; `viewAttachment` = `isParticipant()` pesanan atau admin.
- `StoreProgressRequest`: `title` required|string|max:150; `description` required|string|max:`booking.text_max_length`; `percent` required|integer|between:0,100; `attachments` nullable|array|max:`project_progress.max_attachments`; `attachments.*` file|mimes:`project_progress.attachment_mimes`|max:`uploads.max_image_kb`. Pesan: "Judul pembaruan wajib diisi.", "Jelaskan pekerjaan yang sudah dilakukan.", "Progres 0–100%.", "Maksimal :max lampiran.", "Format lampiran harus JPG atau PNG.", "Ukuran lampiran maksimal 5 MB.".
- Partial `timeline` (composer: `timeline`, `latestPercent`, `canPost`): judul "Progres Proyek"; bar persen (`role="progressbar"`, `aria-valuenow`); daftar pembaruan (tanggal, judul, persen, deskripsi `nl2br(e())`, lampiran → `project-progress.attachments.show`); kosong → "Belum ada pembaruan progres." ; status sebelum `in_progress` → "Progres dimulai setelah DP diverifikasi admin."; form arsitek bila `canPost` (multipart). Flash "Progres diperbarui.". Redirect kembali ke `booking.show` + `#progres`.
- Rute lampiran → `AttachmentStorage::response()` (inline, nosniff, private no-store); index tidak ada → 404.
- API: POST `bookings/{booking}/updates` → 201 `ProjectProgressResource` (`id`, `title`, `description`, `percent`, `attachments` `[{index, name, mime, url}]`, `author`, `created_at`); GET `bookings/{booking}/updates` (`meta.latest_percent`); GET `updates/{progress}/attachments/{index}`.

- [ ] **Step 1: Tulis test yang gagal** (`Storage::fake('local')`)
  - `ProgressSchemaTest`: kolom; migrasi reversibel.
  - `ProgressTest`: `test_architect_posts_progress_with_attachments` (2 berkas di disk `local`, `percent` 40); `test_percent_cannot_decrease`; `test_percent_out_of_range_too_many_files_and_pdf_rejected` (PDF → "Format lampiran harus JPG atau PNG."); `test_only_in_progress_bookings_accept_updates` (dataset: awaiting_down_payment, awaiting_confirmation, disputed, completed → galat `status`, tidak ada berkas tertinggal); `test_client_sees_timeline_and_progress_bar_on_booking_page` ("40%"); `test_attachment_download_for_participants_and_admin`; `test_attachment_403_for_outsiders_and_404_for_bad_index`; `test_other_architect_and_client_cannot_post_403`; `test_guest_redirected`; `test_booking_page_has_no_n_plus_one`.
  - `ProgressApiTest`: `test_post_201_and_list_with_latest_percent`, `test_422_decrease`, `test_401`, `test_403_client_post`.
- [ ] **Step 2:** `composer dump-autoload`; `php artisan test --filter=Progress` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README ProjectProgress: tabel, P-13, rute, FR-07 → "Selesai (pembaruan & pemantauan)" + berkas test. `docs/testing/ProjectProgress.md` `PP-01`…`PP-08` + `Menunggu cek manual`.
- [ ] **Step 6: Commit:** `[ProjectProgress] pembaruan progres proyek dengan lampiran privat dan pemantauan klien (FR-07)`

---

### Task 10: [ProjectProgress] + [Booking] Pengajuan selesai, konfirmasi klien, dan minta revisi

**Files:**
- Create: `app/Modules/ProjectProgress/Services/ProjectCompletionService.php`, `app/Modules/Booking/Services/BookingLifecycleService.php`, `app/Modules/Payment/Listeners/MakeHeldPayoutsReady.php`
- Modify: `PaymentServiceProvider` (`Event::listen(BookingCompleted::class, MakeHeldPayoutsReady::class)`), controller & rute ProjectProgress (`complete`), `ClientBookingController` + API Booking (`confirm-completion`, `request-revision`), `partials/actions.blade.php` (Booking), `partials/timeline.blade.php`, README kedua modul, `docs/testing/{Booking,ProjectProgress}.md`
- Test: `tests/Feature/ProjectProgress/CompletionTest.php`, `tests/Feature/Booking/CompletionConfirmationTest.php`

**Interfaces:**
- `BookingLifecycleService` (Booking; transaksi + lock + cek status):
  - `requestCompletion(Booking $b, ArchitectProfile $architect): Booking` — hanya `InProgress` (galat "Proyek tidak sedang dikerjakan."); `settlement_paid_at` kosong → `AwaitingSettlement`, terisi (setelah revisi) → `AwaitingConfirmation`; isi `completion_requested_at`, kosongkan `revision_note`.
  - `confirmCompletion(Booking $b, User $client): Booking` — hanya `AwaitingConfirmation` (galat "Pesanan ini tidak sedang menunggu konfirmasi selesai."); → `Completed`, `completion_confirmed_at`, `completed_at`; dispatch `BookingCompleted`.
  - `requestRevision(Booking $b, User $client, string $note): Booking` — hanya `AwaitingConfirmation`; → `InProgress`, `revision_note`; dana pelunasan tetap `held`.
- `MakeHeldPayoutsReady::handle(BookingCompleted $e): void` → `PayoutService::makeHeldReadyForBooking($e->booking->id)`.
- `ProjectCompletionService::request(Booking $booking, User $architect): Booking` — `ProgressService::latestPercent() < 100` → `ValidationException(['percent' => 'Unggah pembaruan progres 100% sebelum mengajukan selesai.'])`; lalu `BookingLifecycleService::requestCompletion()`.
- UI: arsitek + `in_progress` + 100% → tombol "Ajukan Selesai" (`data-confirm`); arsitek + `awaiting_settlement` → info "Menunggu pelunasan klien."; arsitek + `awaiting_confirmation` → info "Pelunasan sudah diverifikasi dan ditahan admin. Menunggu konfirmasi klien."; revisi → alert "Klien meminta revisi: {catatan}". Klien + `awaiting_settlement` → info "Arsitek mengajukan pekerjaan selesai. Bayar pelunasan {Rupiah}; dana ditahan admin sampai Anda mengonfirmasi." (tombol bayar dari partial Payment). Klien + `awaiting_confirmation` → "Konfirmasi Pekerjaan Selesai" (`data-confirm="Konfirmasi pekerjaan selesai? Dana pelunasan akan disalurkan ke arsitek."`) dan "Minta Revisi" (modal catatan wajib; teks "Dana pelunasan tetap ditahan selama revisi."). Flash "Pengajuan selesai terkirim ke klien.", "Pekerjaan dikonfirmasi selesai. Terima kasih!", "Permintaan revisi terkirim.".
- API: POST `project-progress/bookings/{b}/completion` → 200; POST `booking/bookings/{b}/confirm-completion` / `request-revision` → 200.

- [ ] **Step 1: Tulis test yang gagal**
  - `CompletionTest`: `test_request_completion_requires_100_percent` (40% → galat `percent`; 100% → `awaiting_settlement`); `test_request_completion_after_revision_skips_second_payment` (`settlement_paid_at` terisi → `awaiting_confirmation`; `PayableResolver::forBooking()->dueStage === null`); `test_request_completion_twice_fails`; `test_other_architect_403`; `test_api_completion_401_403`.
  - `CompletionConfirmationTest`: `test_settlement_payable_after_completion_request` (`awaiting_settlement`; `booking.show` menampilkan "Bayar pelunasan" 8.750.001 untuk total 17.500.001 dan catatan dana ditahan); `test_client_confirms_completes_booking_and_readies_held_payout` (pelunasan terverifikasi + payout `held` → konfirmasi → `completed`, `BookingCompleted` 1×, payout `pending`); `test_client_requests_revision_funds_stay_held` (→ `in_progress`, payout tetap `held`, catatan tampil untuk arsitek, arsitek bisa posting progres lagi); `test_confirm_before_settlement_verified_fails` (`awaiting_settlement` dan `in_progress` → galat `status`); `test_architect_cannot_confirm_403`; `test_no_settlement_payment_while_awaiting_confirmation` (POST bukti saat `awaiting_confirmation` → galat `status`); `test_api_confirm_and_revision_422_401_403`.
- [ ] **Step 2:** `php artisan test --filter="CompletionTest|CompletionConfirmationTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README: P-04 di Booking & ProjectProgress, listener `MakeHeldPayoutsReady` di Payment; FR-07 → "Selesai". `docs/testing/ProjectProgress.md` `PP-09`…`PP-11`, `docs/testing/Booking.md` `BK-19`…`BK-22`.
- [ ] **Step 6: Commit** (tiga commit): `[Booking] konfirmasi selesai dan permintaan revisi oleh klien`, `[Payment] dana pelunasan ditahan siap disalurkan setelah pesanan selesai`, `[ProjectProgress] pengajuan selesai proyek oleh arsitek`

---

### Task 11: [Booking] + [Payment] Sengketa: buka, selesaikan admin, batalkan penyaluran

**Files:**
- Create: `app/Modules/Booking/Services/DisputeService.php`, `app/Modules/Booking/Http/Requests/ResolveDisputeRequest.php`, `app/Modules/Booking/Http/Controllers/Web/DisputeController.php`, `app/Modules/Booking/Http/Controllers/Api/DisputeController.php`, `app/Modules/Payment/Listeners/CancelUnreleasedPayouts.php`
- Modify: `PaymentServiceProvider` (`Event::listen(BookingCancelled::class, CancelUnreleasedPayouts::class)`), `partials/actions.blade.php`, rute, README kedua modul, `docs/testing/{Booking,Payment}.md`
- Test: `tests/Feature/Booking/DisputeTest.php`

**Interfaces:**
- `DisputeService`:
  - `open(Booking $b, User $actor, string $reason): Booking` — peserta (policy); hanya `status->canBeDisputed()` (galat "Sengketa hanya bisa dibuka saat proyek berjalan, menunggu konfirmasi, atau menunggu pelunasan."); `status_before_dispute` = status saat ini; → `Disputed`, `dispute_reason`, `disputed_by`, `disputed_at`; kosongkan `dispute_outcome`/`dispute_resolution`/`dispute_resolved_*`.
  - `resolve(Booking $b, User $admin, DisputeOutcome $outcome, string $resolution): Booking` — hanya `Disputed` (galat "Pesanan ini tidak sedang bersengketa."); `Continue` → `status_before_dispute`; `Complete` → `settlement_paid_at` terisi: `Completed` + `completion_confirmed_at`, `completed_at`, dispatch `BookingCompleted` (dana `held` → siap disalurkan); kosong: `AwaitingSettlement` + `completion_requested_at` (bila kosong); `Cancel` → `Cancelled`, `cancellation_reason` = resolusi, `cancelled_by` admin, dispatch `BookingCancelled`; isi `dispute_outcome`, `dispute_resolution`, `dispute_resolved_by`, `dispute_resolved_at`.
- `CancelUnreleasedPayouts::handle(BookingCancelled $e): void` → `PayoutService::cancelUnreleasedForBooking($e->booking->id, 'Pesanan dibatalkan: '.$e->booking->cancellation_reason)` (pesanan yang dibatalkan sebelum DP tidak punya payout → 0).
- `ResolveDisputeRequest`: `outcome` required + `Rule::enum(DisputeOutcome::class)` ("Pilih keputusan sengketa."); `resolution` required|string|max:`booking.reason_max_length` ("Catatan keputusan wajib diisi.").
- UI `booking.show`: peserta + `canBeDisputed()` → tautan "Laporkan masalah" (modal alasan, `data-confirm`); `disputed` → alert merah "Sengketa dibuka oleh {nama} pada {tanggal}: {alasan}. Progres, pembayaran, dan penyaluran dana ditunda sampai admin memutuskan."; admin + `disputed` → form keputusan (radio 3 hasil + catatan; teks bantuan untuk `cancel`: "Dana DP yang sudah disalurkan tidak ditarik otomatis; dana yang ditahan atau belum disalurkan dibatalkan; catat pengembalian dana ke klien di catatan keputusan."); setelah diputuskan → kotak "Keputusan admin: {label} — {catatan}". Flash "Sengketa dilaporkan ke admin.", "Keputusan sengketa disimpan.".
- API: POST `bookings/{b}/disputes` → 200; POST `admin/bookings/{b}/resolve-dispute` → 200.

- [ ] **Step 1: Tulis test yang gagal** (`DisputeTest`): `test_client_opens_dispute_in_progress` ; `test_architect_opens_dispute_when_client_unresponsive` (`awaiting_settlement`); `test_cannot_dispute_pending_completed_or_twice` (galat `status`); `test_disputed_booking_blocks_progress_payment_and_payout_release`; `test_resolve_continue_restores_previous_status`; `test_resolve_complete_completes_when_settlement_paid_else_awaits_settlement` (dengan pelunasan `held` → `completed` + payout `pending`; tanpa → `awaiting_settlement`); `test_held_funds_frozen_during_dispute` (payout `held` tetap `held`); `test_resolve_cancel_cancels_held_and_pending_payouts_but_keeps_released` (`Event::fake` tidak dipakai; listener berjalan); `test_resolve_requires_outcome_and_note`; `test_double_resolve_fails`; `test_outsider_cannot_open_403_and_non_admin_cannot_resolve_403`; `test_guest_redirected`; `test_api_open_resolve_422_401_403`.
- [ ] **Step 2:** `php artisan test --filter=DisputeTest` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Booking: P-05, event `BookingCancelled`; README Payment: listener. `docs/testing/Booking.md` `BK-23`…`BK-28`, `docs/testing/Payment.md` `PY-29`.
- [ ] **Step 6: Commit** (dua commit): `[Booking] sengketa pesanan: laporan peserta dan keputusan admin` lalu `[Payment] batalkan penyaluran yang belum dilakukan saat pesanan dibatalkan`

---

### Task 12: [Booking] Ringkasan status FR-10, admin Pemesanan, dan kelayakan ulasan

**Files:**
- Create: `app/Modules/Booking/Services/BookingQueryService.php`, `app/Modules/Booking/Http/Requests/AdminBookingIndexRequest.php`, `app/Modules/Booking/Http/Controllers/Web/Admin/BookingController.php`, `app/Modules/Booking/resources/views/admin/index.blade.php`, `app/Modules/Booking/resources/views/partials/stepper.blade.php`, `app/Modules/Booking/Support/CompletedBookingReviewCheck.php`
- Modify: `show.blade.php` (stepper + tautan ulasan), `Api/BookingController@show` (ringkasan lengkap), `Api/BookingController@index` (admin), `BookingServiceProvider` (tag ulasan di `register()`), README, `docs/testing/Booking.md`
- Modify (**Engagement**, commit terpisah `[Engagement] pesan kelayakan ulasan menyebut pesanan selesai`): `app/Modules/Engagement/Services/ReviewEligibility.php` `denyMessage()` → "Ulasan hanya bisa diberikan setelah Anda menyelesaikan konsultasi berbayar atau pesanan dengan arsitek ini." (P-18); perbarui string yang sama di `tests/Feature/Engagement/ReviewApiTest.php` (~baris 56, `assertJsonPath('message', ...)`) dan `tests/Feature/Engagement/ReviewTest.php` (~baris 79, `$message`); README Engagement (kelayakan ulasan: konsultasi selesai **atau** pesanan selesai); `docs/testing/Engagement.md` baris baru `EG-28` (pesanan selesai membuka ulasan).
- Test: `tests/Feature/Booking/BookingSummaryTest.php`, `tests/Feature/Booking/AdminBookingTest.php`, `tests/Feature/Booking/BookingReviewEligibilityTest.php`

**Interfaces:**
- Stepper (`partials/stepper`, prop `$booking`): langkah "Diajukan", "Penawaran", "DP", "Dikerjakan", "Pelunasan", "Konfirmasi selesai", "Selesai"; setiap langkah `done|current|upcoming` diturunkan dari status + stempel waktu; `rejected`/`cancelled` → stepper diganti alert dengan alasan; `disputed` → langkah aktif bertanda "Sengketa". Elemen `<ol aria-label="Tahapan pesanan">`, `aria-current="step"`.
- `booking.show` final (FR-10): stepper → kepala → panel aksi → ringkasan pembayaran (Payment) → progres (ProjectProgress) → sengketa; klien + `completed` → tautan "Beri ulasan" ke `engagement.reviews.edit` (`Route::has`). Admin melihat semua bagian + tautan bukti.
- `BookingQueryService::paginateForAdmin(?BookingStatus $status, ?string $search): LengthAwarePaginator` (cari kode/klien/arsitek/paket; `with(['client','architectProfile.user'])`; `disputed` terlama dulu) + `countByStatus(): array<string,int>`; `openDisputes(int $limit): Collection` (Task 13).
- `AdminBookingIndexRequest`: `status` nullable enum `BookingStatus` atau `all` (bawaan `all`), `search` nullable|max:100.
- Web `booking.admin.index` (judul "Pemesanan", subjudul "Pantau semua pesanan dan selesaikan sengketa."): tab Semua/Sengketa/Menunggu DP/Dikerjakan/Menunggu pelunasan/Selesai/Dibatalkan + jumlah; cari; tabel: kode, klien, arsitek, paket, nominal penawaran, status, diperbarui, "Buka" (`booking.show`).
- API GET `bookings/{b}` → `BookingResource` + `payments` (`PaymentResource` tanpa `proof_url` untuk arsitek), `bill` (`PayableResource`), `progress` (`latest_percent`, `updates` 5 terakhir) — data diambil lewat `PaymentLedger`, `PayableResolver`, `ProgressService` (modul Azra). GET `bookings` untuk admin: semua + `?status=`.
- `CompletedBookingReviewCheck implements ReviewEligibilityCheck` (`allows(User $client, ArchitectProfile $architect): bool`) → `Booking::query()->forClient($client)->where('architect_id', $architect->id)->withStatus(BookingStatus::Completed)->exists()`; di `BookingServiceProvider::register()`: `$this->app->tag([CompletedBookingReviewCheck::class], ReviewEligibilityCheck::TAG)` (pola `ConsultationServiceProvider`; tag `'engagement.review-eligibility'` digabung dengan `CompletedConsultationReviewCheck`).
- `AdminBookingIndexRequest`: `$redirectRoute = 'booking.admin.index'`.
- Tautan "Beri ulasan" (klien + `completed`): `route('engagement.reviews.edit', $booking->architect_id)` (parameter `{architectProfile}`), bila `Route::has('engagement.reviews.edit')`.

- [ ] **Step 1: Tulis test yang gagal**
  - `BookingSummaryTest`: `test_summary_shows_status_dp_progress_and_settlement` (pesanan `in_progress` dengan DP terverifikasi + progres 60% → "DP 50%", "Terverifikasi", "60%", "Pelunasan 50%" "Belum jatuh tempo"); `test_stepper_marks_current_step` (dataset 7 status → `aria-current="step"` pada label yang benar); `test_rejected_and_cancelled_show_reason_instead_of_stepper`; `test_admin_sees_proof_link_architect_does_not`; `test_completed_client_sees_review_link`; `test_api_show_includes_bill_payments_and_progress` (`data.bill.amount_due`, `data.progress.latest_percent`; arsitek → `assertJsonMissingPath('data.payments.0.proof_url')`); `test_show_has_no_n_plus_one` (`Model::preventLazyLoading()`, semua peran).
  - `AdminBookingTest`: `test_index_tabs_search_and_counts`, `test_disputes_tab_oldest_first`, `test_guest_redirected_and_non_admin_403`, `test_api_admin_index`, `test_sidebar_marks_orders_active`.
  - `BookingReviewEligibilityTest`: `test_completed_booking_allows_review` (tanpa konsultasi → `ReviewEligibility::canWrite()` true; PUT `engagement.reviews.save` → 302 + tersimpan); `test_in_progress_or_other_architect_does_not` (GET `engagement.reviews.edit` → 403 dengan pesan baru yang menyebut "atau pesanan"); `test_deny_message_mentions_completed_order`.
  - `AdminBookingTest::test_invalid_status_redirects_without_query`.
- [ ] **Step 2:** `php artisan test --filter="BookingSummaryTest|AdminBookingTest|BookingReviewEligibilityTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `ReviewEligibilityTest`, `ReviewTest`, `ReviewApiTest` Engagement). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Booking: FR-10 → "Selesai" + berkas test, P-12, P-18. `docs/testing/Booking.md` `BK-29`…`BK-35` (lanjutan ID terakhir). README + `docs/testing/Engagement.md` `EG-28`.
- [ ] **Step 6: Commit** (dua commit): `[Engagement] pesan kelayakan ulasan menyebut pesanan selesai` lalu `[Booking] ringkasan status pesanan, pembayaran, dan progres (FR-10), admin Pemesanan, dan kelayakan ulasan`

---

### Task 13: [AdminDashboard] Perluasan dasbor admin untuk antrean pembayaran dan sengketa

**Files:**
- Create: `app/Modules/AdminDashboard/Contracts/DashboardExtension.php`, `app/Modules/AdminDashboard/Services/DashboardStat.php`, `app/Modules/Payment/Support/PaymentDashboardExtension.php`, `app/Modules/Booking/Support/BookingDashboardExtension.php`
- Modify: `app/Modules/AdminDashboard/Services/{DashboardService,DashboardQueueItem}.php`, `app/Modules/AdminDashboard/resources/views/dashboard.blade.php`, `Http/Controllers/Api/DashboardController.php` (bila perlu), README AdminDashboard; `PaymentServiceProvider`, `BookingServiceProvider` (tag)
- Test: `tests/Feature/AdminDashboard/DashboardExtensionTest.php`, `tests/Feature/AdminDashboard/DashboardWebTest.php`, `tests/Feature/AdminDashboard/DashboardApiTest.php`

**Interfaces:**
- ```php
  interface DashboardExtension
  {
      public const TAG = 'admin-dashboard.extensions';
      /** @return list<DashboardQueueItem> item tertua dulu, maks $limit */
      public function queueItems(int $limit): array;
      /** @return list<DashboardStat> */
      public function stats(): array;
  }
  final readonly class DashboardStat { public function __construct(public string $label, public string $value, public ?string $hint, public ?string $url) {} }
  ```
- `DashboardQueueItem::$type` tetap `string` (konstanta lama tetap; tipe lain bebas, mis. `payment`, `dispute`). `DashboardService::summary()` menambah kunci `extra_stats` (`list<DashboardStat>`) dan antrean menggabungkan `queueItems()` semua ekstensi bertag sebelum diurutkan `submittedAt` dan dipotong `queue_limit`.
- `PaymentDashboardExtension`: antrean = `oldestSubmitted($limit)` → item `typeLabel` "Bukti {stage label}: {reference}", `name` klien, `submittedAt` = `created_at`, `url` `payment.admin.payments.show`; stats: "Bukti menunggu verifikasi" (jumlah), "Dana siap disalurkan" (`Rupiah` total pending, url `payment.admin.payouts.index`), "Dana ditahan" (`Rupiah` total held).
- `BookingDashboardExtension`: antrean = `openDisputes($limit)` → "Sengketa: {kode}", `submittedAt` = `disputed_at`, `url` `booking.show`; stats: "Pesanan berjalan" (in_progress + awaiting_*), "Sengketa terbuka".
- View dasbor: kartu `extra_stats` di bawah kartu ringkasan yang ada (grid sama, tautan bila `url`); judul antrean menjadi "Antrean tindakan admin".
- API dasbor: tambah `extra_stats` (`label`, `value`, `hint`, `url`) dan item antrean bertipe baru.

- [ ] **Step 1: Tulis test yang gagal**
  - `DashboardExtensionTest`: `test_tagged_extension_items_are_merged_and_sorted` (ekstensi palsu bertag dengan item lebih tua → muncul pertama; total ≤ `queue_limit`); `test_payment_and_booking_extensions_registered` (1 bukti submitted + 1 sengketa → dasbor memuat "Bukti DP 50%: PSN-", "Sengketa: PSN-", "Dana siap disalurkan"); `test_dashboard_without_data_still_renders`; `test_no_n_plus_one`.
  - `DashboardWebTest`/`DashboardApiTest`: perbarui asersi judul antrean; API memuat `extra_stats`.
- [ ] **Step 2:** `php artisan test --filter="Dashboard"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README AdminDashboard: kontrak `DashboardExtension` (P-15) + cara mendaftar; README Payment/Booking: ekstensi yang didaftarkan.
- [ ] **Step 6: Commit** (tiga commit): `[AdminDashboard] kontrak perluasan antrean dan statistik dasbor`, `[Payment] antrean bukti dan statistik dana di dasbor admin`, `[Booking] antrean sengketa dan statistik pesanan di dasbor admin`

---

### Task 14: [Booking] [Payment] [ProjectProgress] Seeder demo

**Files:**
- Create: `app/Modules/Booking/database/seeders/BookingDemoSeeder.php`, `app/Modules/Payment/database/seeders/PaymentDemoSeeder.php`, `app/Modules/ProjectProgress/database/seeders/ProjectProgressDemoSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php` (urutan §3a: … `ConsultationDemoSeeder`, `EngagementDemoSeeder`, `BookingDemoSeeder`, `PaymentDemoSeeder`, `ProjectProgressDemoSeeder`), README ketiga modul (bagian seeder)
- Test: `tests/Feature/Booking/BookingDemoSeederTest.php`, `tests/Feature/Auth/SeederTest.php`

**Interfaces:**
- Hanya akun `AuthSeeder`, paket/desain `CatalogDemoSeeder`, konsultasi `ConsultationDemoSeeder`; setiap seeder idempoten (dilewati bila data demonya sudah ada) dan menulis hanya tabel modulnya sendiri dalam `DB::transaction`; status ditulis langsung lewat model modul sendiri; bukti/lampiran = `DemoPng::gradient(800, 600, $seed)` ke disk privat.
- `BookingDemoSeeder` (8 pesanan, paket dari `arsitek@`/`arsitek1@`):
  1. `klien@` ↔ `arsitek@`, "Desain 3D Eksterior dan Interior", `completed`, penawaran Rp 18.000.000, 30 hari.
  2. `klien@` ↔ `arsitek@`, "Gambar Kerja Lengkap" + desain "Rumah Tropis Dua Lantai Dago", `in_progress`, Rp 17.500.001 (demo pembulatan), 45 hari.
  3. `klien@` ↔ `arsitek1@`, "Paket Desain Rumah Tumbuh", `awaiting_down_payment`, Rp 7.500.000.
  4. `klien@` ↔ `arsitek@`, "Desain Denah 2D", `offered`, Rp 4.000.000, 14 hari.
  5. `klien1@` ↔ `arsitek@`, "Desain Denah 2D", `pending`.
  6. `klien2@` ↔ `arsitek1@`, "Paket Desain Rumah Tumbuh", `rejected` ("Lokasi lahan di luar jangkauan saya.").
  7. `klien3@` ↔ `arsitek@`, "Desain 3D Eksterior dan Interior", `awaiting_confirmation` (`settlement_paid_at` terisi), Rp 12.000.000.
  8. `klien4@` ↔ `arsitek1@`, "Paket Desain Rumah Tumbuh", `disputed` dari `in_progress`, Rp 6.000.000, alasan "Arsitek tidak memberi kabar selama tiga minggu.".
- `PaymentDemoSeeder`: #1 DP + pelunasan `verified`, kedua payout `released` (ref "TRX-DEMO-001", "TRX-DEMO-002"); #2 DP `verified` (8.750.000), payout `pending`; #3 DP `submitted` (antrean admin); #7 DP `verified` + payout `released`, pelunasan `verified` (6.000.000) + payout `held`; #8 DP `verified`, payout `pending` (diblokir sengketa); konsultasi demo (dari `ConsultationDemoSeeder`, dicari lewat `topic` + klien, dibaca saja) `completed` `klien@`↔`arsitek@` "Renovasi dapur rumah tipe 45" DP + pelunasan `verified` + payout `released`; `active` `klien@`↔`arsitek1@` "Rumah tumbuh di lahan 6 x 15 m" DP `verified` + payout `pending`; `awaiting_payment` `klien1@`↔`arsitek@` "Konsultasi tata letak kos-kosan" DP `rejected` ("Nominal pada bukti tidak sesuai tagihan."). Konsultasi `completed` lain (`klien3@` "Perluasan kamar tidur", `klien4@` "Desain carport") sengaja tanpa pembayaran → tidak ada tagihan pelunasan (P-11). `Payment.architect_id` = `consultations.architect_id`. Nominal selalu dari `PaymentSplit`.
- `ProjectProgressDemoSeeder`: #1 25% "Konsep massa bangunan", 60% "Desain 3D eksterior", 100% "Render akhir interior"; #2 20% "Survei lahan dan konsep", 40% "Denah dan tampak"; #7 50%, 100%; #8 30%. Satu lampiran PNG pada pembaruan terakhir #2.

- [ ] **Step 1: Tulis test yang gagal**
  - `BookingDemoSeederTest::test_seeds_bookings_payments_and_progress` (`Storage::fake('local')`, `Storage::fake('public')`; jalankan seeder hulu + tiga seeder) → 8 pesanan dengan status sesuai daftar; `Payment::count()` dan `Payout::count()` sesuai; untuk setiap pembayaran `amount === PaymentSplit::amountFor(stage, total)`; berkas bukti ada di disk `local`; `test_is_idempotent`; `test_demo_flows_work` (`admin@` → `/admin/pembayaran` memuat kode pesanan #3 (`BookingCode::for($b3->id)`); `klien@` → `/pesanan` memuat "Perlu tindakan Anda", `/pembayaran` memuat tagihan DP Rp 3.750.000; `klien@` boleh menulis ulasan untuk `arsitek@` karena #1 selesai).
  - `SeederTest::test_database_seeder_seeds_booking_payment_progress` (berkas ada; letakkan setelah `test_database_seeder_seeds_consultation_and_engagement`): `$this->seed()` → `Booking::count() === 8`, `ProjectProgress::count() === 8`, `Payout::withStatus(PayoutStatus::Pending)->count() === 3`, `Payout::withStatus(PayoutStatus::Held)->count() === 1`.
- [ ] **Step 2:** `php artisan test --filter="BookingDemoSeederTest|SeederTest"` → FAIL.
- [ ] **Step 3:** Implementasikan; `composer dump-autoload`.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 5: Commit** (tiga commit, masing-masing berkas modulnya + test): `[Booking] seeder pesanan demo`, `[Payment] seeder pembayaran dan penyaluran demo`, `[ProjectProgress] seeder progres demo dan urutan DatabaseSeeder`

---

### Task 15: [Booking] Uji ujung-ke-ujung, dokumentasi tim, K-16, dan verifikasi akhir

**Files:**
- Create: `tests/Feature/Booking/EndToEndHappyPathTest.php`
- Modify: `docs/PANDUAN-TIM.md`, `docs/MODULES.md`, `docs/decisions.md` (K-16 = tabel Keputusan perencana; catatan K-02 "Belum ditentukan" 2 → P-04/P-05, K-05 "Belum ditentukan" → P-02; K-15 P-05 rute sementara dihapus; usulan event `BookingCancelled` untuk CLAUDE.md §3.6), `docs/TemanArsitek.postman_collection.json` (folder "Booking v1", "Payment v1", "ProjectProgress v1"), README ketiga modul (status FR akhir)

**Interfaces:**
- `EndToEndHappyPathTest::test_client_books_pays_and_reviews_architect` (`Storage::fake('local')`, `Storage::fake('public')`; data: arsitek terverifikasi dengan paket proyek "Desain 3D" Rp 8.000.000–25.000.000 + paket konsultasi; tanpa factory status pesanan — semua lewat HTTP):
  1. POST `/register` (klien) → masuk; GET `/cari?type=architects&q={nama}` → nama arsitek tampil.
  2. GET `/arsitek/{id}` → "Pesan Jasa Arsitek"; POST `booking.client.store` → `pending`.
  3. Arsitek: POST `booking.architect.accept` (`offer_amount="Rp 17.500.001"`, lingkup, 30 hari) → `offered`.
  4. Klien: POST `accept-offer` → `awaiting_down_payment`; GET `payment.bookings.create` → "Rp 8.750.000"; POST bukti → payment `submitted`.
  5. Admin: POST `payment.admin.payments.verify` → pesanan `in_progress`, payout `pending` 8.750.000.
  6. Arsitek: POST progres 50% lalu 100% (dengan lampiran JPG); POST `project-progress.complete` → `awaiting_settlement`.
  7. Klien: GET `payment.bookings.create` → "Rp 8.750.001"; POST bukti pelunasan → nominal 8.750.001.
  8. Admin: verifikasi → pesanan `awaiting_confirmation`, payout pelunasan `held`; POST `payment.admin.payouts.release` untuk payout itu → galat `status` (masih ditahan); salurkan payout DP → `released`.
  9. Klien: POST `confirm-completion` → `completed`; payout pelunasan `pending`; admin menyalurkannya → `released`; total payout `released` = 17.500.001.
  10. Klien: GET `booking.show` → stepper "Selesai" aktif + "Beri ulasan"; PUT `engagement.reviews.save` rating 5 → ulasan tersimpan; GET `/arsitek/{id}` → "5,0 dari 5".
  Tanpa `Event::fake` (listener nyata berjalan); asersi akhir: `Payment::verified()->sum('amount') === 17500001`.
- PANDUAN-TIM: header "Terakhir diperbarui: Iterasi 6 (2026-12-04)"; bagian "Setelah PR iterasi 6 di-merge" (`git merge origin/main`, `composer dump-autoload`, `php artisan migrate` — 4 migrasi baru; `db:seed` hanya DB lokal); tabel rute iterasi 6; alur pesanan (diagram teks status); kontrak `BookingBilling`, `PaymentLedger`, `DashboardExtension`, perluasan `ConsultationBilling`; rute `consultation.admin.mark-paid` dihapus; persen DP satu sumber `payment.down_payment_percent` (`Consultation::DOWN_PAYMENT_PERCENT` dihapus, `quick_answers` bertoken `:dp`/`:settlement`); `ReviewEligibilityCheck` pesanan selesai + pesan tolak baru; FK hapus akun dengan pembayaran sengaja gagal (belum ada alur hapus); bukti di disk privat (`storage/app/private`, tidak perlu `storage:link`); akun demo + data pesanan/pembayaran.
- MODULES.md: baris Booking (`/pesan`, `/pesanan`, `/arsitek/pesanan`, `/admin/pesanan`; API `/api/v1/booking`), Payment (`/pembayaran`, `/arsitek/dana`, `/admin/pembayaran`, `/admin/penyaluran`; API `/api/v1/payment`), ProjectProgress (`/arsitek/pesanan/{id}/progres`, `/progres/{id}/lampiran/{i}`; API `/api/v1/project-progress`); psr-4; urutan seeder.

- [ ] **Step 1: Tulis test yang gagal** — `EndToEndHappyPathTest` (gagal hanya bila ada celah integrasi; jika langsung lulus, catat di laporan task dan lanjut).
- [ ] **Step 2:** `php artisan test --filter=EndToEndHappyPathTest` → perbaiki celah integrasi bila FAIL (di modul pemilik, commit bertag modul itu).
- [ ] **Step 3:** Perbarui dokumen (PANDUAN-TIM, MODULES, decisions K-16 + catatan K-02/K-05/K-15, Postman, README akhir: semua FR Azra → "Selesai" + berkas test).
- [ ] **Step 4: Verifikasi akhir (tanpa perintah DB MySQL)**
  - `php artisan test` → semua lulus, jumlah ≥ baseline + test baru, 0 gagal.
  - `./vendor/bin/pint --test` → PASS. `composer dump-autoload -o` → tanpa peringatan psr-4.
  - `php artisan route:cache && php artisan route:list --except-vendor && php artisan route:clear` → semua rute Global Constraints ada; `consultation.admin.mark-paid` tidak ada; `/arsitek/pesanan`, `/arsitek/dana` tidak bentrok dengan `/arsitek/{architectProfile}`.
  - `php artisan view:cache && php artisan view:clear` → sukses.
  - `grep -rn "float\|round(" app/Modules/Payment app/Modules/Booking` → tidak ada perhitungan uang memakai float.
  - `grep -rn "'public'" app/Modules/Payment app/Modules/ProjectProgress` → tidak ada penyimpanan bukti/lampiran di disk publik.
  - `grep -rn "verification_status.*verified\|'is_active', true" app/Modules/Booking app/Modules/Payment app/Modules/ProjectProgress` → kosong.
  - `grep -rn "whereNumber" app/Modules/Booking app/Modules/Payment app/Modules/ProjectProgress` → kosong (konvensi `->where('x', '[0-9]{1,18}')`).
  - `grep -rn "DOWN_PAYMENT_PERCENT\|tandai-dibayar\|mark-paid" app` → kosong (di `tests/` hanya `test_temporary_mark_paid_route_is_removed` yang boleh menyebutnya).
  - **Jangan** menjalankan `migrate`/`db:seed`. Tulis di deskripsi PR daftar perintah untuk Samuel (setelah cek `.env`: `DB_HOST=127.0.0.1`, `DB_DATABASE=teman_arsitek_samuel`): `composer dump-autoload`; `php artisan migrate` (4 migrasi baru `Ran`); `php artisan migrate:rollback --step=4 && php artisan migrate` (cek `down()`); `php artisan migrate:fresh --seed` (DB lokal saja); cek manual desktop + 360 px: `/arsitek/{id}` (tombol Pesan), `/desain/{id}` (Pesan desain ini), `/pesan/{id}`, `/pesanan` + `/pesanan/{id}` sebagai klien@ (setujui penawaran #4, bayar DP #3 dengan JPG; PDF ditolak), `/arsitek/pesanan` sebagai arsitek@ (kirim penawaran #5, posting progres #2, ajukan selesai), `/arsitek/dana`, `/pembayaran`, `/admin/pembayaran` (verifikasi #3, lihat pratinjau bukti), `/admin/penyaluran` (catat penyaluran; #8 terblokir; pelunasan #7 "Ditahan" sampai klien3@ mengonfirmasi selesai di `/pesanan/{id}`), `/admin/pesanan?status=disputed` (selesaikan #8), dasbor admin (antrean), chat konsultasi `awaiting_payment` (tombol Bayar DP). Setelah dicek, baris `Menunggu cek manual` diubah menjadi `Lulus`.
- [ ] **Step 5: Commit** (dua commit): `[Booking] uji ujung-ke-ujung pemesanan hingga ulasan` lalu `[Booking] panduan tim iterasi 6, Postman, dan K-16`

---

## Catatan untuk PR `samuel → main`

- Modul milik Azra (`Booking`, `Payment`, `ProjectProgress`) dikerjakan atas dasar K-12 → **review wajib Azra**. Perubahan `Consultation` (kontrak billing, hapus rute sementara, tombol bayar, `downPayment`, persen DP dari config di `ConsultationResponseService`/`client/create`/`QuickQuestionService`), `Engagement` (`ReviewEligibility::denyMessage()`) dan `Catalog` (tombol pesan desain) → **review Sandro**. `config/teman_arsitek.php` (blok baru + `quick_answers` bertoken) → dicatat di PR. `AdminDashboard` (kontrak perluasan) → Samuel. `Shared` (menu klien/arsitek, sidebar admin, ikon) → review ketiga pemilik.
- Event baru `BookingCancelled` diusulkan untuk CLAUDE.md §3.6 (PR terpisah, tiga pemilik), bersama `ConsultationCompleted` dari iterasi 5.
- Azra: K-16 berstatus Menunggu; P-02 (penawaran), P-04 (urutan penyelesaian), P-05 (sengketa), P-08 dan P-10 sudah ditetapkan controller mengikuti K-02/CLAUDE.md, tetapi tetap perlu dicatat Azra di TA; P-02, P-04, P-05 paling perlu dikonfirmasi karena mengubah narasi Bab III TA (K-02 sudah mencatat perbedaan DP ditahan vs disalurkan).
- Rekening di `payment.bank_accounts` adalah contoh; ganti sebelum demo publik.
