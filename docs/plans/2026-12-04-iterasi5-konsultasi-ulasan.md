# Iterasi 5 — Konsultasi, Favorit, dan Ulasan (Sandro) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyelesaikan FR Sandro bagian interaksi: Tanya Singkat gratis yang dijawab sistem dari template dengan batas pemakaian (K-01), pengajuan konsultasi berbayar + tanggapan arsitek + status (FR-10, FR-13), bubble chat klien–arsitek (FR-13, UC-04, UC-06), favorit desain dan arsitek (FR-09), ulasan & peringkat arsitek (FR-11), dan moderasi ulasan oleh admin (FR-14 bagian ulasan), dengan kaitan yang jelas untuk modul `Payment` milik Azra (K-02) di iterasi berikutnya.

**Architecture:** Modul `Consultation` memiliki `consultations` (dua jenis: `quick` = Tanya Singkat, `paid` = konsultasi berbayar) dan `consultation_messages`, seluruh aturan status di `Services/`, event `ConsultationRequested`/`ConsultationAnswered`/`ConsultationCompleted`, dan kontrak `ConsultationBilling` yang akan dipanggil `Payment`. Modul `Engagement` memiliki `favorites` dan `reviews`; kelayakan ulasan ditentukan lewat kontrak bertag `ReviewEligibilityCheck` yang diisi `Consultation` sekarang dan `Booking` nanti. Profil publik arsitek diisi lewat `PublicProfileSlots` (slot `profil-aksi`, `ulasan`, slot baru `kartu-rating`, dan perluasan `extendCardQuery()`); perubahan `Architect`/`Shared` dibatasi pada kontrak slot, relasi, menu, dan ikon.

**Tech Stack:** Laravel 12.41, PHP 8.2, Blade + `public/style/panel.css` + `public/style/public.css`, JavaScript vanilla (tanpa dependensi baru) untuk polling chat, PHPUnit 11, Pint, MySQL lokal (`teman_arsitek_samuel`), SQLite `:memory:` untuk test. GD tidak terpasang.

**Spec:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf` (Tabel 3.4 FR-09, FR-10, FR-11, FR-13, FR-14; Tabel 3.10 UC-04 + A1/A2; Tabel 3.12 UC-06 + A1; BPMN to-be §3.2.3 "menyimpan favorit dan mengirim permintaan konsultasi"; Gambar 3.12 tombol "Ajukan Konsultasi" + "Simpan ke Favorit" + tab Ulasan; Gambar 3.13 menu "Permintaan Masuk"; §3.3.3.3 moderasi ulasan) · TA Azra Bab IV (Tanya Singkat "batasan pertanyaan dan jawaban otomatis", konsultasi berbayar per layanan) · `docs/decisions.md` K-01, K-02, K-05, K-11, K-12, K-14 · `docs/plans/2026-12-03-iterasi4-katalog-pencarian.md` (antarmuka Catalog/Search yang dipakai) · `docs/plans/2026-12-03-iterasi3-portofolio-profil-publik-admin.md` (pola Portfolio, `PublicProfileSlots`).

---

## Keputusan perencana

Dicatat di sini dan, pada Task 12, di `docs/decisions.md` sebagai **K-15** (status: Menunggu persetujuan Sandro; P-05/P-06 juga Azra; dikerjakan Samuel atas dasar K-12). Menjawab K-01 "Belum ditentukan" 1–2 dan K-02 "Belum ditentukan" 1.

| # | Keputusan | Alasan |
|---|---|---|
| P-01 | **Tanya Singkat** = klien memilih **topik** (`QuickTopic`, 6 nilai) + menulis pertanyaan; sistem langsung menjawab dengan template topik itu (tanpa pencocokan kata kunci). Disimpan sebagai `consultations.type = quick`, status `answered`, berisi 2 pesan (pertanyaan klien + jawaban `system`). Arsitek opsional (`architect_id` nullable, diisi bila dibuka dari profil); bila arsitek punya paket konsultasi aktif, jawaban ditambah ajakan konsultasi berbayar dengan harganya. Tanya Singkat **tidak** masuk kotak masuk arsitek dan tidak bisa dibalas. | K-01 (dijawab sistem); jawaban deterministik dan bisa diuji; satu tabel untuk riwayat "Konsultasi Saya". |
| P-02 | Template jawaban disimpan di `config/teman_arsitek.php` (`consultation.quick_answers`), bukan tabel. Pengelolaan template oleh admin **ditunda** (butuh tabel baru yang harus didaftarkan di CLAUDE.md §3a lewat PR tiga pemilik). | K-01.2; YAGNI; tidak menambah tabel. |
| P-03 | Batas Tanya Singkat: **5 pertanyaan per klien per 30 hari bergulir** (`consultation.quick_limit`, `consultation.quick_period_days`), dihitung dari `consultations` jenis `quick` milik klien. Sisa kuota selalu ditampilkan. | K-01.1; per klien (bukan per arsitek) karena penjawabnya sistem. |
| P-04 | Konsultasi berbayar memakai paket `services` bertipe `consultation` yang aktif milik arsitek `publiclyVisible()` (K-05). Nama paket dan harga **disalin** ke `consultations.package_name`/`price` saat diajukan (`service_id` `nullOnDelete`), karena paket boleh diubah/dihapus (K-14 P-18). Satu klien hanya boleh punya **satu konsultasi terbuka** (`requested`/`awaiting_payment`/`active`) per arsitek. | Dasar tagihan DP tidak berubah setelah diajukan; mencegah pengajuan ganda. |
| P-05 | Alur status berbayar: `requested` → (arsitek) `rejected` dengan alasan **atau** diterima → `awaiting_payment` (jika `consultation.require_payment = true`, bawaan) / langsung `active` (jika `false`) → `active` → `completed`. Klien boleh membatalkan saat `requested`/`awaiting_payment` → `cancelled`. Kaitan `Payment`: kontrak `Consultation\Contracts\ConsultationBilling` (`findAwaitingPayment`, `markPaid`); listener `PaymentVerified` milik Azra (atau listener di `Consultation` setelah event itu ada) memanggil `markPaid`. **Sementara** `Payment` belum ada, admin punya tombol "Tandai DP diterima (sementara)" di `/admin/konsultasi` yang memanggil `markPaid` yang sama; tombol dan rutenya dihapus saat `Payment` dirilis. | K-01 (chat dibuka setelah pembayaran), K-02 (DP saat memesan sesi); demo tetap bisa berjalan ujung ke ujung; test mencakup kedua nilai flag. |
| P-06 | Hanya **klien** yang menutup konsultasi aktif ("Selesaikan konsultasi") → `completed` + event baru `ConsultationCompleted` (pemicu pelunasan untuk `Payment`). Chat **tidak** dikunci menunggu pelunasan; setelah `completed` percakapan hanya-baca. Konsultasi `active` tidak bisa dibatalkan (sengketa = alur Azra nanti). Event baru diusulkan masuk CLAUDE.md §3.6 lewat PR tiga pemilik (CLAUDE.md tidak diubah di iterasi ini). | K-02 (pelunasan ditahan sampai klien mengonfirmasi); menjawab K-02 "Belum ditentukan" 1. |
| P-07 | Pesan hanya bisa dikirim saat `active`. Pesan pengajuan klien disimpan sebagai pesan pertama (dibaca arsitek sebelum menerima). Status lain = hanya-baca dengan keterangan. | UC-04/UC-06; percakapan berbayar baru dibuka setelah DP. |
| P-08 | Chat: kirim pesan = form POST biasa (berfungsi tanpa JS) lalu kembali ke `#pesan-terakhir`; pembaruan = **polling** JS vanilla `public/js/consultation-chat.js` setiap `consultation.poll_interval_seconds` (10) ke rute web JSON `consultation.messages.index?after={id}` (sesi web, bukan API). Halaman menampilkan `consultation.messages_page_size` (50) pesan terakhir; pesan lebih lama lewat tautan "Muat pesan sebelumnya" (`?before={id}`). Tanpa websocket/dependensi baru. | Ruang lingkup; NFR keamanan (isi pesan disisipkan sebagai `textContent`). |
| P-09 | Belum-dibaca: kolom `client_last_read_message_id` dan `architect_last_read_message_id` (bawaan 0). Membuka chat atau polling menandai terbaca s.d. pesan terbaru. Jumlah belum-dibaca = pesan pihak lain (termasuk `system`) dengan `id` lebih besar. | Lebih tepat daripada stempel waktu (beberapa pesan dalam satu detik). |
| P-10 | Halaman admin `/admin/konsultasi` hanya menampilkan **metadata** (klien, arsitek, paket, harga, status, waktu), tidak menampilkan isi pesan. | Privasi percakapan. |
| P-11 | Favorit (FR-09) untuk **desain** dan **arsitek** (Gambar 3.12 "Simpan ke Favorit" di profil). Tabel `favorites` memakai dua FK nullable (`design_id`, `architect_id`, tepat satu terisi) — bukan polymorphic — agar `cascadeOnDelete` membersihkan favorit. Tambah = POST, hapus = DELETE, keduanya idempoten. Hanya klien; hanya target yang publik. Tombol favorit ada di detail desain dan profil arsitek, **tidak** di kartu daftar (menghindari N+1). Favorit yang targetnya tidak lagi publik tidak ditampilkan; jumlahnya disebut di halaman. | TA FR-09 + wireframe; integritas FK. |
| P-12 | Tombol favorit di halaman detail desain (milik `Catalog`) ditambahkan langsung lewat `@include('engagement::partials.favorite-button', ...)` karena `Catalog` dan `Engagement` sama-sama milik Sandro. | Tanpa membuat kontrak slot desain baru (YAGNI). |
| P-13 | Ulasan (FR-11) ditujukan ke **arsitek**; satu ulasan per klien per arsitek (unik), boleh diubah, tidak bisa dihapus klien. Kelayakan: klien punya konsultasi berbayar `completed` dengan arsitek itu — lewat kontrak bertag `Engagement\Contracts\ReviewEligibilityCheck` yang diimplementasikan `Consultation`; `Booking` cukup mendaftarkan implementasinya sendiri nanti. Rating bilangan bulat 1–5 + komentar wajib 10–1000 karakter. Arsitek **tidak** bisa membalas (tidak ada di TA). | TA FR-11; perluasan tanpa mengubah `Engagement`. |
| P-14 | Moderasi (FR-14): admin menyembunyikan ulasan dengan alasan / memulihkannya. Ulasan tersembunyi tidak ikut daftar publik dan rata-rata; penulisnya melihat alasan. Mengubah ulasan tersembunyi tidak memulihkannya. | Pola moderasi desain (K-14 P-01). |
| P-15 | Nama pengulas di publik disingkat: kata pertama + inisial kata terakhir ("Budi S."); satu kata tetap utuh. | Privasi klien. |
| P-16 | Rata-rata rating di kartu arsitek (daftar `/arsitek` dan tab Arsitek di `/cari`) lewat perluasan kontrak `PublicProfileSlots::extendCardQuery()` (`withAvg`/`withCount` pada `cardQuery()`) + slot baru `kartu-rating`; di profil lewat view composer slot `ulasan` (satu query ringkasan). Kartu desain tidak menampilkan rating; filter/urut berdasarkan rating tidak dibuat (K-03). | Tanpa N+1 dan tanpa kolom denormalisasi di tabel milik Samuel. |
| P-17 | Klien tidak punya panel; halaman klien ("Konsultasi Saya", "Favorit Saya", form konsultasi/ulasan) memakai `shared::layouts.public`, dan topbar publik mendapat menu klien (perubahan `Shared`). Arsitek: menu "Permintaan Konsultasi" di `layouts/architect`. Admin: "Konsultasi" dan "Moderasi Ulasan" di grup "Fitur tim lain". | Wireframe Gambar 3.13 ("Permintaan Masuk"); konsisten dengan layout yang ada. |
| P-18 | Slot `profil-aksi`: `Consultation` mendaftarkan "Ajukan Konsultasi" (hanya jika arsitek punya paket konsultasi aktif) + "Tanya Singkat"; `Engagement` mendaftarkan tombol favorit. Tamu melihat tautan ke login; pengguna masuk yang bukan klien melihat teks "Fitur ini untuk akun klien."; pratinjau milik sendiri menampilkan tombol nonaktif. | Gambar 3.12; UC-04 A2. |
| P-19 | Timestamp migrasi `2026_12_04_1000xx` (sesudah `2026_12_03_3000xx` iterasi 4). Tidak ada tabel baru di luar daftar CLAUDE.md §3a. | §3a.3. |

## Global Constraints

- Kerjakan di branch `samuel`. Jangan membuat branch/worktree lain (CLAUDE.md §6).
- **Prasyarat:** iterasi 4 sudah selesai di branch ini (`ServicePackage`, `ServicePackageType`, `Design::publiclyVisible()`, `PublicDesignService::cardRelations()`, `PublicArchitectService::cardQuery()`, `PublicProfileSlots::eagerLoad()`, `Rupiah`, `<x-catalog::design-card>`, `$teamMenu` 4-tuple di sidebar admin). Periksa dengan `git log --oneline | grep "K-14"` sebelum Task 1; jika belum ada, berhenti dan laporkan.
- **Baseline test = hasil `php artisan test` saat mulai.** Catat angkanya di awal Task 1; setiap task: jumlah test ≥ task sebelumnya dan 0 gagal.
- **Jangan menjalankan `migrate`, `migrate:*`, `db:seed`, `db:wipe` terhadap MySQL.** Verifikasi skema hanya lewat `php artisan test` (SQLite `:memory:` + `RefreshDatabase`). Perintah DB dicantumkan untuk Samuel di Task 12.
- Migrasi baru (tidak mengedit yang ada), masing-masing dengan `down()` benar:
  - `app/Modules/Consultation/database/migrations/2026_12_04_100000_create_consultations_table.php`
  - `app/Modules/Consultation/database/migrations/2026_12_04_100001_create_consultation_messages_table.php`
  - `app/Modules/Engagement/database/migrations/2026_12_04_100002_create_favorites_table.php`
  - `app/Modules/Engagement/database/migrations/2026_12_04_100003_create_reviews_table.php`
- Tanpa dependensi composer/npm baru. `composer.json` psr-4: `App\\Modules\\Consultation\\Database\\Factories\\` → `app/Modules/Consultation/database/factories/`, `...\\Consultation\\Database\\Seeders\\` → `.../seeders/`, sama untuk `Engagement`.
- Kunci config baru di `config/teman_arsitek.php` (tanpa `env()`):
  ```php
  'consultation' => [
      'require_payment' => true,
      'quick_limit' => 5,
      'quick_period_days' => 30,
      'topic_max_length' => 150,
      'message_min_length' => 10,   // pertanyaan Tanya Singkat & pesan pengajuan
      'message_max_length' => 2000,
      'reason_max_length' => 1000,
      'messages_page_size' => 50,
      'poll_interval_seconds' => 10,
      'quick_answers' => [ /* teks persis di Task 2 */ ],
  ],
  'engagement' => [
      'review_min_length' => 10,
      'review_max_length' => 1000,
      'profile_reviews_limit' => 3,
      'favorites_per_page' => 12,
  ],
  ```
- Enum (semua punya `label()`; yang ber-badge punya `badgeVariant()` dengan varian `success|warning|danger|neutral|info`):
  - `App\Modules\Consultation\Enums\ConsultationType`: `Quick='quick'` "Tanya Singkat", `Paid='paid'` "Konsultasi berbayar".
  - `ConsultationStatus`: `Requested='requested'` "Menunggu tanggapan" `warning`; `AwaitingPayment='awaiting_payment'` "Menunggu pembayaran" `warning`; `Active='active'` "Berlangsung" `success`; `Completed='completed'` "Selesai" `neutral`; `Rejected='rejected'` "Ditolak" `danger`; `Cancelled='cancelled'` "Dibatalkan" `neutral`; `Answered='answered'` "Dijawab sistem" `info`. Method: `isOpen(): bool` (Requested, AwaitingPayment, Active), `acceptsMessages(): bool` (Active), `static openStatuses(): list<self>`.
  - `MessageSenderRole`: `Client='client'` "Klien", `Architect='architect'` "Arsitek", `System='system'` "Sistem Teman Arsitek".
  - `QuickTopic`: `Cost='cost'` "Perkiraan biaya jasa desain", `Duration='duration'` "Lama pengerjaan desain", `Permit='permit'` "Perizinan bangunan (PBG)", `Process='process'` "Alur kerja dengan arsitek", `Payment='payment'` "Cara pembayaran", `Other='other'` "Pertanyaan lain".
  - `App\Modules\Engagement\Enums\ReviewStatus`: `Published='published'` "Tampil" `success`, `Hidden='hidden'` "Disembunyikan admin" `danger`.
  - `FavoriteType` (parameter tab): `Designs='designs'` "Desain", `Architects='architects'` "Arsitek".
- Rute web baru (`->whereNumber()` untuk `{consultation}`, `{architectProfile}`, `{design}`, `{review}`):
  | Nama | Method & URI | Middleware |
  |---|---|---|
  | `consultation.quick.create` / `.store` | GET/POST `/tanya-singkat` (GET menerima `?arsitek={id}`) | `auth`, `role:client` |
  | `consultation.client.index` | GET `/konsultasi` | `auth`, `role:client` |
  | `consultation.client.create` / `.store` | GET/POST `/konsultasi/ajukan/{architectProfile}` | `auth`, `role:client` |
  | `consultation.client.cancel` | POST `/konsultasi/{consultation}/batalkan` | `auth`, `role:client` |
  | `consultation.client.complete` | POST `/konsultasi/{consultation}/selesaikan` | `auth`, `role:client` |
  | `consultation.show` | GET `/konsultasi/{consultation}` | `auth`, `role:client,architect` (+ policy peserta) |
  | `consultation.messages.index` (JSON polling) / `.store` | GET/POST `/konsultasi/{consultation}/pesan` | `auth`, `role:client,architect` |
  | `consultation.architect.index` | GET `/arsitek/konsultasi` | `auth`, `role:architect` |
  | `consultation.architect.accept` / `.reject` | POST `/arsitek/konsultasi/{consultation}/terima`, `/tolak` | `auth`, `role:architect` |
  | `consultation.admin.index` | GET `/admin/konsultasi` | `auth`, `role:admin` |
  | `consultation.admin.mark-paid` (sementara, P-05) | POST `/admin/konsultasi/{consultation}/tandai-dibayar` | `auth`, `role:admin` |
  | `engagement.favorites.index` | GET `/favorit` (`?type=designs|architects`) | `auth`, `role:client` |
  | `engagement.favorites.designs.store` / `.destroy` | POST/DELETE `/favorit/desain/{design}` | `auth`, `role:client` |
  | `engagement.favorites.architects.store` / `.destroy` | POST/DELETE `/favorit/arsitek/{architectProfile}` | `auth`, `role:client` |
  | `engagement.reviews.index` | GET `/arsitek/{architectProfile}/ulasan` | publik |
  | `engagement.reviews.edit` / `.save` | GET `/arsitek/{architectProfile}/ulasan/tulis`, PUT `/arsitek/{architectProfile}/ulasan` | `auth`, `role:client` |
  | `engagement.admin.reviews.index` | GET `/admin/ulasan` | `auth`, `role:admin` |
  | `engagement.admin.reviews.hide` / `.restore` | POST `/admin/ulasan/{review}/sembunyikan`, `/pulihkan` | `auth`, `role:admin` |
- Rute API baru (tanpa nama; berkas rute menulis `v1/<modul>`):
  - `auth.token` + `role:client`: GET `/api/v1/consultation/quick-questions/quota`, POST `/api/v1/consultation/quick-questions`, POST `/api/v1/consultation/consultations` (`service_id`, `topic`, `message`), POST `.../consultations/{consultation}/cancel`, POST `.../consultations/{consultation}/complete`; GET/POST `/api/v1/engagement/favorites` (GET `?type=`), POST/DELETE `/api/v1/engagement/favorites/designs/{design}`, POST/DELETE `/api/v1/engagement/favorites/architects/{architectProfile}`, PUT `/api/v1/engagement/reviews/architects/{architectProfile}`.
  - `auth.token` + `role:client,architect`: GET `/api/v1/consultation/consultations` (milik peran yang login; `?status=`), GET `.../consultations/{consultation}`, GET/POST `.../consultations/{consultation}/messages` (GET `?after=`/`?before=`).
  - `auth.token` + `role:architect`: POST `.../consultations/{consultation}/accept`, POST `.../consultations/{consultation}/reject` (`reason`).
  - `auth.token` + `role:admin`: GET `/api/v1/consultation/admin/consultations`, POST `/api/v1/consultation/admin/consultations/{consultation}/mark-paid`; GET `/api/v1/engagement/admin/reviews`, POST `.../admin/reviews/{review}/hide` (`reason`), POST `.../admin/reviews/{review}/restore`.
  - publik: GET `/api/v1/engagement/architects/{architectProfile}/reviews` (paginasi + `meta.summary`).
- Bentuk respons API: `{"message": ..., "data": ...}`; koleksi = `Resource::collection($paginator)->additional(['message' => 'OK'])`; buat = 201; 404 = `{"message": "Data tidak ditemukan."}` (handler yang ada). Pesan 403 kebijakan: `'Anda tidak memiliki akses ke fitur ini.'`.
- Visibilitas tidak pernah ditulis ulang: arsitek → `ArchitectProfile::publiclyVisible()`/`isPubliclyVisible()`; desain → `Design::publiclyVisible()`/`isPubliclyVisible()`.
- Semua operasi yang menulis lebih dari satu tabel (konsultasi + pesan, status + pesan sistem) di `DB::transaction`; perubahan status memakai `lockForUpdate()` dan memeriksa status saat ini (pola `DesignModerationService`). Event memakai `ShouldDispatchAfterCommit` (pola `PortfolioApproved`).
- Isi pesan/ulasan selalu di-escape (`{{ }}` di Blade, `textContent` di JS). Teks UI & galat Bahasa Indonesia; harga lewat `Catalog\Support\Rupiah`; tanggal `locale('id')->translatedFormat(...)`.
- Setiap task: `php artisan test` hijau, `./vendor/bin/pint --test` bersih, `php artisan view:cache && php artisan view:clear` bila menyentuh view, lalu commit. Pesan commit diawali tag modul dan diakhiri baris kosong + trailer:
  `git commit -m "[Consultation] ..." -m "Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"`
- DoD per FR (CLAUDE.md §5): feature test berhasil + validasi gagal + 401 (API) / redirect login (web) + 403; README modul (FR → Selesai + berkas test); baris black-box di `docs/testing/Consultation.md` (ID `KS-xx`) dan `docs/testing/Engagement.md` (ID `EG-xx`) dengan kolom `| ID | FR | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil aktual | Status |`; "Hasil aktual" = `Sesuai (otomatis: \`KelasTest::test_x\`)` + Status `Lulus`; cek peramban = `Menunggu cek manual`. Perubahan `Shared`/`Architect` → commit terpisah bertag `[Shared]`/`[Architect]` dan dicatat di deskripsi PR.

## Review Focus

- **Klik ganda / permintaan basi pada perubahan status** (terima dua kali, terima setelah klien membatalkan, tandai dibayar dua kali, selesaikan dua kali, kirim pengajuan dua kali): yang kedua ditolak dengan pesan Indonesia tanpa mengubah data, tanpa event ganda, bukan 500 → test di Task 3, Task 4, Task 5, Task 6.
- **Orang ketiga mengakses percakapan** (klien lain, arsitek lain, admin) lewat halaman, polling JSON, kirim pesan, dan API: 403; Tanya Singkat klien lain juga 403; tamu → login (web) / 401 (API) → test di Task 6.
- **Pesan di konsultasi yang tidak aktif** (requested, awaiting_payment, completed, rejected, cancelled, Tanya Singkat) dan isi pesan berbahaya (`<script>`, hanya spasi, > 2000 karakter): ditolak dengan pesan / di-escape, tidak tersimpan → test di Task 6.
- **Target yang berubah tidak publik** (arsitek dinonaktifkan atau desain disembunyikan setelah difavoritkan/diajukan konsultasi/diulas): favorit hilang dari daftar tanpa 500, pengajuan baru 404, ulasan arsitek nonaktif tidak tampil, rata-rata kartu tidak menghitung ulasan tersembunyi → test di Task 3, Task 8, Task 10.
- **Batas Tanya Singkat di tepi periode** (pertanyaan ke-5 diterima, ke-6 ditolak, kuota pulih setelah 30 hari, kuota tidak dipakai oleh validasi gagal): pesan "Kuota Tanya Singkat Anda habis…" dengan tanggal pulih → test di Task 2.

---

## Struktur berkas (ringkas)

```
app/Modules/Consultation/
  Enums/{ConsultationType,ConsultationStatus,MessageSenderRole,QuickTopic}.php         (T1)
  Models/{Consultation,ConsultationMessage}.php, Policies/ConsultationPolicy.php       (T1, T6)
  Services/{QuickQuestionService,ConsultationService,ConsultationResponseService,
            ConsultationBillingService,ChatService}.php                                 (T2–T6)
  Contracts/ConsultationBilling.php, Support/CompletedConsultationReviewCheck.php      (T5, T9)
  Events/{ConsultationRequested,ConsultationAnswered,ConsultationCompleted}.php        (T3, T4, T6)
  Http/{Requests,Controllers/Web,Controllers/Api,Resources}/...                         (T2–T7)
  resources/views/{quick,client,architect,admin,chat,slots}/...                         (T2–T7)
  database/{migrations,factories,seeders}/..., routes/{web,api}.php
public/js/consultation-chat.js                                                          (T6)
app/Modules/Engagement/
  Enums/{ReviewStatus,FavoriteType}.php, Models/{Favorite,Review}.php                  (T8, T9)
  Contracts/ReviewEligibilityCheck.php, Services/{FavoriteService,ReviewEligibility,
            ReviewService,ReviewModerationService}.php, Support/{RatingSummary,ReviewerName}.php (T8–T11)
  Http/..., resources/views/{favorites,reviews,admin,partials,slots}/...               (T8–T11)
  database/{migrations,factories,seeders}/..., routes/{web,api}.php
app/Modules/Architect/ (relasi reviews, extendCardQuery, slot kartu-rating, resource)   (T10)
app/Modules/Catalog/resources/views/public/design-show.blade.php (tombol favorit)       (T8)
app/Modules/Shared/ (menu klien publik, menu arsitek, sidebar admin, ikon chat/heart/star) (T3, T4, T5, T11)
docs/testing/{Consultation,Engagement}.md
```

---

### Task 1: [Consultation] Skema konsultasi dan pesan, enum, model, factory

**Files:**
- Create: migrasi `100000`, `100001`; `app/Modules/Consultation/Enums/{ConsultationType,ConsultationStatus,MessageSenderRole,QuickTopic}.php`; `app/Modules/Consultation/Models/{Consultation,ConsultationMessage}.php`; `app/Modules/Consultation/database/factories/{ConsultationFactory,ConsultationMessageFactory}.php`
- Modify: `composer.json` (psr-4 Consultation + Engagement), `config/teman_arsitek.php` (blok `consultation` + `engagement`; `quick_answers` boleh berisi kunci kosong sampai Task 2), `app/Modules/Consultation/README.md`
- Test: `tests/Feature/Consultation/ConsultationSchemaTest.php`, `tests/Unit/Consultation/ConsultationEnumsTest.php`

**Interfaces:**
- Tabel `consultations`: `id`; `type` enum(`quick`,`paid`); `status` enum(7 nilai) ; `client_id` FK `users` `cascadeOnDelete`; `architect_id` FK `architect_profiles` nullable `cascadeOnDelete`; `service_id` FK `services` nullable `nullOnDelete`; `package_name` string(120) nullable; `price` unsignedBigInteger nullable; `topic` string(150); `quick_topic` string(30) nullable; `rejection_reason` text nullable; `responded_at`, `paid_at`, `started_at`, `completed_at`, `cancelled_at`, `last_message_at` timestamp nullable; `client_last_read_message_id`, `architect_last_read_message_id` unsignedBigInteger default 0; timestamps; index `['client_id','type','created_at']`, `['architect_id','status']`, `['status','updated_at']`.
- Tabel `consultation_messages`: `id`; `consultation_id` FK `cascadeOnDelete`; `sender_id` FK `users` nullable `nullOnDelete`; `sender_role` enum(`client`,`architect`,`system`); `body` text; timestamps; index `['consultation_id','id']`.
- `Consultation` (`#[UseFactory]`): `$fillable = []` (semua kolom diisi service lewat `forceFill`); casts enum `type`/`status`/`quick_topic` (`QuickTopic`), timestamp → datetime, `price` → integer. Relasi: `client(): BelongsTo<User>`, `architectProfile(): BelongsTo` (`architect_id`), `servicePackage(): BelongsTo<ServicePackage>` (`service_id`), `messages(): HasMany` (urut `id`), `latestMessage(): HasOne` (`latestOfMany('id')`). Scope: `scopePaid`, `scopeQuick`, `scopeOpen` (status ∈ `openStatuses()`), `scopeForClient(Builder, User)`, `scopeForArchitect(Builder, ArchitectProfile)` (paid saja), `scopeWithUnreadFor(Builder, User $viewer)` — `withCount(['messages as unread_count' => pesan dengan sender_role ≠ peran viewer dan id > kolom last_read peran viewer])` (`whereColumn('consultation_messages.id', '>', 'consultations.{role}_last_read_message_id')`). Method: `isParticipant(User $user): bool` (klien = `client_id`; arsitek = `architect_id === $user->architectProfile?->id` dan `type = paid`), `viewerRole(User $user): ?MessageSenderRole`, `priceLabel(): ?string` (`Rupiah::format`); konstanta `DOWN_PAYMENT_PERCENT = 50` (sampai Azra menambah `payment.down_payment_percent`) dan `downPayment(): ?int` = `intdiv(price * 50, 100)`.
- `ConsultationMessage`: `$fillable = ['body']`; casts `sender_role`; `consultation()`, `sender(): BelongsTo<User>`; `isFrom(User $user): bool`.
- Factory: `ConsultationFactory` default **paid requested** (`client_id => User::factory()->client()`, `architect_id => ArchitectProfile::factory()->verified()`, `service_id => ServicePackage::factory()->consultation()` milik arsitek yang sama, `package_name`/`price` disalin, `topic` "Konsultasi renovasi rumah"); state `quick(QuickTopic $topic = QuickTopic::Cost)` (type quick, status answered, service/price null), `awaitingPayment()`, `active()` (`paid_at`, `started_at`), `completed()`, `rejected(string $reason = 'Jadwal saya penuh bulan ini.')`, `cancelled()`, `forClient(User)`, `forArchitect(ArchitectProfile)`. `ConsultationMessageFactory`: `sender_role` client, `body` kalimat; state `fromArchitect()`, `fromSystem()` (`sender_id` null).

- [ ] **Step 1: Catat baseline** dan periksa prasyarat iterasi 4.
- [ ] **Step 2: Tulis test yang gagal**
  - `ConsultationSchemaTest::test_tables_have_expected_columns` (`Schema::hasColumns` kedua tabel).
  - `test_deleting_consultation_cascades_messages`; `test_deleting_service_package_keeps_consultation_with_snapshot` (hapus paket → `service_id` null, `package_name`/`price` tetap).
  - `test_open_scope_and_status_helpers`: requested/awaiting/active masuk `open()`, completed/rejected/cancelled/answered tidak; hanya `Active->acceptsMessages()`.
  - `test_is_participant`: klien pemilik true; arsitek pemilik true; klien lain, arsitek lain, admin false; arsitek terkait Tanya Singkat (`quick` dengan `architect_id`) false.
  - `test_unread_count_per_viewer`: 3 pesan arsitek + 1 sistem + 2 klien, `client_last_read_message_id` = id pesan arsitek pertama → `withUnreadFor($client)->find()->unread_count === 3`; untuk arsitek dengan last_read 0 → 2.
  - `ConsultationEnumsTest`: label + badge semua enum; `openStatuses()` berisi 3 nilai.
- [ ] **Step 3:** `composer dump-autoload`; `php artisan test --filter="ConsultationSchemaTest|ConsultationEnumsTest"` → FAIL.
- [ ] **Step 4:** Implementasikan migrasi, enum, model, factory, config.
- [ ] **Step 5:** `php artisan test` → semua lulus. Pint bersih.
- [ ] **Step 6:** README Consultation: tabel + kolom, enum, P-04 (salinan harga), P-09 (kolom baca).
- [ ] **Step 7: Commit:** `[Consultation] tabel konsultasi dan pesan, enum status, model, dan factory`

---

### Task 2: [Consultation] Tanya Singkat: template, kuota, web + API (K-01 gratis)

**Files:**
- Create: `app/Modules/Consultation/Services/QuickQuestionService.php`, `app/Modules/Consultation/Support/QuickQuota.php`, `app/Modules/Consultation/Http/Requests/AskQuickQuestionRequest.php`, `app/Modules/Consultation/Http/Controllers/Web/QuickQuestionController.php`, `app/Modules/Consultation/Http/Controllers/Api/QuickQuestionController.php`, `app/Modules/Consultation/Http/Resources/{ConsultationResource,ConsultationMessageResource}.php`, `app/Modules/Consultation/resources/views/quick/create.blade.php`, `app/Modules/Consultation/routes/{web,api}.php`, `docs/testing/Consultation.md`
- Modify: `config/teman_arsitek.php` (`quick_answers`), README Consultation
- Test: `tests/Feature/Consultation/QuickQuestionServiceTest.php`, `tests/Feature/Consultation/QuickQuestionWebTest.php`, `tests/Feature/Consultation/QuickQuestionApiTest.php`

**Interfaces:**
- `quick_answers` (teks persis, kunci = nilai `QuickTopic`):
  - `cost`: "Biaya jasa desain umumnya dihitung per meter persegi luas bangunan atau per paket (denah 2D, desain 3D, gambar kerja). Kisaran harga tiap arsitek tampil di bagian Layanan dan Harga pada profilnya. Harga di katalog bersifat indikatif; nilai akhir disepakati lewat penawaran arsitek."
  - `duration`: "Desain denah sederhana biasanya selesai dalam 1–2 minggu, desain 3D 2–4 minggu, dan gambar kerja lengkap 4–8 minggu, tergantung luas bangunan dan jumlah revisi. Jadwal pasti dicantumkan arsitek dalam penawarannya."
  - `permit`: "Persetujuan Bangunan Gedung (PBG) diajukan lewat SIMBG pemerintah daerah dengan dokumen gambar arsitektur, struktur, dan utilitas. Aturan KDB/KLB berbeda di tiap kota/kabupaten, jadi pilih arsitek yang mengenal daerah lahan Anda."
  - `process`: "Alurnya: pilih arsitek, berkonsultasi untuk menyamakan kebutuhan, ajukan paket proyek, terima penawaran, bayar DP 50%, pantau progres, lalu lunasi 50% setelah Anda mengonfirmasi pekerjaan selesai."
  - `payment`: "Pembayaran memakai transfer bank: DP 50% di awal dan pelunasan 50% di akhir. Unggah bukti transfer di Teman Arsitek, lalu admin memverifikasinya. Pelunasan ditahan admin sampai Anda mengonfirmasi pekerjaan selesai."
  - `other`: "Terima kasih atas pertanyaan Anda. Pertanyaan ini memerlukan jawaban langsung dari arsitek. Gunakan konsultasi berbayar agar arsitek dapat menjawab sesuai kondisi Anda."
  - Ajakan tambahan (baris baru) bila arsitek diberikan dan punya paket konsultasi aktif termurah: `"Ingin jawaban langsung dari {nama arsitek}? Ajukan konsultasi berbayar mulai {Rupiah}."`
- `final class QuickQuota` (readonly): `int $limit`, `int $used`, `int $remaining`, `?CarbonImmutable $renewsAt` (waktu pertanyaan tertua di periode + `quick_period_days`; null bila `used = 0`); `isExhausted(): bool`.
- `QuickQuestionService`:
  - `quotaFor(User $client): QuickQuota` — hitung `Consultation::quick()->forClient($client)->where('created_at', '>=', now()->subDays(period))`.
  - `ask(User $client, QuickTopic $topic, string $question, ?ArchitectProfile $architect): Consultation` — transaksi + `lockForUpdate` baris `users` klien (serialisasi kuota); kuota habis → `ValidationException(['question' => 'Kuota Tanya Singkat Anda habis. Kuota pulih pada {tanggal d F Y H:i}. Untuk jawaban langsung, ajukan konsultasi berbayar.'])`; `$architect` harus `isPubliclyVisible()` bila diberikan (selain itu `['architect_id' => 'Arsitek tidak ditemukan.']`); buat konsultasi `quick`/`answered`, `topic` = 150 karakter pertama pertanyaan, `quick_topic`; pesan 1 klien (pertanyaan), pesan 2 `system` (`answerFor()`); `last_message_at`, `client_last_read_message_id` = id pesan sistem.
  - `answerFor(QuickTopic $topic, ?ArchitectProfile $architect): string`.
- `AskQuickQuestionRequest`: `topic` required + `Rule::enum(QuickTopic::class)`; `question` required|string|min:`message_min_length`|max:`message_max_length` (setelah trim); `architect_id` nullable|integer. Pesan: `topic.*` "Pilih topik pertanyaan.", `question.required` "Pertanyaan wajib diisi.", `question.min` "Pertanyaan minimal :min karakter.", `question.max` "Pertanyaan maksimal :max karakter.". Method `topic(): QuickTopic`, `question(): string`, `architectId(): ?int`.
- Web `consultation.quick.create` (`shared::layouts.public`, judul "Tanya Singkat"): `?arsitek={id}` → arsitek harus publik (404 selain itu), tampil kartu kecil arsitek; kotak info "Pertanyaan dijawab otomatis oleh sistem dari kumpulan jawaban umum, bukan oleh arsitek."; "Sisa kuota: {remaining} dari {limit} pertanyaan (30 hari terakhir)." (habis → alert + form nonaktif + tanggal pulih); form: radio topik (label enum), textarea pertanyaan, hidden `architect_id`; tombol "Kirim Pertanyaan". `store` → redirect `consultation.show` (Task 6 merender; sampai Task 6 selesai redirect ke `consultation.client.index` — **Task 6 mengganti**), flash "Pertanyaan terjawab. Lihat jawaban otomatis di bawah.".
- `ConsultationResource`: `id`, `type`, `type_label`, `status`, `status_label`, `topic`, `quick_topic`, `package_name`, `price`, `price_label`, `rejection_reason`, `architect` `{id, name}` (whenLoaded), `client` `{id, name}` (whenLoaded), `unread_count` (whenHas), `messages` (`ConsultationMessageResource`, whenLoaded), `responded_at`, `paid_at`, `completed_at`, `last_message_at`, `created_at`. `ConsultationMessageResource`: `id`, `sender_role`, `sender_role_label`, `sender_name` (sistem → label enum), `body`, `created_at`.
- API: GET `quick-questions/quota` → `{"message":"OK","data":{"limit","used","remaining","renews_at"}}`; POST `quick-questions` → 201 `ConsultationResource` + `messages`.

- [ ] **Step 1: Tulis test yang gagal**
  - `QuickQuestionServiceTest`: `test_ask_creates_answered_quick_consultation_with_two_messages` (pesan kedua `system`, isi = template `cost`); `test_answer_adds_paid_consultation_call_to_action` (arsitek dengan paket konsultasi 250.000 → jawaban memuat "Ajukan konsultasi berbayar mulai Rp 250.000"); `test_no_call_to_action_without_active_consultation_package`; `test_quota_counts_only_own_quick_questions_in_period`; `test_sixth_question_is_rejected_with_renew_date` (`config quick_limit` 5; 5 sukses, ke-6 `ValidationException` key `question`); `test_quota_recovers_after_period` (`$this->travel(31)->days()`); `test_non_visible_architect_is_rejected`.
  - `QuickQuestionWebTest`: `test_form_shows_quota_and_automated_notice` ("Sisa kuota: 5 dari 5", "dijawab otomatis oleh sistem"); `test_form_with_unknown_or_hidden_architect_is_404`; `test_store_redirects_with_flash`; `test_validation_errors_do_not_use_quota` (tanpa topik → galat `topic`, kuota tetap 5); `test_question_of_only_spaces_is_rejected`; `test_exhausted_quota_disables_form`; `test_guest_redirected_to_login`; `test_architect_and_admin_get_403`.
  - `QuickQuestionApiTest`: `test_quota_endpoint`, `test_ask_returns_201_with_system_answer` (`data.messages.1.sender_role === 'system'`), `test_422_when_quota_exhausted`, `test_401_without_token`, `test_403_for_architect`.
- [ ] **Step 2:** `php artisan test --filter=QuickQuestion` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Consultation: rute Tanya Singkat, P-01–P-03; status K-01 gratis → "Selesai (tampilan jawaban di Task 6)". `docs/testing/Consultation.md` (header seperti `docs/testing/Portfolio.md`) baris `KS-01`…`KS-06` (tanya berhasil, ajakan berbayar, kuota habis, kuota pulih, validasi tidak memakai kuota, peran lain 403) + `Menunggu cek manual` 360 px.
- [ ] **Step 6: Commit:** `[Consultation] Tanya Singkat dengan jawaban template dan batas kuota (K-01)`

---

### Task 3: [Consultation] Pengajuan konsultasi berbayar, pembatalan, dan "Konsultasi Saya" (FR-10) + menu klien

**Files:**
- Create: `app/Modules/Consultation/Services/ConsultationService.php`, `app/Modules/Consultation/Events/ConsultationRequested.php`, `app/Modules/Consultation/Http/Requests/{RequestConsultationRequest,ConsultationIndexRequest}.php`, `app/Modules/Consultation/Http/Controllers/Web/ClientConsultationController.php`, `app/Modules/Consultation/Http/Controllers/Api/ConsultationController.php`, `app/Modules/Consultation/resources/views/client/{index,create}.blade.php`, `app/Modules/Consultation/resources/views/components/consultation-row.blade.php`
- Modify: rute web & API Consultation; `app/Modules/Shared/resources/views/layouts/public.blade.php` (**Shared**: menu klien); `app/Modules/Shared/resources/views/components/icon.blade.php` (**Shared**: ikon `chat`, `heart`, `star`); `tests/Feature/Shared/PublicLayoutTest.php`; README; `docs/testing/Consultation.md`
- Test: `tests/Feature/Consultation/ConsultationRequestTest.php`, `tests/Feature/Consultation/ConsultationApiTest.php`

**Interfaces:**
- `ConsultationService`:
  - `request(User $client, ArchitectProfile $architect, ServicePackage $package, string $topic, string $message): Consultation` — arsitek `isPubliclyVisible()` (selain itu `ModelNotFoundException`); paket milik arsitek, `type = Consultation`, aktif (selain itu `ValidationException(['service_id' => 'Pilih paket konsultasi arsitek ini.'])`); sudah ada konsultasi `open()` klien–arsitek → `['service_id' => 'Anda masih punya konsultasi yang berjalan dengan arsitek ini.']` (dicek di dalam transaksi dengan `lockForUpdate` baris klien); buat `paid`/`requested`, salin `package_name`/`price` (P-04), pesan pertama klien = `$message`, `client_last_read_message_id` = id pesan itu; dispatch `ConsultationRequested`.
  - `cancel(Consultation $consultation, User $client): Consultation` — `lockForUpdate`; hanya `Requested`/`AwaitingPayment` → `Cancelled`, `cancelled_at`, pesan `system` "Konsultasi dibatalkan oleh klien."; selain itu `ValidationException(['status' => 'Konsultasi ini tidak bisa dibatalkan lagi.'])`.
  - `paginateForClient(User $client, ?string $filter): LengthAwarePaginator` — semua jenis; filter `open` (status terbuka), `closed` (completed/rejected/cancelled/answered), `all`; `with(['architectProfile.user'])`, `withUnreadFor($client)`, urut `last_message_at` desc, `id` desc; `pagination.per_page`; `withQueryString()`.
  - `consultationPackages(ArchitectProfile $architect): Collection<int, ServicePackage>` — `activeServices` bertipe konsultasi (memakai relasi yang sudah dimuat bila ada).
- `final class ConsultationRequested implements ShouldDispatchAfterCommit { public function __construct(public readonly Consultation $consultation) {} }`.
- `RequestConsultationRequest`: `service_id` required|integer; `topic` required|string|max:`topic_max_length`; `message` required|string|min:`message_min_length`|max:`message_max_length`. Pesan: "Pilih paket konsultasi.", "Topik konsultasi wajib diisi.", "Jelaskan kebutuhan Anda minimal :min karakter.". `ConsultationIndexRequest`: `status` nullable|in:open,closed,all (web) — dipakai ulang Task 4 dengan nilai miliknya.
- Web `consultation.client.create` (`shared::layouts.public`, judul "Ajukan Konsultasi"): arsitek tidak publik → 404; tanpa paket konsultasi aktif → `<x-empty-state title="Arsitek ini belum membuka konsultasi berbayar.">` + tautan "Tanya Singkat" (`consultation.quick.create?arsitek=`); radio paket (nama + `priceLabel()`), topik, textarea kebutuhan; catatan sesuai flag: `require_payment` true → "Setelah arsitek menerima, Anda membayar DP 50% lewat transfer bank; percakapan dibuka setelah pembayaran diverifikasi admin."; false → "Percakapan dibuka setelah arsitek menerima pengajuan.". `store` → redirect `consultation.show` (sementara `consultation.client.index` sampai Task 6), flash "Pengajuan konsultasi terkirim. Arsitek akan menanggapi pengajuan Anda.". `cancel` → back, flash "Konsultasi dibatalkan.".
- Web `consultation.client.index` (judul "Konsultasi Saya"): `<x-filter-tabs>` Berjalan (`open`, bawaan)/Selesai (`closed`)/Semua; tombol "Tanya Singkat"; baris `consultation-row`: badge jenis + `<x-status-badge>`, topik, nama arsitek (atau "Sistem" untuk Tanya Singkat umum), paket + harga, waktu pesan terakhir, badge "{n} baru" bila `unread_count > 0`, tautan `consultation.show`, tombol "Batalkan" (`data-confirm="Batalkan pengajuan konsultasi ini?"`) bila bisa dibatalkan; kosong → "Belum ada konsultasi. Mulai dari profil arsitek atau Tanya Singkat."
- Menu publik (Shared): untuk pengguna peran klien, tampilkan `[['Konsultasi Saya', 'consultation.client.index'], ['Favorit Saya', 'engagement.favorites.index']]` di `topbar__user` (pakai `Route::has`).
- API: POST `consultations` (`service_id` dari body; arsitek diambil dari paket; paket bukan konsultasi aktif arsitek publik → 422 `service_id`) → 201; POST `consultations/{id}/cancel` → 200 "Konsultasi dibatalkan."; GET `consultations` (klien: miliknya; filter `status`) — daftar arsitek ditambahkan Task 4.

- [ ] **Step 1: Tulis test yang gagal**
  - `ConsultationRequestTest`: `test_client_requests_paid_consultation_with_snapshot` (`Event::fake([ConsultationRequested::class])`; status requested, `price === 250000`, `package_name`, 1 pesan klien, event 1×); `test_package_must_be_active_consultation_of_that_architect` (paket proyek, paket nonaktif, paket arsitek lain → galat `service_id`); `test_second_open_consultation_with_same_architect_is_rejected` (kirim dua kali → 1 data, event 1×); `test_new_request_allowed_after_previous_completed`; `test_non_visible_architect_returns_404` (pending, dinonaktifkan); `test_form_without_consultation_package_shows_empty_state`; `test_validation_errors_keep_input`; `test_cancel_requested_and_awaiting_payment`; `test_cannot_cancel_active_or_twice` (galat `status`, data tidak berubah); `test_other_client_cannot_cancel_403`; `test_index_tabs_unread_badge_and_quick_questions` (Tanya Singkat tampil di "Selesai"); `test_guest_redirected_architect_admin_403`.
  - `ConsultationApiTest`: `test_store_201`, `test_store_422_for_project_package`, `test_cancel`, `test_index_lists_only_own`, `test_401_without_token`, `test_403_for_architect_on_store`.
  - `PublicLayoutTest::test_client_menu_links`: klien melihat `route('consultation.client.index')` dan "Konsultasi Saya"; tamu dan arsitek tidak.
- [ ] **Step 2:** `php artisan test --filter="ConsultationRequestTest|ConsultationApiTest|PublicLayoutTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README: FR-10 → "Selesai (pengajuan)" + berkas test; event `ConsultationRequested`. `docs/testing/Consultation.md` `KS-07`…`KS-13`.
- [ ] **Step 6: Commit** (dua commit): `[Shared] menu klien di topbar publik dan ikon chat/heart/star` lalu `[Consultation] pengajuan konsultasi berbayar, pembatalan, dan Konsultasi Saya (FR-10)`

---

### Task 4: [Consultation] Kotak masuk arsitek: terima/tolak pengajuan (FR-13 status) + menu arsitek

**Files:**
- Create: `app/Modules/Consultation/Services/ConsultationResponseService.php`, `app/Modules/Consultation/Events/ConsultationAnswered.php`, `app/Modules/Consultation/Http/Requests/RejectConsultationRequest.php`, `app/Modules/Consultation/Http/Controllers/Web/ArchitectConsultationController.php`, `app/Modules/Consultation/resources/views/architect/index.blade.php`
- Modify: `ConsultationService` (`paginateForArchitect`, `countForArchitect`), rute web & API, `Api/ConsultationController.php` (accept, reject, index peran arsitek), `app/Modules/Shared/resources/views/layouts/architect.blade.php` (**Shared**), README, `docs/testing/Consultation.md`
- Test: `tests/Feature/Consultation/ArchitectInboxTest.php`, `tests/Feature/Consultation/ConsultationApiTest.php`

**Interfaces:**
- `ConsultationResponseService`:
  - `accept(Consultation $consultation, ArchitectProfile $architect): Consultation` — transaksi + `lockForUpdate`; hanya `Requested` (selain itu `ValidationException(['status' => 'Pengajuan ini sudah ditanggapi atau dibatalkan.'])`); `config('teman_arsitek.consultation.require_payment')` true → `AwaitingPayment`, pesan sistem "Arsitek menerima pengajuan. Silakan bayar DP 50% ({Rupiah DP}) agar percakapan dibuka." (DP = `Consultation::downPayment()`, Task 1); false → `Active`, `started_at`, pesan sistem "Arsitek menerima pengajuan. Percakapan dibuka."; isi `responded_at`; dispatch `ConsultationAnswered`.
  - `reject(Consultation $consultation, ArchitectProfile $architect, string $reason): Consultation` — hanya `Requested`; `Rejected`, `rejection_reason`, `responded_at`, pesan sistem "Arsitek menolak pengajuan: {alasan}"; dispatch `ConsultationAnswered`.
- `final class ConsultationAnswered implements ShouldDispatchAfterCommit { public function __construct(public readonly Consultation $consultation) {} }` (status di model membedakan terima/tolak).
- Otorisasi: policy `ConsultationPolicy::respond(User, Consultation)` = arsitek pemilik dan `type = paid` (policy dibuat di task ini, `view`/`sendMessage`/`complete` ditambah Task 6).
- `ConsultationService::paginateForArchitect(ArchitectProfile $architect, string $filter): LengthAwarePaginator` — filter `requested` (bawaan), `awaiting_payment`, `active`, `closed`, `all`; `with('client')`, `withUnreadFor($architect->user)`, urut `last_message_at` desc. `countForArchitect(ArchitectProfile): array<string,int>` (kunci filter, satu query GROUP BY).
- `RejectConsultationRequest`: `reason` required|string|max:`reason_max_length`, pesan "Alasan penolakan wajib diisi.".
- Web `consultation.architect.index` (`shared::layouts.architect`, judul "Permintaan Konsultasi", subjudul "Tanggapi pengajuan klien. Percakapan dibuka setelah DP klien diverifikasi."): tab Menunggu tanggapan/Menunggu pembayaran/Berlangsung/Selesai/Semua + jumlah; baris: nama klien, topik, paket + harga, status, waktu, "{n} baru", tautan "Buka" (`consultation.show`); untuk `requested`: pratinjau pesan pertama (≤ 160 karakter, `Str::limit`), tombol "Terima" (form POST) dan "Tolak" (`<x-modal>` alasan; dibuka ulang bila ada galat `reason`). Flash: "Pengajuan diterima.", "Pengajuan ditolak.". Galat `status` sebagai alert.
- Menu arsitek (Shared): sisipkan sebelum "Lihat Halaman Publik": `['Permintaan Konsultasi', 'consultation.architect.index', 'chat', 'consultation.architect.*']`.
- API: GET `consultations` untuk arsitek (filter sama), POST `{id}/accept` → 200 "Pengajuan diterima.", POST `{id}/reject` → 200 "Pengajuan ditolak.", 422 status/alasan.

- [ ] **Step 1: Tulis test yang gagal**
  - `ArchitectInboxTest`: `test_inbox_lists_only_own_paid_consultations_with_counts` (Tanya Singkat yang menyebut arsitek tidak tampil); `test_accept_moves_to_awaiting_payment_when_payment_required` (`Event::fake`; pesan sistem memuat "Rp 125.000" untuk harga 250.000; event 1×); `test_accept_moves_to_active_when_payment_not_required` (`config([...require_payment => false])` → `active`, `started_at` terisi); `test_reject_requires_reason_and_stores_it`; `test_double_accept_or_accept_after_cancel_fails` (galat `status`, event 0× pada percobaan kedua); `test_other_architect_gets_403`; `test_guest_redirected_client_admin_403`; `test_menu_shows_consultation_link` (`assertSee(route('consultation.architect.index'))`, "Permintaan Konsultasi").
  - `ConsultationApiTest`: `test_architect_index_accept_reject`, `test_accept_403_for_other_architect_and_client`, `test_reject_422_without_reason`.
- [ ] **Step 2:** `php artisan test --filter="ArchitectInboxTest|ConsultationApiTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk test menu arsitek iterasi 3–4). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README: FR-13 (tanggapi + ubah status) → "Selesai" + berkas test; event `ConsultationAnswered`. `docs/testing/Consultation.md` `KS-14`…`KS-19`.
- [ ] **Step 6: Commit** (dua commit): `[Shared] menu Permintaan Konsultasi di panel arsitek` lalu `[Consultation] kotak masuk arsitek: terima dan tolak pengajuan konsultasi (FR-13)`

---

### Task 5: [Consultation] Kaitan pembayaran: kontrak `ConsultationBilling` + halaman admin sementara (K-02)

**Files:**
- Create: `app/Modules/Consultation/Contracts/ConsultationBilling.php`, `app/Modules/Consultation/Services/ConsultationBillingService.php`, `app/Modules/Consultation/Http/Requests/AdminConsultationIndexRequest.php`, `app/Modules/Consultation/Http/Controllers/Web/Admin/ConsultationController.php`, `app/Modules/Consultation/Http/Controllers/Api/Admin/ConsultationController.php`, `app/Modules/Consultation/resources/views/admin/index.blade.php`
- Modify: `ConsultationServiceProvider` (bind kontrak singleton), rute web & API, `app/Modules/Shared/resources/views/partials/admin-sidebar.blade.php` (**Shared**), README, `docs/testing/Consultation.md`
- Test: `tests/Feature/Consultation/ConsultationBillingTest.php`, `tests/Feature/Consultation/AdminConsultationTest.php`

**Interfaces:**
- ```php
  interface ConsultationBilling
  {
      /** Konsultasi berbayar berstatus awaiting_payment, atau null. Payment membaca price untuk DP/pelunasan. */
      public function findAwaitingPayment(int $consultationId): ?Consultation;
      /** awaiting_payment → active (paid_at, started_at, pesan sistem). Gagal → ValidationException key 'status'. */
      public function markPaid(int $consultationId): Consultation;
  }
  ```
  Implementasi `ConsultationBillingService`: `markPaid` transaksi + `lockForUpdate`; selain `AwaitingPayment` → `['status' => 'Konsultasi ini tidak sedang menunggu pembayaran.']`; pesan sistem "Pembayaran DP terverifikasi. Percakapan dibuka."; tidak men-dispatch event (yang memicu adalah `PaymentVerified` milik Azra).
- `AdminConsultationIndexRequest`: `status` nullable + `Rule::enum(ConsultationStatus::class)` atau `all` (bawaan `awaiting_payment`); `search` nullable|string|max:100 (nama klien/arsitek, `LikePattern`).
- Web `consultation.admin.index` (`shared::layouts.admin`, judul "Konsultasi", subjudul "Pantau konsultasi berbayar. Isi percakapan tidak ditampilkan."): tab per status + jumlah, cari, tabel klien, arsitek, paket, harga, DP, status, diajukan; kolom aksi hanya bila `require_payment` true dan status `awaiting_payment`: form "Tandai DP diterima (sementara)" dengan `data-confirm="Tandai DP konsultasi ini sudah diterima? Gunakan hanya setelah bukti transfer dicek."` dan catatan di atas tabel "Tombol sementara sampai modul Pembayaran tersedia." Flash "Pembayaran DP ditandai. Percakapan dibuka.". Paid saja (Tanya Singkat tidak tampil).
- Sidebar (Shared) `$teamMenu`: tambah `['Konsultasi', 'consultation.admin.index', 'chat', 'consultation.admin*']` setelah "Lokasi".
- API admin: GET `admin/consultations` (filter sama, `ConsultationResource` tanpa `messages`), POST `admin/consultations/{id}/mark-paid` → 200 "Pembayaran DP ditandai.", 422 status.

- [ ] **Step 1: Tulis test yang gagal**
  - `ConsultationBillingTest`: `test_contract_is_bound` (`app(ConsultationBilling::class) instanceof ConsultationBillingService`); `test_find_awaiting_payment_returns_only_that_status`; `test_mark_paid_activates_and_adds_system_message`; `test_mark_paid_twice_fails_without_second_message`; `test_down_payment_is_half_of_price` (`Consultation::downPayment()`: 250000 → 125000; 250001 → 125000).
  - `AdminConsultationTest`: `test_index_defaults_to_awaiting_payment_without_message_bodies` (`assertDontSee` isi pesan klien); `test_mark_paid_button_only_when_payment_required` (flag false → teks tombol tidak ada); `test_admin_marks_paid`; `test_search_by_client_name`; `test_guest_redirected_and_non_admin_403`; `test_api_index_mark_paid_422_401_403`; `test_sidebar_shows_consultation_menu`.
- [ ] **Step 2:** `php artisan test --filter="ConsultationBillingTest|AdminConsultationTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README: bagian "Untuk Payment (Azra)" — kontrak, `price`, `downPayment()`, P-05/P-06, rute sementara yang harus dihapus. `docs/testing/Consultation.md` `KS-20`…`KS-23`.
- [ ] **Step 6: Commit** (dua commit): `[Shared] menu admin Konsultasi` lalu `[Consultation] kontrak ConsultationBilling dan penandaan DP sementara oleh admin (K-02)`

---

### Task 6: [Consultation] Bubble chat: halaman percakapan, kirim pesan, polling, belum-dibaca, selesaikan (FR-13, UC-04, UC-06)

**Files:**
- Create: `app/Modules/Consultation/Services/ChatService.php`, `app/Modules/Consultation/Policies/ConsultationPolicy.php` (lengkapi), `app/Modules/Consultation/Events/ConsultationCompleted.php`, `app/Modules/Consultation/Http/Requests/{SendMessageRequest,MessageWindowRequest}.php`, `app/Modules/Consultation/Http/Controllers/Web/ChatController.php`, `app/Modules/Consultation/Http/Controllers/Api/MessageController.php`, `app/Modules/Consultation/resources/views/chat/{show,message}.blade.php`, `public/js/consultation-chat.js`
- Modify: `ConsultationService` (`complete`), `Models/Consultation.php` (`#[UsePolicy]`), controller Tanya Singkat & pengajuan (redirect ke `consultation.show`), rute web & API, `public/style/public.css` dan `public/style/panel.css` (gelembung chat, hanya token `var(--...)`), README, `docs/testing/Consultation.md`
- Test: `tests/Feature/Consultation/ChatWebTest.php`, `tests/Feature/Consultation/ChatApiTest.php`, `tests/Feature/Consultation/ChatServiceTest.php`

**Interfaces:**
- `ConsultationPolicy`: `view` = `isParticipant()` atau (klien pemilik Tanya Singkat); `sendMessage` = `view` && `status->acceptsMessages()` — **dibedakan**: bukan peserta → deny 403 `'Anda tidak memiliki akses ke fitur ini.'`; peserta tapi status tidak aktif → ditangani service (422/galat form), bukan 403; `complete` = klien pemilik; `respond` (Task 4).
- `ChatService`:
  - `send(Consultation $consultation, User $sender, string $body): ConsultationMessage` — transaksi + `lockForUpdate`; status bukan `Active` → `ValidationException(['body' => 'Percakapan belum dibuka atau sudah ditutup.'])`; `sender_role` dari `viewerRole()`; update `last_message_at` dan kolom last_read pengirim.
  - `latest(Consultation $consultation, ?int $beforeId): Collection<int, ConsultationMessage>` — `messages_page_size` pesan terakhir (sebelum `$beforeId` bila ada), urut naik, `with('sender')`; `hasOlder(Consultation, ?int $firstId): bool`.
  - `after(Consultation $consultation, int $afterId): Collection<int, ConsultationMessage>` — maks `messages_page_size`, urut naik.
  - `markRead(Consultation $consultation, User $viewer): void` — set kolom last_read peran viewer = id pesan terbesar (tanpa mengubah `updated_at`; `saveQuietly`/query update).
- `ConsultationService::complete(Consultation $consultation, User $client): Consultation` — hanya `Active` (selain itu `['status' => 'Hanya konsultasi yang sedang berlangsung yang bisa diselesaikan.']`); `Completed`, `completed_at`, pesan sistem "Klien menandai konsultasi selesai. Percakapan ditutup."; dispatch `ConsultationCompleted` (konstruktor sama dengan event lain).
- `SendMessageRequest`: `body` required|string|max:`message_max_length` (trim; hanya spasi → required). Pesan "Pesan tidak boleh kosong.", "Pesan maksimal :max karakter.". `MessageWindowRequest`: `after`, `before` nullable|integer|min:0.
- Web `consultation.show`: layout `shared::layouts.architect` untuk arsitek, `shared::layouts.public` untuk klien (variabel `$layout` dari controller). Kepala: topik, `<x-status-badge>`, lawan bicara (klien melihat nama + tautan profil arsitek; arsitek melihat nama klien), paket + harga; banner status: Tanya Singkat → "Jawaban otomatis dari sistem. Pertanyaan ini tidak diteruskan ke arsitek." + bila ada arsitek dengan paket konsultasi: tombol "Ajukan konsultasi berbayar" (`consultation.client.create`); `requested` → "Menunggu tanggapan arsitek."; `awaiting_payment` → "Menunggu pembayaran DP {Rupiah}. Percakapan dibuka setelah pembayaran diverifikasi."; `rejected` → "Ditolak: {alasan}"; `completed`/`cancelled` → "Percakapan ditutup dan hanya bisa dibaca."; tombol "Selesaikan konsultasi" (klien, `active`, `data-confirm="Tandai konsultasi selesai? Percakapan akan ditutup."`); klien + `completed` → tautan "Beri ulasan" ke `engagement.reviews.edit` bila rute ada (`Route::has`). Daftar gelembung (`chat/message.blade.php`): milik sendiri rata kanan, lawan kiri, `system` di tengah gaya catatan; nama pengirim, isi (`{{ }}` + `nl2br(e())`), jam `H:i` + tanggal; elemen terakhir `id="pesan-terakhir"`; "Muat pesan sebelumnya" (`?before={id pertama}`) bila `hasOlder`. Form kirim (textarea + "Kirim") hanya saat `active`; selain itu teks "Percakapan tidak menerima pesan baru.". Atribut kontainer: `data-chat-poll-url="{{ route('consultation.messages.index', $c) }}"`, `data-last-id`, `data-interval="{{ config(...poll_interval_seconds) * 1000 }}"`, `data-status`. Membuka halaman memanggil `markRead`.
- Web `consultation.messages.index` (JSON): `{"data": [ConsultationMessageResource + "is_mine": bool], "meta": {"status": ..., "accepts_messages": bool, "last_id": int}}`; memanggil `markRead`. `consultation.messages.store`: redirect `consultation.show` + `#pesan-terakhir`; galat → kembali dengan `old('body')`.
- `public/js/consultation-chat.js` (dimuat hanya di halaman chat, `defer`): polling `fetch(url + '?after=' + lastId, {headers: {'Accept': 'application/json'}})` setiap `data-interval`, berhenti saat `document.hidden` dan lanjut saat terlihat; tambah gelembung dengan `textContent` (tanpa `innerHTML` untuk isi); jika `meta.status` berbeda dari `data-status` → tampilkan alert "Status konsultasi berubah. Muat ulang halaman." ; gulir ke bawah hanya bila pengguna sudah di dekat bawah.
- API: GET `consultations/{id}` (`ConsultationResource` + 50 pesan terakhir; `markRead`), GET `consultations/{id}/messages?after=|before=`, POST `consultations/{id}/messages` → 201 `ConsultationMessageResource`, 422 status/isi; POST `consultations/{id}/complete` (klien) → 200 "Konsultasi diselesaikan.".

- [ ] **Step 1: Tulis test yang gagal**
  - `ChatServiceTest`: `test_send_only_when_active` (5 status lain + Tanya Singkat → `ValidationException` key `body`); `test_latest_returns_last_page_in_ascending_order_and_has_older` (`config messages_page_size` 3, 5 pesan); `test_after_returns_newer_only`; `test_mark_read_resets_unread_count`; `test_complete_dispatches_event_once` (`Event::fake`; kedua kali galat `status`).
  - `ChatWebTest`: `test_client_and_architect_see_conversation_in_their_layouts` (arsitek → menu "Permintaan Konsultasi"; klien → topbar publik); `test_quick_question_shows_automated_answer_banner` (dan tombol ajakan berbayar); `test_send_message_redirects_to_last_message` (`assertRedirect(route('consultation.show', $c).'#pesan-terakhir')`); `test_message_is_escaped` (`<script>alert(1)</script>` → `assertSee('&lt;script&gt;', false)`, `assertDontSee('<script>alert(1)</script>', false)`); `test_blank_or_too_long_message_rejected`; `test_closed_consultation_is_read_only` (tanpa form, POST → galat `body`); `test_polling_returns_new_messages_and_marks_read` (`getJson(route('consultation.messages.index', [$c, 'after' => $id]))` → hanya pesan baru, `is_mine`, `meta.accepts_messages`; `unread_count` jadi 0); `test_load_older_link`; `test_client_completes_and_sees_review_link_when_route_exists`; `test_architect_cannot_complete_403`; `test_outsiders_get_403_on_show_poll_and_send` (klien lain, arsitek lain, admin); `test_guest_redirected_to_login`; `test_page_has_no_n_plus_one` (`Model::preventLazyLoading()`).
  - `ChatApiTest`: `test_show_marks_read`, `test_messages_after_and_before`, `test_send_201_and_422_when_not_active`, `test_complete`, `test_401_without_token`, `test_403_for_outsiders`.
  - Perbarui test Task 2–3 yang mengharapkan redirect sementara → `consultation.show`.
- [ ] **Step 2:** `php artisan test --filter="Chat|QuickQuestionWebTest|ConsultationRequestTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus. Pint bersih. `php artisan view:cache && php artisan view:clear`. `node --check public/js/consultation-chat.js` bila Node tersedia.
- [ ] **Step 5:** README: FR-13 (percakapan) dan FR-10 → "Selesai" + berkas test; event `ConsultationCompleted` (P-06); P-07–P-09. `docs/testing/Consultation.md` `KS-24`…`KS-32` + `Menunggu cek manual`: polling dua peramban (pesan muncul ≤ 10 detik tanpa muat ulang), tampilan 360 px, halaman tanpa JS tetap bisa kirim pesan.
- [ ] **Step 6: Commit:** `[Consultation] bubble chat klien–arsitek dengan polling, penanda belum dibaca, dan penyelesaian konsultasi (FR-13)`

---

### Task 7: [Consultation] Tombol "Ajukan Konsultasi" dan "Tanya Singkat" di profil arsitek (slot `profil-aksi`)

**Files:**
- Create: `app/Modules/Consultation/resources/views/slots/profile-actions.blade.php`
- Modify: `app/Modules/Consultation/ConsultationServiceProvider.php` (`boot()`: `register(PROFIL_AKSI, 'consultation::slots.profile-actions')`, `eagerLoad('activeServices')`), README, `docs/testing/Consultation.md`
- Test: `tests/Feature/Consultation/ProfileActionsSlotTest.php`, `tests/Feature/Architect/PublicProfileSlotsTest.php` (asersi "Segera hadir" diganti)

**Interfaces:**
- Consumes: `PublicProfileSlots` (iterasi 3–4), `ConsultationService::consultationPackages()` (Task 3), relasi `activeServices` (dimuat oleh eager load slot).
- View `profile-actions` (variabel `$profile`, `$isPreview` bila ada → nonaktif): paket konsultasi aktif termurah → tombol utama "Ajukan Konsultasi" + teks kecil "mulai {Rupiah}" → `consultation.client.create`; tanpa paket → tidak ada tombol utama; tombol sekunder "Tanya Singkat (gratis)" → `consultation.quick.create?arsitek={id}`. Tamu: tautan sama (middleware `auth` mengarahkan ke login lalu kembali — UC-04 A2). Pengguna masuk bukan klien: tombol tidak dirender, teks "Fitur ini untuk akun klien.". Pratinjau (`architect.public.preview`): tombol `disabled`.

- [ ] **Step 1: Tulis test yang gagal** (`ProfileActionsSlotTest`): `test_client_sees_consult_and_quick_buttons_with_price` (paket 250.000 → "mulai Rp 250.000", kedua URL); `test_without_consultation_package_only_quick_button`; `test_guest_link_leads_to_login_and_back` (GET URL tombol → redirect `login`; setelah login `assertRedirect` ke form); `test_architect_and_admin_see_client_only_note`; `test_preview_buttons_disabled`; `test_profile_has_no_n_plus_one` (`Model::preventLazyLoading()`); `PublicProfileSlotsTest`: perbarui asersi slot aksi (tidak ada lagi "Segera hadir" karena slot terisi).
- [ ] **Step 2:** `php artisan test --filter="ProfileActionsSlotTest|PublicProfileSlotsTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `PublicProfileWebTest`, `ProfileSlotsTest` Catalog). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README: slot yang didaftarkan (P-18). `docs/testing/Consultation.md` `KS-33`…`KS-35`.
- [ ] **Step 6: Commit:** `[Consultation] tombol Ajukan Konsultasi dan Tanya Singkat di profil arsitek`

---

### Task 8: [Engagement] Favorit desain dan arsitek: skema, layanan, Favorit Saya, tombol (FR-09)

**Files:**
- Create: migrasi `100002`; `app/Modules/Engagement/Enums/{FavoriteType,ReviewStatus}.php`; `app/Modules/Engagement/Models/Favorite.php`; `app/Modules/Engagement/database/factories/FavoriteFactory.php`; `app/Modules/Engagement/Services/FavoriteService.php`; `app/Modules/Engagement/Http/Requests/FavoriteIndexRequest.php`; `app/Modules/Engagement/Http/Controllers/Web/FavoriteController.php`; `app/Modules/Engagement/Http/Controllers/Api/FavoriteController.php`; `app/Modules/Engagement/resources/views/favorites/index.blade.php`; `app/Modules/Engagement/resources/views/partials/favorite-button.blade.php`; `app/Modules/Engagement/resources/views/slots/profile-favorite.blade.php`; `app/Modules/Engagement/routes/{web,api}.php`; `docs/testing/Engagement.md`
- Modify: `EngagementServiceProvider` (`register(PROFIL_AKSI, 'engagement::slots.profile-favorite')`, view composer `engagement::partials.favorite-button`), `app/Modules/Catalog/resources/views/public/design-show.blade.php` (P-12), `app/Modules/Engagement/README.md`
- Test: `tests/Feature/Engagement/FavoriteTest.php`, `tests/Feature/Engagement/FavoriteApiTest.php`, `tests/Unit/Engagement/EngagementEnumsTest.php`

**Interfaces:**
- Tabel `favorites`: `id`; `user_id` FK `users` `cascadeOnDelete`; `design_id` FK `designs` nullable `cascadeOnDelete`; `architect_id` FK `architect_profiles` nullable `cascadeOnDelete`; timestamps; unique `['user_id','design_id']`, unique `['user_id','architect_id']`.
- `Favorite`: `$fillable = []`; `user()`, `design()`, `architectProfile()` (`architect_id`).
- `FavoriteService`:
  - `addDesign(User $client, Design $design): void` / `removeDesign(User $client, Design $design): void`; `addArchitect(User $client, ArchitectProfile $architect): void` / `removeArchitect(...)` — tambah: target harus publik (selain itu `ModelNotFoundException`), `firstOrCreate` (idempoten); hapus: idempoten, tidak memeriksa visibilitas.
  - `isFavorited(?User $user, Design|ArchitectProfile $target): bool`; `countFor(Design|ArchitectProfile $target): int`.
  - `paginateDesigns(User $client): LengthAwarePaginator<Design>` — `Design::publiclyVisible()->with(PublicDesignService::cardRelations())->whereIn('designs.id', subquery favorit klien)`, urut waktu disimpan terbaru (subquery `created_at`), `engagement.favorites_per_page`.
  - `paginateArchitects(User $client): LengthAwarePaginator<ArchitectProfile>` — `app(PublicArchitectService::class)->cardQuery()->whereIn('architect_profiles.id', subquery)`, urutan sama.
  - `counts(User $client): array{designs:int, architects:int, unavailable:int}` — `unavailable` = favorit yang targetnya tidak lagi publik.
- `FavoriteIndexRequest`: `type` nullable + `Rule::enum(FavoriteType::class)` (bawaan `designs`); `type(): FavoriteType`.
- Partial `favorite-button` (variabel `$target`; composer mengisi `$isFavorited`, `$favoritesCount`, `$canFavorite` = user klien): klien → form POST/DELETE (`@method('DELETE')`) "Simpan ke Favorit"/"Tersimpan di Favorit" (ikon `heart`, `aria-pressed`); tamu → tautan login "Masuk untuk menyimpan"; peran lain → tidak dirender; teks kecil "Disimpan {n} kali" bila n > 0. Rute dipilih per jenis target.
- Detail desain (Catalog): sisipkan `@include('engagement::partials.favorite-button', ['target' => $design])` di kartu harga/"Dirancang oleh".
- Web `engagement.favorites.index` (`shared::layouts.public`, judul "Favorit Saya"): tab Desain/Arsitek + jumlah; grid `<x-catalog::design-card>` / `<x-architect::architect-card>`, masing-masing dengan tombol "Hapus dari favorit" (DELETE); bila `unavailable > 0`: info "{n} item tersimpan tidak lagi tersedia untuk publik dan tidak ditampilkan."; kosong → "Belum ada desain favorit. Simpan desain dari halaman detailnya." / "Belum ada arsitek favorit. Simpan arsitek dari profilnya."; `<x-pagination>`. Flash: "Disimpan ke favorit.", "Dihapus dari favorit.". Store/destroy kembali ke halaman asal (`back()`).
- API: GET `favorites?type=` (desain → `DesignSummaryResource`, arsitek → `PublicArchitectResource`; `meta.counts`), POST `favorites/designs/{design}` → 201 `{"message":"Disimpan ke favorit.","data":{"favorited":true,"count":n}}`, DELETE → 200 `favorited:false`; sama untuk arsitek.

- [ ] **Step 1: Tulis test yang gagal**
  - `FavoriteTest`: `test_client_adds_and_removes_design_favorite_idempotently` (POST dua kali → 1 baris; DELETE dua kali → 0, tanpa galat); `test_client_favorites_architect_from_profile` (profil menampilkan "Simpan ke Favorit", setelah POST "Tersimpan di Favorit", "Disimpan 1 kali"); `test_cannot_favorite_non_visible_targets` (desain draf/hidden, arsitek pending → 404); `test_favorites_page_lists_visible_items_newest_first`; `test_item_that_becomes_hidden_disappears_with_note` (sembunyikan desain + nonaktifkan arsitek setelah disimpan → tidak tampil, info "2 item tersimpan tidak lagi tersedia"); `test_deleting_design_cascades_favorite`; `test_design_detail_shows_button_for_client_and_login_link_for_guest`; `test_guest_redirected_architect_admin_403` (index, store, destroy); `test_favorites_page_has_no_n_plus_one` (`Model::preventLazyLoading()`).
  - `FavoriteApiTest`: `test_index_store_destroy_with_counts`, `test_404_for_hidden_design`, `test_401_without_token`, `test_403_for_architect`.
  - `EngagementEnumsTest`: label `FavoriteType`; label + badge `ReviewStatus` (enum dibuat di task ini bersama `FavoriteType`).
- [ ] **Step 2:** `composer dump-autoload`; `php artisan test --filter="FavoriteTest|FavoriteApiTest|EngagementEnumsTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `PublicDesignWebTest` Catalog). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Engagement: tabel `favorites`, rute, P-11/P-12; FR-09 → "Selesai" + berkas test. `docs/testing/Engagement.md` (header seperti Portfolio) `EG-01`…`EG-08` + `Menunggu cek manual` 360 px.
- [ ] **Step 6: Commit:** `[Engagement] favorit desain dan arsitek beserta halaman Favorit Saya (FR-09)`

---

### Task 9: [Engagement] Ulasan dan peringkat: skema, kelayakan, tulis/ubah ulasan (FR-11)

**Files:**
- Create: migrasi `100003`; `app/Modules/Engagement/Support/ReviewerName.php`; `app/Modules/Engagement/Models/Review.php`; `app/Modules/Engagement/database/factories/ReviewFactory.php`; `app/Modules/Engagement/Contracts/ReviewEligibilityCheck.php`; `app/Modules/Engagement/Services/{ReviewEligibility,ReviewService}.php`; `app/Modules/Engagement/Http/Requests/SaveReviewRequest.php`; `app/Modules/Engagement/Http/Controllers/Web/ReviewController.php`; `app/Modules/Engagement/Http/Controllers/Api/ReviewController.php`; `app/Modules/Engagement/Http/Resources/ReviewResource.php`; `app/Modules/Engagement/resources/views/reviews/edit.blade.php`; `app/Modules/Consultation/Support/CompletedConsultationReviewCheck.php`
- Modify: `ConsultationServiceProvider::register()` (tag), rute web & API Engagement, README Engagement & Consultation, `docs/testing/Engagement.md`
- Test: `tests/Feature/Engagement/ReviewTest.php`, `tests/Feature/Engagement/ReviewApiTest.php`, `tests/Feature/Engagement/ReviewEligibilityTest.php`

**Interfaces:**
- Tabel `reviews`: `id`; `client_id` FK `users` `cascadeOnDelete`; `architect_id` FK `architect_profiles` `cascadeOnDelete`; `rating` unsignedTinyInteger; `comment` text; `status` enum(`published`,`hidden`) default `published`; `hidden_reason` text nullable; `hidden_at` timestamp nullable; `hidden_by` FK `users` nullable `nullOnDelete`; timestamps; unique `['client_id','architect_id']`; index `['architect_id','status','created_at']`.
- `Review` (`#[UseFactory]`): `$fillable = ['rating','comment']`; `$attributes = ['status' => 'published']`; casts; `client()`, `architectProfile()` (`architect_id`), `hider()`; scope `scopePublished`, `scopeWithStatus`.
- ```php
  interface ReviewEligibilityCheck
  {
      public const TAG = 'engagement.review-eligibility';
      public function allows(User $client, ArchitectProfile $architect): bool;
  }
  ```
  `CompletedConsultationReviewCheck` (Consultation) = ada konsultasi `paid` `completed` klien–arsitek; didaftarkan `$this->app->tag([CompletedConsultationReviewCheck::class], ReviewEligibilityCheck::TAG)`.
- `ReviewEligibility`: `canWrite(User $user, ArchitectProfile $architect): bool` = peran klien && arsitek `isPubliclyVisible()` && (sudah punya ulasan || salah satu check bertag mengizinkan). `denyMessage(): string` = "Ulasan hanya bisa diberikan setelah Anda menyelesaikan konsultasi berbayar dengan arsitek ini.".
- `ReviewService`: `save(User $client, ArchitectProfile $architect, int $rating, string $comment): Review` — `updateOrCreate` per (client, architect); tidak layak → `AuthorizationException` dengan `denyMessage()`; status tidak diubah (P-14). `findFor(User $client, ArchitectProfile $architect): ?Review`.
- `SaveReviewRequest`: `rating` required|integer|between:1,5; `comment` required|string|min:`review_min_length`|max:`review_max_length`. Pesan "Pilih peringkat 1 sampai 5.", "Ulasan wajib diisi.", "Ulasan minimal :min karakter.", "Ulasan maksimal :max karakter.".
- Web `engagement.reviews.edit` (`shared::layouts.public`, judul "Ulasan untuk {nama}"): tidak layak → 403 dengan `denyMessage()`; arsitek tidak publik → 404; form rating (5 radio bintang berlabel "1 bintang"…"5 bintang", berfungsi tanpa JS) + komentar terisi bila ada; ulasan tersembunyi → alert "Ulasan Anda disembunyikan admin: {alasan}. Perubahan tetap disimpan, tetapi ulasan tidak tampil.". `save` (PUT) → redirect `architect.public.show` + flash "Ulasan disimpan. Terima kasih!".
- `ReviewResource`: `id`, `rating`, `comment`, `status`, `status_label`, `hidden_reason` (hanya untuk penulis/admin — `when`), `reviewer_name` (P-15, `ReviewerName::short()`; nama lengkap klien tidak pernah dikirim di API publik), `architect` `{id, name}` whenLoaded, `created_at`, `updated_at`.
- `App\Modules\Engagement\Support\ReviewerName::short(string $fullName): string` — "Budi Santoso Wijaya" → "Budi W.", "Rina" → "Rina".
- API PUT `reviews/architects/{architectProfile}` → 201 (baru) / 200 (ubah) `ReviewResource`; 403 tidak layak; 422.

- [ ] **Step 1: Tulis test yang gagal**
  - `ReviewEligibilityTest`: `test_completed_paid_consultation_makes_client_eligible`; `test_active_rejected_or_quick_consultation_does_not` ; `test_other_architect_consultation_does_not`; `test_additional_tagged_check_is_honored` (daftarkan check palsu bertag yang selalu true → layak tanpa konsultasi; mensimulasikan `Booking`); `test_non_client_never_eligible`.
  - `ReviewTest`: `test_eligible_client_writes_review`; `test_second_save_updates_same_review` (1 baris, rating berubah); `test_ineligible_client_gets_403_with_message`; `test_rating_out_of_range_and_short_comment_rejected` (0, 6, "abc"); `test_editing_hidden_review_keeps_it_hidden`; `test_non_visible_architect_404`; `test_guest_redirected_architect_admin_403`.
  - `ReviewApiTest`: `test_put_creates_201_then_updates_200`, `test_403_ineligible`, `test_422`, `test_401_without_token`.
  - `tests/Unit/Engagement/ReviewerNameTest`: tiga kasus (tiga kata, dua kata, satu kata) + spasi ganda.
- [ ] **Step 2:** `php artisan test --filter="Review"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (tautan "Beri ulasan" di chat kini aktif). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Engagement: tabel `reviews`, kontrak `ReviewEligibilityCheck` (cara `Booking` mendaftar), P-13; README Consultation: implementasi check. `docs/testing/Engagement.md` `EG-09`…`EG-15`.
- [ ] **Step 6: Commit:** `[Engagement] ulasan dan peringkat arsitek dengan kontrak kelayakan (FR-11)`

---

### Task 10: [Architect] + [Engagement] Tampilan rating: slot `ulasan`, kartu arsitek, daftar ulasan publik

**Files:**
- Create: `app/Modules/Engagement/Support/RatingSummary.php`, `app/Modules/Engagement/Http/Controllers/Web/PublicReviewController.php`, `app/Modules/Engagement/Http/Controllers/Api/PublicReviewController.php`, `app/Modules/Engagement/resources/views/reviews/index.blade.php`, `app/Modules/Engagement/resources/views/slots/{reviews,card-rating}.blade.php`, `app/Modules/Engagement/resources/views/components/stars.blade.php`
- Modify (Architect, Samuel): `Contracts/PublicProfileSlots.php` (konstanta `KARTU_RATING = 'kartu-rating'`, `extendCardQuery(Closure $callback): void`, `cardQueryExtensions(): list<Closure>`), `Support/PublicProfileSlotRegistry.php`, `Services/PublicArchitectService.php` (`cardQuery()` menerapkan ekstensi), `Models/ArchitectProfile.php` (`reviews(): HasMany` `Review`/`architect_id`), `resources/views/components/architect-card.blade.php` (render slot `kartu-rating`), `Http/Resources/PublicArchitectResource.php` (`rating_average`, `rating_count` via `whenHas`), README Architect
- Modify (Engagement): `ReviewService` (`summaryFor`, `latestPublished`, `paginatePublished`), `EngagementServiceProvider` (slot `ULASAN`, `KARTU_RATING`, ekstensi card query, composer slot `reviews`), rute web & API, README, `docs/testing/Engagement.md`
- Test: `tests/Feature/Engagement/RatingDisplayTest.php`, `tests/Feature/Engagement/PublicReviewApiTest.php`, `tests/Feature/Architect/PublicProfileSlotsTest.php`

**Interfaces:**
- `PublicProfileSlots::extendCardQuery(Closure(Builder<ArchitectProfile>): void $callback): void`; `cardQueryExtensions(): list<Closure>`. `cardQuery()` memanggil setiap ekstensi setelah `with`/`withCount` yang ada (dipakai otomatis oleh `/arsitek` dan tab Arsitek `/cari`).
- Ekstensi Engagement: `$q->withAvg(['reviews as rating_average' => fn ($r) => $r->published()], 'rating')->withCount(['reviews as rating_count' => fn ($r) => $r->published()])`.
- `final class RatingSummary` (readonly): `float $average` (0.0 bila kosong), `int $count`, `array<int,int> $distribution` (kunci 5..1); `averageLabel(): string` (`number_format($average, 1, ',', '.')`, mis. "4,5").
- `ReviewService`: `summaryFor(ArchitectProfile): RatingSummary` (satu query GROUP BY rating, published); `latestPublished(ArchitectProfile, int $limit): Collection` (`with('client')`, terbaru); `paginatePublished(ArchitectProfile): LengthAwarePaginator` (`pagination.per_page`).
- Slot `ulasan` (`engagement::slots.reviews`, composer mengisi `$summary`, `$reviews` (`profile_reviews_limit`), `$canWrite`, `$ownReview`): judul "Ulasan dan Peringkat"; `<x-engagement::stars :value>` + "{averageLabel} dari 5 · {count} ulasan"; batang distribusi 5→1 (CSS, `aria-label="5 bintang: 3 ulasan"`); daftar ulasan (nama `ReviewerName::short`, bintang, tanggal, komentar); "Lihat semua ulasan" → `engagement.reviews.index` bila count > limit; tombol "Tulis ulasan"/"Ubah ulasan Anda" bila `$canWrite`; kosong → "Belum ada ulasan untuk arsitek ini." (bagian tetap tampil).
- Slot `kartu-rating`: count > 0 → bintang kecil + "4,5 (2)"; selain itu "Belum ada ulasan" (teks redup).
- Web `engagement.reviews.index` (`shared::layouts.public`): arsitek tidak publik → 404; breadcrumb ke profil; ringkasan + daftar berpaginasi.
- API publik GET `architects/{architectProfile}/reviews` → `ReviewResource::collection` (tanpa `hidden_reason`, tanpa `client_id`) + `meta.summary` `{average, count, distribution}`; 404 arsitek tidak publik.

- [ ] **Step 1: Tulis test yang gagal**
  - `RatingDisplayTest`: `test_profile_shows_summary_distribution_and_latest_reviews` (rating 5 dan 4 → "4,5 dari 5 · 2 ulasan", nama "Budi S."); `test_hidden_review_excluded_from_average_and_list`; `test_profile_limit_and_see_all_link` (4 ulasan, limit 3); `test_architect_card_shows_rating_on_index_and_search` (`/arsitek` dan `/cari?type=architects` memuat "4,5 (2)"); `test_card_without_reviews_shows_placeholder`; `test_write_button_only_for_eligible_client`; `test_public_reviews_page_paginates_and_404_for_non_visible_architect`; `test_index_profile_and_search_have_no_n_plus_one` (`Model::preventLazyLoading()`).
  - `PublicReviewApiTest`: `test_lists_published_reviews_with_summary` (`meta.summary.count === 2`, `assertJsonMissingPath('data.0.hidden_reason')`), `test_404_for_non_visible_architect`; `test_search_architects_api_has_rating_fields` (`data.0.rating_average`).
  - `PublicProfileSlotsTest::test_card_query_extensions_are_applied` (ekstensi menambah `withCount` palsu → atribut ada di model `cardQuery()->first()`).
- [ ] **Step 2:** `php artisan test --filter="RatingDisplayTest|PublicReviewApiTest|PublicProfileSlotsTest"` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `ArchitectSearchTest`, `PublicProfileWebTest`). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README Architect: `extendCardQuery`, slot `kartu-rating`, relasi `reviews`; README Engagement: FR-11 → "Selesai" + berkas test, P-15/P-16. `docs/testing/Engagement.md` `EG-16`…`EG-21`.
- [ ] **Step 6: Commit** (dua commit): `[Architect] perluasan cardQuery dan slot kartu-rating untuk profil publik` lalu `[Engagement] ringkasan rating di profil, kartu arsitek, dan daftar ulasan publik (FR-11)`

---

### Task 11: [Engagement] Admin moderasi ulasan: sembunyikan dan pulihkan (FR-14 ulasan) + sidebar

**Files:**
- Create: `app/Modules/Engagement/Services/ReviewModerationService.php`, `app/Modules/Engagement/Http/Requests/{HideReviewRequest,AdminReviewIndexRequest}.php`, `app/Modules/Engagement/Http/Controllers/Web/Admin/ReviewModerationController.php`, `app/Modules/Engagement/Http/Controllers/Api/Admin/ReviewModerationController.php`, `app/Modules/Engagement/resources/views/admin/reviews/index.blade.php`
- Modify: rute web & API, `app/Modules/Shared/resources/views/partials/admin-sidebar.blade.php` (**Shared**), README, `docs/testing/Engagement.md`
- Test: `tests/Feature/Engagement/ReviewModerationTest.php`

**Interfaces:**
- `ReviewModerationService`: `hide(Review $review, User $admin, string $reason): Review` (transaksi + `lockForUpdate`; hanya `Published`, selain itu `ValidationException(['status' => 'Hanya ulasan yang tampil yang bisa disembunyikan.'])`; isi `hidden_*`); `restore(Review $review): Review` (hanya `Hidden` → `Published`, kosongkan `hidden_*`; selain itu `['status' => 'Hanya ulasan yang disembunyikan yang bisa dipulihkan.']`); `paginateForAdmin(?string $search, ?ReviewStatus $status, ?int $rating): LengthAwarePaginator` (cari komentar, nama klien, nama arsitek via `LikePattern`; `with(['client','architectProfile.user','hider'])`; terbaru); `countByStatus(): array<string,int>` (`published`, `hidden`, `all`).
- `HideReviewRequest`: `reason` required|string|max:1000, "Alasan wajib diisi.". `AdminReviewIndexRequest`: `search`, `status` (in:published,hidden,all; bawaan `published`), `rating` nullable|integer|between:1,5.
- Web `engagement.admin.reviews.index` (`shared::layouts.admin`, judul "Moderasi Ulasan"): tab Tampil/Disembunyikan/Semua + jumlah, cari "Cari isi ulasan, nama klien, atau arsitek…", filter rating; baris: bintang, komentar lengkap, klien (nama lengkap — admin), arsitek (tautan `admin.architects.show`), tanggal, status; aksi "Sembunyikan" (`<x-modal>` alasan per baris, dibuka ulang bila galat `reason` untuk id yang sama via `old('review_id')`) / "Pulihkan" + alasan & waktu disembunyikan. Flash "Ulasan disembunyikan dari publik.", "Ulasan dipulihkan.".
- Sidebar (Shared) `$teamMenu`: tambah `['Moderasi Ulasan', 'engagement.admin.reviews.index', 'star', 'engagement.admin.reviews*']` setelah "Konsultasi".
- API: GET `admin/reviews` (`ReviewResource` + `client` & `hidden_reason`), POST `{id}/hide` → "Ulasan disembunyikan.", POST `{id}/restore` → "Ulasan dipulihkan.".

- [ ] **Step 1: Tulis test yang gagal** (`ReviewModerationTest`): `test_hide_removes_review_from_profile_and_average`; `test_author_sees_hidden_reason_on_edit_form`; `test_hide_requires_reason_and_reopens_modal`; `test_double_hide_or_restore_published_fails_with_status_error`; `test_restore`; `test_index_tabs_search_and_rating_filter`; `test_guest_redirected_and_non_admin_403`; `test_api_hide_restore_422_401_403`; `test_sidebar_marks_review_moderation_active` (`assertSee('href="'.route('engagement.admin.reviews.index').'" class="admin-nav__link is-active" aria-current="page"', false)`).
- [ ] **Step 2:** `php artisan test --filter=ReviewModerationTest` → FAIL.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php artisan test` → semua lulus (termasuk `PanelLayoutTest`). Pint bersih. `php artisan view:cache && php artisan view:clear`.
- [ ] **Step 5:** README: FR-14 (moderasi ulasan) → "Selesai" + berkas test, P-14. `docs/testing/Engagement.md` `EG-22`…`EG-26`.
- [ ] **Step 6: Commit** (dua commit): `[Shared] menu admin Moderasi Ulasan` lalu `[Engagement] moderasi ulasan oleh admin: sembunyikan dan pulihkan (FR-14)`

---

### Task 12: [Consultation] [Engagement] Seeder demo, dokumentasi tim, K-15, dan verifikasi akhir

**Files:**
- Create: `app/Modules/Consultation/database/seeders/ConsultationDemoSeeder.php`, `app/Modules/Engagement/database/seeders/EngagementDemoSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php` (urutan §3a: …`CatalogDemoSeeder`, `PortfolioSeeder`, `ConsultationDemoSeeder`, `EngagementDemoSeeder`), `docs/PANDUAN-TIM.md`, `docs/MODULES.md`, `docs/decisions.md` (K-15 = tabel Keputusan perencana; K-01 "Belum ditentukan" 1–2 → dijawab K-15 P-02/P-03; K-02 "Belum ditentukan" 1 → K-15 P-06; usulan event `ConsultationCompleted` untuk CLAUDE.md §3.6), `docs/TemanArsitek.postman_collection.json` (folder "Consultation v1", "Engagement v1"), README Consultation & Engagement (bagian seeder, status FR akhir)
- Test: `tests/Feature/Consultation/ConsultationDemoSeederTest.php`, `tests/Feature/Engagement/EngagementDemoSeederTest.php`, `tests/Feature/Auth/SeederTest.php`

**Interfaces:**
- `ConsultationDemoSeeder` (hanya akun `AuthSeeder`; paket dari `CatalogDemoSeeder`; idempoten: dilewati bila klien demo sudah punya konsultasi; setiap konsultasi + pesan dalam `DB::transaction`; status ditulis langsung lewat model milik modul sendiri):
  1. `klien@` ↔ `arsitek@`, paket "Konsultasi Desain 60 Menit", topik "Renovasi dapur rumah tipe 45", `completed`, 6 pesan (klien/arsitek bergantian + sistem penutup).
  2. `klien@` ↔ `arsitek1@`, "Konsultasi Online 45 Menit", topik "Rumah tumbuh di lahan 6 x 15 m", `active`, 4 pesan, pesan terakhir dari arsitek belum dibaca klien.
  3. `klien@` ↔ `arsitek@`, topik "Desain fasad rumah dua lantai", `requested`, 1 pesan.
  4. `klien1@` ↔ `arsitek@`, topik "Konsultasi tata letak kos-kosan", `awaiting_payment`.
  5. `klien2@` ↔ `arsitek1@`, topik "Rumah di Lembang", `rejected` ("Jadwal saya penuh bulan ini.").
  6. `klien3@` ↔ `arsitek@`, topik "Perluasan kamar tidur", `completed`.
  7. `klien4@` ↔ `arsitek1@`, topik "Desain carport", `completed`.
  8–9. `klien@` Tanya Singkat: `cost` dengan `arsitek@`, `permit` tanpa arsitek.
- `EngagementDemoSeeder` (idempoten `firstOrCreate`/`updateOrCreate`): favorit `klien@` → desain "Rumah Tropis Dua Lantai Dago", "Rumah Kontemporer Cimahi", arsitek `arsitek@`; `klien1@` → arsitek `arsitek@` (4 favorit). Ulasan: `klien@` → `arsitek@` 5 "Penjelasannya jelas dan sabar, saran tata letak dapurnya langsung bisa dipakai."; `klien3@` → `arsitek@` 4 "Responsif dan detail, hanya jadwalnya agak padat."; `klien4@` → `arsitek1@` 2 "Hubungi saya di 0812xxxx untuk desain lebih murah." **disembunyikan** admin dengan alasan "Memuat nomor telepon pribadi." (3 ulasan).
- PANDUAN-TIM: header "Terakhir diperbarui: Iterasi 5 (2026-12-04)"; bagian "Setelah PR iterasi 5 di-merge" (`git merge origin/main`, `composer dump-autoload`, `php artisan migrate` — 4 migrasi baru; `db:seed` hanya DB lokal); akun demo + data konsultasi/ulasan; **untuk Azra**: `ConsultationBilling` (`findAwaitingPayment`, `markPaid`, `price`, DP 50%), event `ConsultationRequested`/`ConsultationAnswered`/`ConsultationCompleted`, rute sementara `consultation.admin.mark-paid` yang dihapus saat `Payment` rilis, flag `consultation.require_payment`, cara mendaftarkan `ReviewEligibilityCheck` untuk pesanan selesai; kontrak `PublicProfileSlots::extendCardQuery()` + slot `kartu-rating`; tabel rute iterasi 5; menu klien di topbar publik.
- MODULES.md: baris Consultation (`/tanya-singkat`, `/konsultasi`, `/arsitek/konsultasi`, `/admin/konsultasi`; API `/api/v1/consultation`) dan Engagement (`/favorit`, `/arsitek/{id}/ulasan`, `/admin/ulasan`; API `/api/v1/engagement`); psr-4; urutan seeder.

- [ ] **Step 1: Tulis test yang gagal**
  - `ConsultationDemoSeederTest::test_seeds_demo_consultations` (jalankan `AuthSeeder`, `ArchitectProfileSeeder`, `LocationSeeder`, `CategorySeeder`, `CatalogDemoSeeder`, `ConsultationDemoSeeder` dengan `Storage::fake('public')`) → 9 konsultasi (7 paid, 2 quick), status sesuai daftar, `klien@` punya 1 pesan belum dibaca di konsultasi aktif; `test_is_idempotent`.
  - `EngagementDemoSeederTest::test_seeds_favorites_and_reviews` → 4 favorit, 3 ulasan, ringkasan `arsitek@` = "4,5" dari 2 ulasan; `test_is_idempotent`; `test_demo_client_can_log_in_and_see_data` (klien@ → `/konsultasi` memuat "Rumah tumbuh di lahan 6 x 15 m" + badge "1 baru"; `/favorit` memuat "Rumah Tropis Dua Lantai Dago").
  - `SeederTest::test_database_seeder_seeds_consultation_and_engagement`: `$this->seed()` → `Consultation::count() === 9`, `Favorite::count() === 4`, `Review::published()->count() === 2`.
- [ ] **Step 2:** `php artisan test --filter="DemoSeederTest|SeederTest"` → FAIL.
- [ ] **Step 3:** Implementasikan seeder + `DatabaseSeeder`; `composer dump-autoload`.
- [ ] **Step 4:** Perbarui dokumen (PANDUAN-TIM, MODULES, decisions K-15 + catatan K-01/K-02, Postman, README akhir).
- [ ] **Step 5: Verifikasi akhir (tanpa perintah DB MySQL)**
  - `php artisan test` → semua lulus, jumlah ≥ baseline + test baru, 0 gagal.
  - `./vendor/bin/pint --test` → PASS. `composer dump-autoload -o` → tanpa peringatan psr-4.
  - `php artisan route:cache && php artisan route:list --except-vendor && php artisan route:clear` → semua rute di Global Constraints ada; `/arsitek/konsultasi` dan `/arsitek/{id}/ulasan` tidak bentrok dengan `/arsitek/{architectProfile}`.
  - `php artisan view:cache && php artisan view:clear` → sukses.
  - `grep -rn "verification_status.*verified\|'is_active', true" app/Modules/Consultation app/Modules/Engagement` → kosong (visibilitas lewat scope).
  - `grep -rn "innerHTML" public/js/consultation-chat.js` → kosong.
  - **Jangan** menjalankan `migrate`/`db:seed`. Tulis di deskripsi PR daftar perintah untuk Samuel (setelah cek `.env`: `DB_HOST=127.0.0.1`, `DB_DATABASE=teman_arsitek_samuel`): `composer dump-autoload`, `php artisan migrate` (4 migrasi baru `Ran`), `php artisan migrate:rollback --step=4 && php artisan migrate` (cek `down()`), `php artisan migrate:fresh --seed` (DB lokal saja); cek manual desktop + 360 px: profil `arsitek@` (tombol konsultasi/Tanya Singkat/favorit, ulasan 4,5), `/tanya-singkat` (kuota), `/konsultasi` (klien@), chat aktif di dua peramban (klien@ dan arsitek1@, pesan muncul ≤ 10 detik), `/arsitek/konsultasi` (terima/tolak), `/admin/konsultasi` (tandai DP), `/favorit`, `/arsitek/{id}/ulasan`, `/admin/ulasan`, `/cari?type=architects` (rating di kartu). Setelah dicek, baris `Menunggu cek manual` diubah menjadi `Lulus`.
- [ ] **Step 6: Commit** (dua commit): `[Engagement] seeder favorit dan ulasan demo` (berkas Engagement + test-nya) lalu `[Consultation] seeder konsultasi demo, panduan tim iterasi 5, dan K-15` (sisanya)

---

## Catatan untuk PR `samuel → main`

- Modul milik Sandro (`Consultation`, `Engagement`, dan perubahan kecil `Catalog` P-12) dikerjakan atas dasar K-12 → **review wajib Sandro**. `Consultation` P-05/P-06 dan `ConsultationBilling` → **review Azra** (kaitan `Payment`). Perubahan `Shared` (menu klien, menu arsitek, sidebar admin, ikon) → review ketiga pemilik. Perubahan `Architect` (kontrak slot, relasi `reviews`, resource) → Samuel.
- Event baru `ConsultationCompleted` diusulkan untuk CLAUDE.md §3.6 (PR terpisah, tiga pemilik).
- Rute `consultation.admin.mark-paid` bersifat sementara (P-05); dihapus saat `Payment` menyediakan verifikasi DP.
- Sandro: K-15 berstatus Menunggu; P-01–P-03 (Tanya Singkat), P-11 (favorit dua jenis), P-13 (kelayakan ulasan) paling perlu dikonfirmasi untuk TA.
