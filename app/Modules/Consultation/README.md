# Modul Consultation

- **Pemilik:** Sandro Dellino (NIM 707012400005); dikerjakan Samuel atas dasar K-12
- **Namespace:** `App\Modules\Consultation` · **View:** `consultation::` · **Provider:** `ConsultationServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf`
- **Rencana:** `docs/plans/2026-12-04-iterasi5-konsultasi-ulasan.md` (iterasi 5). Seluruh FR modul ini selesai: skema, Tanya Singkat, pengajuan/pembatalan konsultasi berbayar, "Konsultasi Saya", kotak masuk arsitek, halaman admin, percakapan chat, tombol di profil arsitek, dan seeder demo. Keputusan ada di K-15 (`docs/decisions.md`).

## Rute

| Nama | Method & URI | Middleware | Keterangan |
|---|---|---|---|
| `consultation.quick.create` | GET `/tanya-singkat` (`?arsitek={id}`) | `auth`, `role:client` | Form Tanya Singkat + sisa kuota; arsitek harus publik (404) |
| `consultation.quick.store` | POST `/tanya-singkat` | `auth`, `role:client` | Kirim pertanyaan; dijawab sistem |
| `consultation.client.index` | GET `/konsultasi` (`?status=open\|closed\|all`) | `auth`, `role:client` | "Konsultasi Saya": tab Berjalan (bawaan)/Selesai/Semua; filter tidak dikenal dialihkan ke rute tanpa query |
| `consultation.client.create` | GET `/konsultasi/ajukan/{architect}` | `auth`, `role:client` | Form pengajuan konsultasi berbayar; arsitek harus publik (404) |
| `consultation.client.store` | POST `/konsultasi/ajukan/{architect}` | `auth`, `role:client` | Kirim pengajuan (`service_id`, `topic`, `message`) |
| `consultation.client.cancel` | POST `/konsultasi/{consultation}/batalkan` | `auth`, `role:client` + `ConsultationPolicy::cancel` | Batalkan saat `requested`/`awaiting_payment` |
| `consultation.client.complete` | POST `/konsultasi/{consultation}/selesaikan` | `auth`, `role:client` + `ConsultationPolicy::complete` | Klien menandai konsultasi `active` selesai (P-06); event `ConsultationCompleted` |
| `consultation.show` | GET `/konsultasi/{consultation}` (`?before={id}`) | `auth`, `role:client,architect` + `ConsultationPolicy::view` | Percakapan (bubble chat) di layout publik (klien) atau arsitek; membuka halaman menandai terbaca; parameter salah dialihkan ke rute tanpa query |
| `consultation.messages.index` | GET `/konsultasi/{consultation}/pesan` (`?after=\|before=`) | idem | JSON polling `{data, meta{status, accepts_messages, last_id}}`; menandai terbaca |
| `consultation.messages.store` | POST `/konsultasi/{consultation}/pesan` | idem | Kirim pesan (`body`); redirect ke `consultation.show#pesan-terakhir`; galat 422/form bila bukan `active` |
| `consultation.architect.index` | GET `/arsitek/konsultasi` (`?status=requested\|awaiting_payment\|active\|closed\|all`) | `auth`, `role:architect` | Permintaan Konsultasi: tab Menunggu tanggapan (bawaan) dan lainnya; filter tidak dikenal dialihkan ke rute tanpa query |
| `consultation.architect.accept` | POST `/arsitek/konsultasi/{consultation}/terima` | `auth`, `role:architect` + `ConsultationPolicy::respond` | Terima pengajuan |
| `consultation.architect.reject` | POST `/arsitek/konsultasi/{consultation}/tolak` | `auth`, `role:architect` + `ConsultationPolicy::respond` | Tolak dengan `reason` |
| `consultation.admin.index` | GET `/admin/konsultasi` (`?status={status}\|all&search=`) | `auth`, `role:admin` | Metadata konsultasi berbayar (tanpa isi pesan); tab bawaan Menunggu pembayaran; cari nama klien/arsitek; filter tidak dikenal dialihkan ke rute tanpa query |
| `consultation.admin.mark-paid` | POST `/admin/konsultasi/{consultation}/tandai-dibayar` | `auth`, `role:admin` | **Sementara** (hapus saat Payment rilis): memanggil `ConsultationBilling::markPaid`; tombol hanya muncul bila `require_payment` true dan status `awaiting_payment` |

API (`auth.token`), prefiks `/api/v1/consultation`; `role:client` kecuali dicatat lain:

| Method & URI | Keterangan |
|---|---|
| GET `quick-questions/quota` | `{limit, used, remaining, renews_at}` |
| POST `quick-questions` | `topic`, `question`, `architect_id?` → 201 `ConsultationResource` + `messages`; 422 bila kuota habis |
| GET `consultations` | `role:client,architect`. Klien: konsultasi miliknya, terpaginasi; `?status=open\|closed\|all` (bawaan `open`; nilai lain 422). Arsitek: kotak masuk jenis `paid`; `?status=requested\|awaiting_payment\|active\|closed\|all` (bawaan `requested`) |
| POST `consultations/{id}/accept` (`role:architect`) | 200 "Pengajuan diterima."; 422 `status`; 403 bila bukan arsitek pemilik atau bukan jenis berbayar |
| POST `consultations/{id}/reject` (`role:architect`) | `reason` → 200 "Pengajuan ditolak."; 422 `reason`/`status` |
| POST `consultations` | `service_id`, `topic`, `message` → 201; arsitek diambil dari paket; 422 `service_id` bila paket tidak ada/nonaktif/bukan paket konsultasi/arsitek tidak publik atau masih ada konsultasi berjalan |
| POST `consultations/{id}/cancel` | 200 "Konsultasi dibatalkan."; 422 `status` bila tidak bisa dibatalkan; 403 bila bukan milik klien |
| GET `consultations/{id}` (`role:client,architect`) | Peserta saja (403 selain itu): `ConsultationResource` + pesan terakhir (`messages_page_size`, urut naik, `is_mine`); menandai terbaca |
| GET `consultations/{id}/messages?after=\|before=` (`role:client,architect`) | `{data, meta{status, accepts_messages, last_id}}`; `after` = pesan lebih baru, `before` = halaman lebih lama; parameter bukan angka 422; menandai terbaca |
| POST `consultations/{id}/messages` (`role:client,architect`) | `body` → 201 `ConsultationMessageResource`; 422 `body` bila kosong, terlalu panjang, atau konsultasi bukan `active`; 403 bila bukan peserta |
| POST `consultations/{id}/complete` | 200 "Konsultasi diselesaikan."; 422 `status` bila bukan `active`; 403 bila bukan klien pemilik |
| GET `admin/consultations` (`role:admin`) | Metadata konsultasi berbayar terpaginasi (tanpa `messages`); `?status=`/`all` (bawaan `awaiting_payment`), `?search=` |
| POST `admin/consultations/{id}/mark-paid` (`role:admin`) | **Sementara.** 200 "Pembayaran DP ditandai."; 422 `status` |

## Untuk Payment (Azra): kaitan pembayaran (P-05, P-06)

- **Kontrak:** `App\Modules\Consultation\Contracts\ConsultationBilling` (singleton, diikat ke `ConsultationBillingService`).
  - `findAwaitingPayment(int $id): ?Consultation` mengembalikan konsultasi berbayar berstatus `awaiting_payment`, selain itu `null`.
  - `markPaid(int $id): Consultation` mengubah `awaiting_payment` menjadi `active` (`paid_at`, `started_at`, pesan sistem "Pembayaran DP terverifikasi. Percakapan dibuka."), dalam transaksi dengan `lockForUpdate`. Selain `awaiting_payment` melempar `ValidationException` pada key `status`. Tidak men-dispatch event; pemicunya adalah `PaymentVerified` milik Payment.
  - `findPaid(int $id): ?Consultation` mengembalikan konsultasi berbayar berstatus apa pun (tanya singkat menghasilkan `null`); dipakai `PayableResolver::forConsultation`.
  - `billableForClient(User $client): Collection` mengembalikan konsultasi berbayar klien berstatus `awaiting_payment` atau `completed` (urut id) dengan `architectProfile.user` untuk daftar tagihan klien.
- **Dasar tagihan:** `consultations.price` (salinan harga paket saat diajukan) dan `Consultation::downPayment()` mendelegasikan ke `Payment\Support\PaymentSplit::downPayment()` (250000 menjadi 125000; 250001 juga 125000). Persen DP satu sumber: `teman_arsitek.payment.down_payment_percent`; konstanta persen DP lama sudah dihapus.
- **P-05:** setelah arsitek menerima dan `consultation.require_payment` true, status `awaiting_payment`; Payment memanggil `markPaid` saat DP terverifikasi. Bila `require_payment` false, konsultasi langsung `active`.
- **P-06:** klien menutup konsultasi aktif menjadi `completed` dengan event `ConsultationCompleted` (pemicu pelunasan). Chat tidak dikunci menunggu pelunasan; setelah `completed` percakapan hanya-baca.
- **Sementara, harus dihapus saat Payment rilis:** rute web `consultation.admin.mark-paid`, rute API `admin/consultations/{id}/mark-paid`, tombol "Tandai DP diterima (sementara)" dan catatannya di `resources/views/admin/index.blade.php`, serta method `markPaid` pada kedua controller admin. Halaman daftar admin (metadata saja, P-10) tetap dipakai.
- **Shared:** menu "Konsultasi" ditambahkan ke `$teamMenu` pada `Shared/resources/views/partials/admin-sidebar.blade.php` (perubahan minimal satu baris, butuh persetujuan ketiga pemilik).

## Kotak masuk arsitek: terima dan tolak (FR-13)

- `ConsultationResponseService::accept` (transaksi + `lockForUpdate`): hanya `requested`, selain itu galat `status` "Pengajuan ini sudah ditanggapi atau dibatalkan." Bila `consultation.require_payment` true menjadi `awaiting_payment` dengan pesan sistem berisi DP (`Consultation::downPayment()`); bila false menjadi `active` dengan `started_at`. Mengisi `responded_at`, `last_message_at`, lalu `ConsultationAnswered`.
- `reject`: `requested` → `rejected` dengan `rejection_reason` (wajib, maksimal `reason_max_length`) dan pesan sistem "Arsitek menolak pengajuan: {alasan}".
- Otorisasi `ConsultationPolicy::respond`: arsitek pemilik dan jenis `paid` (Tanya Singkat 403).
- Daftar memakai `ConsultationService::paginateForArchitect` (hanya `paid`, `withUnreadFor`, `with(client, firstMessage)`) dan `countForArchitect` (satu query GROUP BY).

## Percakapan (bubble chat, FR-13; P-07 s.d. P-09)

- `ChatService`: `send` (transaksi + `lockForUpdate`; hanya `active`, selain itu galat `body` "Percakapan belum dibuka atau sudah ditutup."; peran dari `viewerRole()`; menaikkan penanda baca pengirim), `latest`/`hasOlder`/`after`/`window` (halaman `messages_page_size`, urut naik, `with('sender')`), `markRead` (query update tanpa mengubah `updated_at`). `ConsultationService::complete` menutup konsultasi (hanya `active`).
- `ConsultationPolicy`: `view` = peserta (klien pemilik atau arsitek pemilik jenis `paid`); `sendMessage` = peserta (status non-aktif ditolak service sebagai galat form, bukan 403); `complete` = klien pemilik. Admin dan pihak lain 403.
- Kirim pesan = form POST biasa (berfungsi tanpa JS). Pembaruan lewat polling `public/js/consultation-chat.js` (dimuat hanya di halaman chat) setiap `poll_interval_seconds` ke `consultation.messages.index?after={id}`; berhenti saat tab tersembunyi; isi pesan disisipkan lewat `textContent`; bila status berubah tampil "Status konsultasi berubah. Muat ulang halaman." Gaya gelembung di `public/style/consultation-chat.css` (milik modul, hanya token `var(--...)`).
- Tautan "Beri ulasan" muncul untuk klien pada konsultasi `completed` dan menuju `engagement.reviews.edit` dengan id profil arsitek (Engagement); guard `Route::has` dipertahankan.
- **Kelayakan ulasan (P-13):** `Consultation\Support\CompletedConsultationReviewCheck` mengimplementasikan `Engagement\Contracts\ReviewEligibilityCheck` (ada konsultasi `paid` berstatus `completed` antara klien dan arsitek itu) dan didaftarkan lewat `$this->app->tag(..., ReviewEligibilityCheck::TAG)` di `ConsultationServiceProvider::register()`.

## Konsultasi berbayar: pengajuan dan pembatalan (FR-10)

- `ConsultationService::request` memeriksa arsitek `isPubliclyVisible()` (selain itu 404), paket milik arsitek itu, bertipe konsultasi, dan aktif; menolak bila klien masih punya konsultasi terbuka dengan arsitek yang sama (dicek dalam transaksi dengan `lockForUpdate` baris `users` klien). Membuat konsultasi `paid`/`requested` dengan salinan `package_name` dan `price` (= `price_min` paket), pesan pertama klien, dan penanda baca klien; lalu mengirim `ConsultationRequested`.
- `ConsultationService::requestByPackage` dipakai API: arsitek diambil dari paket, sehingga setiap paket yang tidak bisa dipakai (termasuk milik arsitek tidak publik) menjadi galat 422 `service_id`; rute web memakai 404 untuk arsitek tidak publik.
- `cancel` (dengan `lockForUpdate`): hanya `requested`/`awaiting_payment` → `cancelled`, mengisi `cancelled_at`, menambah pesan sistem "Konsultasi dibatalkan oleh klien."
- "Konsultasi Saya" memakai `paginateForClient` (semua jenis, `withUnreadFor`, urut `last_message_at` desc) dan `countsForClient` untuk jumlah pada tab; Tanya Singkat ada di tab Selesai.
- Setelah pengajuan terkirim web mengalihkan ke `consultation.show`; tombol "Buka" pada baris konsultasi membuka percakapan.

## Tanya Singkat (P-01 s.d. P-03)

- Klien memilih topik (`QuickTopic`) dan menulis pertanyaan; `QuickQuestionService::ask` langsung membuat konsultasi `quick`/`answered` dengan 2 pesan (pertanyaan klien + jawaban `system` dari `config('teman_arsitek.consultation.quick_answers')`).
- Bila `architect_id` diberikan (arsitek publik) dan arsitek punya paket konsultasi aktif, jawaban ditambah ajakan konsultasi berbayar dengan harga termurah.
- Kuota 5 pertanyaan per klien per 30 hari bergulir (`quick_limit`, `quick_period_days`); `QuickQuota` menyimpan `limit`, `used`, `remaining`, `renewsAt`. Pemeriksaan dilakukan dalam transaksi dengan `lockForUpdate` pada baris `users` klien.
- Setelah kirim, web mengalihkan ke `consultation.show` (percakapan dengan jawaban sistem; bila arsitek tujuan punya paket konsultasi aktif tampil tombol "Ajukan konsultasi berbayar").

## Slot profil arsitek (P-18)

`ConsultationServiceProvider::boot()` mendaftarkan view `consultation::slots.profile-actions` pada slot `PublicProfileSlots::PROFIL_AKSI` dan meminta relasi `activeServices` dimuat (tanpa N+1). View menampilkan "Ajukan Konsultasi" + "mulai {Rupiah}" (paket konsultasi aktif termurah; hanya bila ada paket) ke `consultation.client.create`, dan "Tanya Singkat (gratis)" ke `consultation.quick.create?arsitek={id}`. Urutan: pratinjau (`architect.public.preview`) tombol nonaktif; tamu tautan (middleware `auth` mengarahkan ke login lalu kembali); klien tombol aktif; peran lain teks "Fitur ini untuk akun klien.".

## Tabel milik modul

### `consultations`

| Kolom | Keterangan |
|---|---|
| `id` | |
| `type` | enum `quick` (Tanya Singkat) / `paid` (berbayar) |
| `status` | enum 7 nilai: `requested`, `awaiting_payment`, `active`, `completed`, `rejected`, `cancelled`, `answered` |
| `client_id` | FK `users` (`cascadeOnDelete`) |
| `architect_id` | FK `architect_profiles`, nullable (`cascadeOnDelete`); kosong untuk Tanya Singkat tanpa arsitek |
| `service_id` | FK `services`, nullable (`nullOnDelete`) |
| `package_name`, `price` | salinan nama dan harga paket saat diajukan (P-04) |
| `topic` | string(150) |
| `quick_topic` | string(30) nullable, nilai `QuickTopic` |
| `rejection_reason` | text nullable |
| `responded_at`, `paid_at`, `started_at`, `completed_at`, `cancelled_at`, `last_message_at` | timestamp nullable |
| `client_last_read_message_id`, `architect_last_read_message_id` | penanda baca, bawaan 0 (P-09) |

Indeks: `(client_id, type, created_at)`, `(architect_id, status)`, `(status, updated_at)`.

### `consultation_messages`

`id`, `consultation_id` (FK, `cascadeOnDelete`), `sender_id` (FK `users`, nullable, `nullOnDelete`; kosong untuk pesan sistem), `sender_role` (`client`/`architect`/`system`), `body` (text), timestamps; indeks `(consultation_id, id)`.

## Enum

`ConsultationType` (`quick`, `paid`), `ConsultationStatus` (7 status; `isOpen()`, `acceptsMessages()`, `openStatuses()`), `MessageSenderRole`, `QuickTopic` (6 topik Tanya Singkat). Semua punya `label()`; status punya `badgeVariant()`.

## Aturan data

- **P-04 salinan harga:** `package_name` dan `price` disalin dari paket konsultasi (`ServicePackage::name`, `price_min`) saat diajukan. Paket boleh diubah atau dihapus kemudian (`service_id` menjadi null) tanpa mengubah dasar tagihan. `Consultation::downPayment()` mendelegasikan ke `PaymentSplit::downPayment()` yang memakai `payment.down_payment_percent`. Jawaban Tanya Singkat `process` dan `payment` memakai token `:dp` dan `:settlement` yang diganti `QuickQuestionService` dari config yang sama.
- **P-09 kolom baca:** belum-dibaca dihitung dari `*_last_read_message_id`: jumlah pesan dengan `sender_role` berbeda dari peran penonton (pesan `system` dihitung sebagai pihak lain) dan `id` lebih besar dari penanda. Pakai scope `withUnreadFor($user)` (atribut `unread_count`).
- Model `Consultation` tidak memakai mass assignment (`$fillable = []`); service mengisi kolom lewat `forceFill`. `ConsultationMessage` hanya `body` yang boleh di-fill.
- `isParticipant()`/`viewerRole()`: klien = pemilik; arsitek = pemilik profil, hanya untuk jenis `paid`. Admin dan pihak lain bukan peserta.

## Event

`ConsultationRequested` (dikirim `ConsultationService::request` setelah commit; konstruktor `Consultation $consultation`); `ConsultationAnswered` (dikirim `ConsultationResponseService::accept/reject` setelah commit; konstruktor `Consultation $consultation`, status pada model membedakan terima (`awaiting_payment`/`active`) dan tolak (`rejected`)); `ConsultationCompleted` (P-06; dikirim `ConsultationService::complete` setelah commit; konstruktor `Consultation $consultation`; pemicu pelunasan untuk Payment; usulan masuk CLAUDE.md §3.6 lewat PR tiga pemilik).

## Seeder demo

`ConsultationDemoSeeder` (`database/seeders/`, dipanggil `DatabaseSeeder` setelah `PortfolioSeeder`) memakai akun `AuthSeeder` dan paket `CatalogDemoSeeder`; tidak membuat akun baru. Dilewati bila `klien@` sudah punya konsultasi (aman diulang, data manual tidak ditimpa). Tiap konsultasi dan pesannya dibuat dalam satu transaksi lewat `forceFill` (kolom relasi bukan mass assignment, C10).

| Klien | Arsitek | Topik | Status | Pesan |
|---|---|---|---|---|
| `klien@` | `arsitek@` | Renovasi dapur rumah tipe 45 | `completed` | 6 (diakhiri pesan sistem) |
| `klien@` | `arsitek1@` | Rumah tumbuh di lahan 6 x 15 m | `active` | 4; pesan terakhir arsitek belum dibaca klien ("1 baru") |
| `klien@` | `arsitek@` | Desain fasad rumah dua lantai | `requested` | 1 |
| `klien1@` | `arsitek@` | Konsultasi tata letak kos-kosan | `awaiting_payment` | 2 (tombol "Tandai DP diterima" di `/admin/konsultasi`) |
| `klien2@` | `arsitek1@` | Rumah di Lembang | `rejected` ("Jadwal saya penuh bulan ini.") | 2 |
| `klien3@` | `arsitek@` | Perluasan kamar tidur | `completed` | 3 |
| `klien4@` | `arsitek1@` | Desain carport | `completed` | 3 |
| `klien@` | `arsitek@` | Tanya Singkat biaya | `answered` | 2 |
| `klien@` | - | Tanya Singkat perizinan | `answered` | 2 |

Dua Tanya Singkat dibuat lewat `QuickQuestionService::ask`, jadi memakai kuota `klien@` (5 per 30 hari).

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-10 Klien mengajukan konsultasi | Selesai (pengajuan, pembatalan, Konsultasi Saya) | `tests/Feature/Consultation/ConsultationRequestTest.php`, `ConsultationApiTest.php`, `ConsultationSchemaTest.php`, `tests/Feature/Shared/PublicLayoutTest.php`, `tests/Unit/Consultation/ConsultationEnumsTest.php` |
| K-01 Tanya Singkat gratis (jawaban template + kuota) | Selesai | `tests/Feature/Consultation/QuickQuestionServiceTest.php`, `QuickQuestionWebTest.php`, `QuickQuestionApiTest.php` |
| FR-13 Arsitek menanggapi + ubah status (kotak masuk, terima/tolak) | Selesai | `tests/Feature/Consultation/ArchitectInboxTest.php`, `ConsultationApiTest.php` |
| K-02 Kaitan pembayaran: kontrak `ConsultationBilling` + tombol DP sementara admin | Selesai (menunggu tinjauan Azra) | `tests/Feature/Consultation/ConsultationBillingTest.php`, `AdminConsultationTest.php` |
| FR-13 Percakapan (bubble chat, polling, belum-dibaca, selesaikan) | Selesai | `tests/Feature/Consultation/ChatServiceTest.php`, `ChatWebTest.php`, `ChatApiTest.php` |
| FR-10 Tombol "Ajukan Konsultasi" dan "Tanya Singkat" di profil arsitek (slot `profil-aksi`) | Selesai | `tests/Feature/Consultation/ProfileActionsSlotTest.php`, `tests/Feature/Architect/PublicProfileSlotsTest.php` |

## Keputusan terkait

K-01 (konsultasi), K-02 (pembayaran), K-15 (iterasi 5, P-01 sampai P-10, P-13, P-17, P-18). Lihat `docs/decisions.md`.
