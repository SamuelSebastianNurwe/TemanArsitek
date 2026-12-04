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

`BookingCreated` (ada), `BookingAccepted`, `BookingRejected`, `BookingCompleted` (belum dibuat).

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-01 Klien mengirim pesanan | Selesai | `tests/Feature/Booking/BookingRequestTest.php`, `BookingApiTest.php`, `OrderButtonTest.php` |
| FR-02 Status pesanan | Selesai (klien memantau status; aksi arsitek di task berikutnya) | `tests/Feature/Booking/BookingRequestTest.php`, `tests/Unit/Booking/BookingStatusTest.php` |
| FR-03 Arsitek menerima pesanan | Belum | - |
| FR-04 Arsitek menolak pesanan + alasan | Belum | - |
| FR-10 Ringkasan status pesanan, DP, progres, pelunasan | Belum | - |

## Keputusan terkait

K-02 (skema pembayaran), K-05 (dasar harga pesanan). Lihat `docs/decisions.md`.
