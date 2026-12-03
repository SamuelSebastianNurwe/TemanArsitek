# Modul Consultation

- **Pemilik:** Sandro Dellino (NIM 707012400005); dikerjakan Samuel atas dasar K-12
- **Namespace:** `App\Modules\Consultation` · **View:** `consultation::` · **Provider:** `ConsultationServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf`
- **Rencana:** `docs/plans/2026-12-04-iterasi5-konsultasi-ulasan.md` (iterasi 5). Saat ini baru **skema, enum, model, dan factory** (Task 1); rute, service, dan halaman menyusul.

## Rute

| Nama | Method & URI | Middleware | Keterangan |
|---|---|---|---|
| `consultation.quick.create` | GET `/tanya-singkat` (`?arsitek={id}`) | `auth`, `role:client` | Form Tanya Singkat + sisa kuota; arsitek harus publik (404) |
| `consultation.quick.store` | POST `/tanya-singkat` | `auth`, `role:client` | Kirim pertanyaan; dijawab sistem |

API (`auth.token`, `role:client`), prefiks `/api/v1/consultation`:

| Method & URI | Keterangan |
|---|---|
| GET `quick-questions/quota` | `{limit, used, remaining, renews_at}` |
| POST `quick-questions` | `topic`, `question`, `architect_id?` → 201 `ConsultationResource` + `messages`; 422 bila kuota habis |

## Tanya Singkat (P-01 s.d. P-03)

- Klien memilih topik (`QuickTopic`) dan menulis pertanyaan; `QuickQuestionService::ask` langsung membuat konsultasi `quick`/`answered` dengan 2 pesan (pertanyaan klien + jawaban `system` dari `config('teman_arsitek.consultation.quick_answers')`).
- Bila `architect_id` diberikan (arsitek publik) dan arsitek punya paket konsultasi aktif, jawaban ditambah ajakan konsultasi berbayar dengan harga termurah.
- Kuota 5 pertanyaan per klien per 30 hari bergulir (`quick_limit`, `quick_period_days`); `QuickQuota` menyimpan `limit`, `used`, `remaining`, `renewsAt`. Pemeriksaan dilakukan dalam transaksi dengan `lockForUpdate` pada baris `users` klien.
- Setelah kirim, web sementara kembali ke form (`?arsitek=` dipertahankan); Task 6 mengalihkan ke `consultation.show`.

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

`ConsultationType` (`quick`, `paid`), `ConsultationStatus` (7 status; `isOpen()`, `acceptsMessages()`, `openStatuses()`), `MessageSenderRole`, `QuickTopic` (6 topik Tanya Singkat). Semua punya `label()`; status dan peran pengirim punya `badgeVariant()`.

## Aturan data

- **P-04 salinan harga:** `package_name` dan `price` disalin dari paket konsultasi (`ServicePackage::name`, `price_min`) saat diajukan. Paket boleh diubah atau dihapus kemudian (`service_id` menjadi null) tanpa mengubah dasar tagihan. `Consultation::downPayment()` = `intdiv(price * 50, 100)` memakai konstanta sementara `DOWN_PAYMENT_PERCENT` sampai `Payment` menyediakan `payment.down_payment_percent`.
- **P-09 kolom baca:** belum-dibaca dihitung dari `*_last_read_message_id`: jumlah pesan dengan `sender_role` berbeda dari peran penonton (pesan `system` dihitung sebagai pihak lain) dan `id` lebih besar dari penanda. Pakai scope `withUnreadFor($user)` (atribut `unread_count`).
- Model `Consultation` tidak memakai mass assignment (`$fillable = []`); service mengisi kolom lewat `forceFill`. `ConsultationMessage` hanya `body` yang boleh di-fill.
- `isParticipant()`/`viewerRole()`: klien = pemilik; arsitek = pemilik profil, hanya untuk jenis `paid`. Admin dan pihak lain bukan peserta.

## Event

`ConsultationRequested`, `ConsultationAnswered` (belum dibuat); `ConsultationCompleted` diusulkan di rencana iterasi 5.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-10 Klien mengajukan konsultasi | Sebagian (skema + model) | `tests/Feature/Consultation/ConsultationSchemaTest.php`, `tests/Unit/Consultation/ConsultationEnumsTest.php` |
| K-01 Tanya Singkat gratis (jawaban template + kuota) | Selesai (tampilan jawaban di Task 6) | `tests/Feature/Consultation/QuickQuestionServiceTest.php`, `QuickQuestionWebTest.php`, `QuickQuestionApiTest.php` |
| FR-13 Arsitek menanggapi + ubah status, percakapan | Belum | - |

## Keputusan terkait

K-01 (konsultasi). Lihat `docs/decisions.md`.
