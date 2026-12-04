# Modul Booking

- **Pemilik:** Muhammad Azra Pratama (NIM 707012400045)
- **Namespace:** `App\Modules\Booking` · **View:** `booking::` · **Provider:** `BookingServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Azra_Pemesanan-Pembayaran.pdf`

Iterasi 6: skema `bookings`, mesin status, model, kode pesanan, dan factory (Task 1); pengajuan pesanan klien, halaman Pesanan Saya, dan detail pesanan dasar (Task 2). Aksi arsitek, DP, progres, dan sengketa menyusul. FK ke arsitek memakai `architect_profiles.id`, ke klien `users.id`.

## Rute

| Nama | Method dan URI | Peran |
|---|---|---|
| `booking.client.index` | GET `/pesanan` (`?filter=open\|closed\|all`) | klien |
| `booking.client.create` / `booking.client.store` | GET/POST `/pesan/{architectProfile}` (GET `?paket=&desain=`) | klien |
| `booking.show` | GET `/pesanan/{booking}` | klien, arsitek, admin (peserta atau admin) |

API (`/api/v1/booking`, token): GET `bookings` (klien, filter `open|closed|all`, 422 bila tidak dikenal), POST `bookings` (klien, 201; arsitek diambil dari `service_id`), GET `bookings/{booking}` (peserta atau admin).

### Ringkasan status, admin Pemesanan, dan kelayakan ulasan (FR-10, P-12, P-18)

- `booking.show` menampilkan, berurutan: stepper `partials/stepper` (`<ol aria-label="Tahapan pesanan">`, tujuh langkah Diajukan, Penawaran, DP, Dikerjakan, Pelunasan, Konfirmasi selesai, Selesai; `aria-current="step"` pada langkah aktif; `disputed` menandai langkah sebelum sengketa dengan "Sengketa"; `rejected`/`cancelled` diganti alert berisi alasan), kepala, panel aksi, ringkasan pembayaran (Payment), progres (ProjectProgress). Klien pada pesanan `completed` melihat tautan "Beri ulasan" ke `engagement.reviews.edit` (hanya bila rute ada). Admin melihat tautan bukti; arsitek tidak (kebijakan `viewProof`).
- API GET `bookings/{booking}`: `BookingResource` + `payments` (`PaymentResource`; `proof_url` hanya untuk admin dan klien), `bill` (`PayableResource`), `progress` (`latest_percent`, `updates` 5 terbaru). Datanya dari `BookingQueryService::apiSummary` lewat `PaymentLedger`, `PayableResolver`, `ProgressService`.
- API GET `bookings` untuk admin: semua pesanan, `?status=<status pesanan>|all` (422 bila tidak dikenal).

| Nama | Method dan URI | Peran |
|---|---|---|
| `booking.admin.index` | GET `/admin/pesanan` (`?status=all\|<status>&search=`) | admin |

Daftar admin "Pemesanan": tab Semua, Sengketa, Menunggu DP, Dikerjakan, Menunggu pelunasan, Selesai, Dibatalkan beserta jumlah; pencarian kode (PSN-000012), nama klien, nama arsitek, atau nama paket; sengketa terlama tampil paling atas; status tidak dikenal dialihkan ke daftar tanpa query (`AdminBookingIndexRequest`). `BookingQueryService` juga menyediakan `countByStatus()` dan `openDisputes($limit)` (dipakai antrean dashboard admin).

Kelayakan ulasan: `Booking\Support\CompletedBookingReviewCheck` mengimplementasikan `Engagement\Contracts\ReviewEligibilityCheck` (pesanan `completed` antara klien dan arsitek itu) dan didaftarkan lewat `$this->app->tag(..., ReviewEligibilityCheck::TAG)` di `BookingServiceProvider::register()`.

## Slot profil dan tombol desain

`BookingServiceProvider::boot()` mendaftarkan view `booking::slots.profile-order` pada slot `PROFIL_AKSI` (profil publik arsitek) dan meminta `activeServices` dimuat. Tombol "Pesan Jasa Arsitek" tampil untuk klien dan tamu bila ada paket proyek aktif; pada pratinjau arsitek tombol `disabled`. Detail desain Catalog menyertakan `booking::partials.design-order-button` ("Pesan desain ini", `?desain=`).

## Aturan pengajuan

Arsitek harus `isPubliclyVisible()`; paket milik arsitek, bertipe proyek, aktif; desain (opsional) milik arsitek dan publik. Satu klien hanya boleh punya satu pesanan `pending`/`offered` per arsitek (dikunci lewat `lockForUpdate` baris klien). Nama paket, label harga, dan judul desain disalin. Event `BookingCreated`.

## Tabel milik modul

`bookings` (migrasi `2026_12_04_200000_create_bookings_table.php`).

| Kelompok | Kolom |
|---|---|
| Pihak | `client_id` (FK `users`, `restrictOnDelete`), `architect_id` (FK `architect_profiles`, `restrictOnDelete`) |
| Katalog (salinan, P-01) | `service_id` (FK `services`, `nullOnDelete`), `design_id` (FK `designs`, `nullOnDelete`), `package_name`, `package_price_label`, `design_title` |
| Permintaan klien | `site_location`, `land_area`, `building_area`, `budget`, `requirements` |
| Penawaran (P-02) | `offer_amount` (rupiah bulat), `offer_scope`, `offer_duration_days` |
| Status | `status` (10 nilai, bawaan `pending`), `status_before_dispute`, `dispute_outcome` |
| Alasan dan catatan | `rejection_reason`, `cancellation_reason`, `revision_note`, `dispute_reason`, `dispute_resolution` |
| Pelaku | `cancelled_by`, `disputed_by`, `dispute_resolved_by` (FK `users`, `nullOnDelete`) |
| Stempel waktu | `responded_at`, `offer_accepted_at`, `started_at`, `completion_requested_at`, `settlement_paid_at`, `completion_confirmed_at`, `completed_at`, `cancelled_at`, `disputed_at`, `dispute_resolved_at`, `created_at`, `updated_at` |

Indeks: `(client_id, status)`, `(architect_id, status)`, `(status, updated_at)`. Karena nama paket, label harga, dan judul desain disalin saat pesanan diajukan, ringkasan pesanan tidak berubah (dan tidak rusak) bila paket atau desain dihapus.

## Kode pesanan

`BookingCode::for($id)` menghasilkan `PSN-` + id berpadding nol (mis. `PSN-000012`). Prefiks (`PSN`) berasal dari `config('teman_arsitek.booking.code_prefix')`; lebar nomor 6 digit.

## Status pesanan (P-03)

`BookingStatus` memiliki 10 nilai. Model hanya mengubah status lewat `Booking::moveTo()`, yang melempar `LogicException` untuk transisi di luar tabel. Syarat tambahan (mis. `settlement_paid_at` terisi sebelum `awaiting_confirmation` dari `in_progress`) diperiksa service yang menjalankan aksinya, di dalam `DB::transaction` + `lockForUpdate`.

| Dari | Ke |
|---|---|
| `pending` | `offered`, `rejected`, `cancelled` |
| `offered` | `awaiting_down_payment`, `cancelled` |
| `awaiting_down_payment` | `in_progress`, `cancelled` |
| `in_progress` | `awaiting_settlement`, `awaiting_confirmation` (hanya setelah revisi), `disputed` |
| `awaiting_settlement` | `awaiting_confirmation`, `disputed` |
| `awaiting_confirmation` | `completed`, `in_progress` (minta revisi), `disputed` |
| `disputed` | `in_progress`, `awaiting_settlement`, `awaiting_confirmation`, `completed`, `cancelled` |
| `rejected`, `completed`, `cancelled` | (status akhir) |

Pembatalan oleh klien hanya dari `pending` atau `awaiting_down_payment`; pesanan `offered` dibatalkan lewat penolakan penawaran (ruling C14). Sengketa hanya dari `in_progress`, `awaiting_settlement`, atau `awaiting_confirmation` (`canBeDisputed()`); hasilnya `DisputeOutcome` (`continue`, `complete`, `cancel`). `preDownPayment()` = `pending` + `offered` (penjaga satu pesanan belum-DP per klien dan arsitek).

## Keputusan perencana

- **P-01:** satu paket proyek aktif wajib, desain katalog opsional; nama paket, label harga, dan judul desain disalin ke `bookings`.
- **P-03:** tabel transisi tetap di `BookingStatus::transitions()`; cek status asal di dalam transaksi.

## Factory

`BookingFactory` bawaan `pending`. State: `offered`, `rejected`, `awaitingDownPayment`, `inProgress`, `awaitingConfirmation`, `awaitingSettlement`, `completed`, `cancelled`, `disputed`, `settlementPaid`, `forClient`, `forArchitect` (mengarahkan paket dan salinannya ke arsitek itu, C19), `withDesign`.

## Konfigurasi

`config/teman_arsitek.php` blok `booking` (prefiks kode, batas panjang teks dan alasan, durasi maksimal 365 hari), `payment`, dan `project_progress` (dipakai task berikutnya).

## Event

`BookingCreated`, `BookingAccepted` (penawaran terkirim), `BookingRejected`, `BookingCancelled` (pembatalan atau penolakan penawaran oleh klien, atau keputusan admin membatalkan pesanan bersengketa; P-17, P-05) sudah ada. `BookingCompleted` sudah didefinisikan (final, `ShouldDispatchAfterCommit`) tetapi baru dikirim saat klien mengonfirmasi hasil pekerjaan (Task 10); pelunasan terverifikasi tidak mengirimnya.

## Kontrak untuk Payment

`Contracts\BookingBilling` (singleton, diikat ke `BookingBillingService`), dipanggil Payment di dalam transaksinya sendiri (transaksi bersarang menjadi savepoint). Setiap perubahan mengunci baris dan memeriksa ulang status; galat berupa `ValidationException` kunci `status`.

- `find(int): ?Booking`
- `markDownPaymentPaid(int): Booking`: `awaiting_down_payment` menjadi `in_progress` (`started_at`). Galat "Pesanan ini tidak sedang menunggu DP."
- `markSettlementPaid(int): Booking`: `awaiting_settlement` menjadi `awaiting_confirmation` (`settlement_paid_at`), tanpa `BookingCompleted`. Galat "Pesanan ini tidak sedang menunggu pelunasan."
- `isOnHold(int): bool`: true bila `disputed`.
- `dueForClient(User): Collection`: pesanan klien berstatus `awaiting_down_payment` atau `awaiting_settlement` dengan `architectProfile.user`.

`BookingResponseService::cancel` menolak pembatalan bila `PaymentLedger::hasPendingSubmission` untuk pesanan itu bernilai true ("Bukti DP sedang diverifikasi admin, pesanan belum bisa dibatalkan."). Test: `BookingBillingTest`.

## Tanggapan arsitek dan keputusan klien

`BookingResponseService` (transaksi + `lockForUpdate` + cek status asal; galat kunci `status`): `sendOffer` dan `reject` hanya dari `pending`; `acceptOffer` dan `declineOffer` hanya dari `offered` (alasan menolak opsional, bawaan "Klien menolak penawaran."); `cancel` hanya dari `pending`/`awaiting_down_payment` dan wajib beralasan. Pengecekan bukti pembayaran yang sedang diverifikasi ditambahkan Task 5.

| Nama | Method dan URI | Peran |
|---|---|---|
| `booking.architect.index` | GET `/arsitek/pesanan` (`?filter=pending\|offered\|active\|closed\|all`) | arsitek |
| `booking.architect.offer` / `booking.architect.reject` | POST `/arsitek/pesanan/{booking}/penawaran` / `tolak` | arsitek pemilik |
| `booking.client.accept-offer` / `decline-offer` / `cancel` | POST `/pesanan/{booking}/setujui-penawaran` / `tolak-penawaran` / `batalkan` | klien pemilik |

API: POST `bookings/{id}/accept` (body penawaran) dan `reject` (arsitek); `accept-offer`, `decline-offer`, `cancel` (klien); GET `bookings` juga untuk arsitek (filter `pending|offered|active|closed|all`, 422 bila tidak dikenal).

## Pengajuan selesai dan konfirmasi klien (P-04)

`BookingLifecycleService` (transaksi + `lockForUpdate` + cek status asal; galat kunci `status`): `requestCompletion` (dari `in_progress`; `settlement_paid_at` kosong menjadi `awaiting_settlement`, terisi setelah revisi menjadi `awaiting_confirmation`; mengisi `completion_requested_at`, mengosongkan `revision_note`), `confirmCompletion` (dari `awaiting_confirmation` menjadi `completed`, mengisi `completion_confirmed_at` dan `completed_at`, event `BookingCompleted`), `requestRevision` (dari `awaiting_confirmation` kembali ke `in_progress` dengan `revision_note`; dana pelunasan tetap `held`). Pengajuan dipicu modul ProjectProgress lewat `ProjectCompletionService`; listener Payment `MakeHeldPayoutsReady` menyiapkan dana setelah `BookingCompleted`.

| Nama | Method dan URI | Peran |
|---|---|---|
| `booking.client.confirm-completion` / `request-revision` | POST `/pesanan/{booking}/konfirmasi-selesai` / `minta-revisi` (`reason` wajib) | klien pemilik |

API: POST `bookings/{id}/confirm-completion` dan `request-revision` (klien pemilik, 200; 422 bila status salah atau catatan kosong). Test: `tests/Feature/Booking/CompletionConfirmationTest.php`.

## Sengketa (P-05)

`DisputeService` (transaksi + `lockForUpdate` + cek status asal; galat kunci `status`): `open` (peserta; hanya dari `in_progress`, `awaiting_confirmation`, `awaiting_settlement`; menyimpan `status_before_dispute`, `dispute_reason`, `disputed_by`, `disputed_at`, mengosongkan hasil sebelumnya) dan `resolve` (admin; hanya dari `disputed`): `continue` kembali ke `status_before_dispute`; `complete` menjadi `completed` bila `settlement_paid_at` terisi (event `BookingCompleted`, dana `held` siap disalurkan), kalau belum menjadi `awaiting_settlement`; `cancel` menjadi `cancelled` (`cancellation_reason` = catatan, `cancelled_by` admin, event `BookingCancelled` sehingga listener Payment membatalkan dana yang belum disalurkan; dana `released` tidak ditarik, pengembalian dana ke klien dicatat admin di catatan keputusan). Selama sengketa progres, pembayaran, dan penyaluran dana ditolak.

| Nama | Method dan URI | Peran |
|---|---|---|
| `booking.dispute.store` | POST `/pesanan/{booking}/sengketa` (`reason` wajib) | klien atau arsitek peserta |
| `booking.admin.resolve-dispute` | POST `/admin/pesanan/{booking}/putuskan-sengketa` (`outcome`, `resolution` wajib) | admin |

API: POST `bookings/{id}/disputes` (peserta, 200) dan POST `admin/bookings/{id}/resolve-dispute` (admin, 200); 422 bila status salah atau input kosong. Test: `tests/Feature/Booking/DisputeTest.php`.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-01 Klien mengirim pesanan | Selesai | `tests/Feature/Booking/BookingRequestTest.php`, `BookingApiTest.php`, `OrderButtonTest.php` |
| FR-02 Status pesanan | Selesai (klien memantau status; aksi arsitek di task berikutnya) | `tests/Feature/Booking/BookingRequestTest.php`, `tests/Unit/Booking/BookingStatusTest.php` |
| FR-03 Arsitek menerima pesanan (penawaran) | Selesai | `tests/Feature/Booking/BookingResponseTest.php`, `BookingApiTest.php` |
| FR-04 Arsitek menolak pesanan + alasan | Selesai | `tests/Feature/Booking/BookingResponseTest.php`, `BookingApiTest.php` |
| FR-10 Ringkasan status pesanan, DP, progres, pelunasan | Selesai (stepper tahapan, ringkasan pembayaran dan progres, API detail lengkap, daftar admin Pemesanan, kelayakan ulasan) | `tests/Feature/Booking/BookingSummaryTest.php`, `AdminBookingTest.php`, `BookingReviewEligibilityTest.php` |

## Keputusan terkait

K-02 (skema pembayaran), K-05 (dasar harga pesanan). Lihat `docs/decisions.md`.
