# Modul Engagement

- **Pemilik:** Sandro Dellino (NIM 707012400005); dikerjakan Samuel atas dasar K-12
- **Namespace:** `App\Modules\Engagement` · **View:** `engagement::` · **Provider:** `EngagementServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf`
- **Rencana:** `docs/plans/2026-12-04-iterasi5-konsultasi-ulasan.md` (iterasi 5). Seluruh FR modul ini selesai: favorit, tulis/ubah ulasan, rata-rata dan daftar ulasan publik, moderasi admin, dan seeder demo. Keputusan ada di K-15 (`docs/decisions.md`).

## Rute

| Nama | Method & URI | Middleware | Keterangan |
|---|---|---|---|
| `engagement.favorites.index` | GET `/favorit` (`?type=designs\|architects`) | `auth`, `role:client` | "Favorit Saya": tab Desain (bawaan)/Arsitek dengan jumlah, urut terbaru disimpan; item yang tidak lagi publik tidak tampil dan dihitung pada info "{n} item tersimpan tidak lagi tersedia untuk publik..."; `type` tidak dikenal dialihkan ke rute tanpa query |
| `engagement.favorites.designs.store` / `.destroy` | POST / DELETE `/favorit/desain/{design}` | `auth`, `role:client` | Simpan (404 bila desain tidak publik) / hapus; idempoten; kembali ke halaman asal |
| `engagement.favorites.architects.store` / `.destroy` | POST / DELETE `/favorit/arsitek/{architectProfile}` | `auth`, `role:client` | Sama untuk arsitek (404 bila tidak publik) |

API (`auth.token` + `role:client`), prefiks `/api/v1/engagement`:

| Method & URI | Keterangan |
|---|---|
| GET `favorites?type=designs\|architects` | Terpaginasi; desain memakai `DesignSummaryResource`, arsitek `PublicArchitectResource`; `meta.counts` = `{designs, architects, unavailable}`; `type` tidak dikenal 422 |
| POST `favorites/designs/{design}` | 201 `{"message":"Disimpan ke favorit.","data":{"favorited":true,"count":n}}`; 404 bila tidak publik |
| DELETE `favorites/designs/{design}` | 200 `favorited:false`; idempoten |
| POST / DELETE `favorites/architects/{architectProfile}` | Sama untuk arsitek |

## Tombol favorit (P-11, P-12, P-18)

- Partial `engagement::partials.favorite-button` (variabel `$target`: `Design` atau `ArchitectProfile`); view composer di `EngagementServiceProvider` mengisi `$isFavorited`, `$favoritesCount`, `$canFavorite`. Klien melihat form simpan/hapus ("Simpan ke Favorit" / "Tersimpan di Favorit", `aria-pressed`), tamu melihat tautan login "Masuk untuk menyimpan", peran lain tidak melihat apa pun. "Disimpan {n} kali" tampil bila n > 0.
- Profil arsitek: view slot `engagement::slots.profile-favorite` didaftarkan ke slot `profil-aksi` (`PublicProfileSlots`) dan tampil setelah tombol konsultasi; di pratinjau tombol nonaktif.
- Detail desain (milik `Catalog`): `@include('engagement::partials.favorite-button', ['target' => $design])` pada kartu "Dirancang oleh" (P-12, satu pemilik).
- Tombol tidak dipasang pada kartu daftar agar tidak menimbulkan N+1.
- Catatan (ditunda): tautan "Masuk untuk menyimpan" bagi tamu mengarah ke `/login` polos sehingga tujuan semula hilang setelah masuk; memperbaikinya butuh perubahan di modul `Auth`.
- Catatan: GET `/api/v1/engagement/admin/reviews` tanpa parameter `status` mengembalikan semua status (bukan hanya `published`); kirim `status=published` atau `status=hidden` untuk menyaring.

## Tabel milik modul

- `favorites`: `id`, `user_id` (FK `users`, cascade), `design_id` (FK `designs`, nullable, cascade), `architect_id` (FK `architect_profiles`, nullable, cascade), timestamps; unik `[user_id, design_id]` dan `[user_id, architect_id]`. Tepat satu dari `design_id`/`architect_id` terisi. Model `Favorite` tanpa mass assignment (service memakai `forceFill`).
- `reviews`: `id`, `client_id` (FK `users`, cascade), `architect_id` (FK `architect_profiles`, cascade), `rating` (1-5), `comment`, `status` (`published`/`hidden`, bawaan `published`), `hidden_reason`, `hidden_at`, `hidden_by` (FK `users`, nullOnDelete), timestamps; unik `[client_id, architect_id]`; indeks `[architect_id, status, created_at]`. Model `Review` hanya mengizinkan mass assignment `rating` dan `comment`; `client_id`/`architect_id` diisi service lewat `forceFill`.

## Ulasan (FR-11, P-13, P-14, P-15)

| Nama | Method & URI | Middleware | Keterangan |
|---|---|---|---|
| `engagement.reviews.index` | GET `/arsitek/{architectProfile}/ulasan` | publik | Ringkasan rating + daftar ulasan tampil berpaginasi (`pagination.per_page`); 404 bila arsitek tidak publik |
| `engagement.reviews.edit` | GET `/arsitek/{architectProfile}/ulasan/tulis` | `auth`, `role:client` | Form peringkat (5 radio "1 bintang"..."5 bintang", tanpa JS) + komentar; `{architectProfile}` = id profil arsitek. 404 bila arsitek tidak publik, 403 + pesan bila belum layak; ulasan tersembunyi menampilkan alasan |
| `engagement.reviews.save` | PUT `/arsitek/{architectProfile}/ulasan` | `auth`, `role:client` | Membuat/mengubah satu ulasan per klien-arsitek; kembali ke profil publik dengan "Ulasan disimpan. Terima kasih!" |

API publik: GET `/api/v1/engagement/architects/{architectProfile}/reviews` -> `ReviewResource::collection` terpaginasi (hanya ulasan tampil; tanpa `hidden_reason`/`client_id`) dengan `meta.summary` = `{average, count, distribution}` (kunci distribusi 5..1); 404 bila arsitek tidak publik.

### Tampilan rating (P-14, P-15, P-16)

- Slot profil `ulasan` (`engagement::slots.reviews`): judul "Ulasan dan Peringkat", bintang + "4,5 dari 5 · 2 ulasan", batang distribusi 5 sampai 1, `profile_reviews_limit` (3) ulasan terbaru dengan nama disingkat, tautan "Lihat semua ulasan" bila lebih banyak, tombol "Tulis ulasan"/"Ubah ulasan Anda" hanya bila klien layak. Bagian tetap tampil dengan "Belum ada ulasan untuk arsitek ini." bila kosong. View composer memakai satu query ringkasan (`ReviewService::summaryFor`, GROUP BY rating) dan satu query ulasan terbaru (`with('client')`).
- Slot kartu `kartu-rating` (`engagement::slots.card-rating`): "4,5 (2)" atau "Belum ada ulasan". Datanya dari ekstensi kueri kartu (`PublicProfileSlots::extendCardQuery`): `withAvg` (`rating_average`) dan `withCount` (`rating_count`) khusus ulasan `published`, sehingga dipakai otomatis oleh `/arsitek`, tab Arsitek `/cari`, Favorit Saya, dan API. Agregat di-cast `(float)`/`(int)` karena MySQL mengembalikan AVG sebagai string; `PublicArchitectResource` mengirim `rating_average` (dibulatkan 1 desimal) dan `rating_count`.
- Kartu desain tidak menampilkan rating; filter/urut berdasarkan rating tidak dibuat (K-03). Gaya di `public/style/engagement.css` (dimuat lewat `@pushOnce('styles')` oleh komponen `engagement::stars`).

API (`auth.token` + `role:client`): PUT `/api/v1/engagement/reviews/architects/{architectProfile}` dengan `rating` (1-5) dan `comment` (10-1000 karakter) -> 201 (baru) / 200 (diubah) `ReviewResource`; 403 bila belum layak; 404 bila arsitek tidak publik; 422 validasi. `reviewer_name` selalu disingkat ("Budi Santoso Wijaya" -> "Budi W."), `hidden_reason` hanya terlihat oleh penulis dan admin.

### Moderasi ulasan oleh admin (FR-14, P-14)

| Nama | Method & URI | Middleware | Keterangan |
|---|---|---|---|
| `engagement.admin.reviews.index` | GET `/admin/ulasan` | `auth`, `role:admin` | Tab Tampil (bawaan)/Disembunyikan/Semua + jumlah, cari komentar/nama klien/nama arsitek, filter `rating` 1-5; filter tidak valid dialihkan ke daftar tanpa query. Menu sidebar admin "Moderasi Ulasan" (Shared) |
| `engagement.admin.reviews.hide` | POST `/admin/ulasan/{id}/sembunyikan` | `auth`, `role:admin` | `reason` wajib (maks `engagement.review_max_length`); modal per baris terbuka ulang bila galat (`review_id`) |
| `engagement.admin.reviews.restore` | POST `/admin/ulasan/{id}/pulihkan` | `auth`, `role:admin` | Mengosongkan `hidden_*` |

API (`auth.token` + `role:admin`): GET `/api/v1/engagement/admin/reviews` (`status` published/hidden/all, `search`, `rating`; `AdminReviewResource` = `ReviewResource` + `client` + `hidden_at`), POST `.../{id}/hide` (`reason`) -> "Ulasan disembunyikan.", POST `.../{id}/restore` -> "Ulasan dipulihkan.". `ReviewModerationService` memakai transaksi + `lockForUpdate` dan membaca ulang status; transisi yang tidak sah memberi galat validasi `status` (422). Ulasan tersembunyi keluar dari profil publik dan semua agregat rating; penulis melihat alasannya di form ulasan dan tetap bisa mengubah isinya tanpa mengembalikan status.

### Kontrak kelayakan `ReviewEligibilityCheck`

- Klien boleh menulis bila: berperan klien, arsitek publik, dan (sudah punya ulasan **atau** salah satu check bertag mengizinkan). Mengubah ulasan yang sudah ada tidak mengubah status moderasinya.
- Implementasi bawaan: `Consultation\Support\CompletedConsultationReviewCheck` (konsultasi berbayar `completed` klien-arsitek), didaftarkan di `ConsultationServiceProvider::register()`.
- Implementasi kedua: `Booking\Support\CompletedBookingReviewCheck` (pesanan `completed` klien-arsitek, P-18), didaftarkan di `BookingServiceProvider::register()`. Kelayakan ulasan jadi: konsultasi berbayar selesai **atau** pesanan selesai. Pesan penolakan (`ReviewEligibility::denyMessage()`): "Ulasan hanya bisa diberikan setelah Anda menyelesaikan konsultasi berbayar atau pesanan dengan arsitek ini." Test: `tests/Feature/Booking/BookingReviewEligibilityTest.php`.
- Modul lain cukup mengimplementasikan `App\Modules\Engagement\Contracts\ReviewEligibilityCheck` dan mendaftarkannya di `register()` providernya sendiri tanpa mengubah `Engagement`:

```php
$this->app->tag([PesananSelesaiReviewCheck::class], ReviewEligibilityCheck::TAG);
```

## Seeder demo

`EngagementDemoSeeder` (`database/seeders/`, dipanggil `DatabaseSeeder` setelah `ConsultationDemoSeeder`) memakai akun `AuthSeeder` dan desain `CatalogDemoSeeder`. Tiap baris dicari dulu lewat kunci uniknya lalu dibuat dengan `forceFill` (C10), sehingga aman diulang dan ulasan yang sudah ada tidak ditimpa.

| Data | Isi |
|---|---|
| Favorit (4) | `klien@` menyimpan desain "Rumah Tropis Dua Lantai Dago" dan "Rumah Kontemporer Cimahi" serta arsitek `arsitek@`; `klien1@` menyimpan arsitek `arsitek@` |
| Ulasan tampil (2) | `klien@` memberi `arsitek@` bintang 5; `klien3@` memberi `arsitek@` bintang 4 (rata-rata "4,5" dari 2 ulasan) |
| Ulasan tersembunyi (1) | `klien4@` memberi `arsitek1@` bintang 2 berisi nomor telepon; disembunyikan admin dengan alasan "Memuat nomor telepon pribadi." |

Ulasan `klien@` dan `klien3@` sejalan dengan konsultasi `completed` pada `ConsultationDemoSeeder`.

## Event

Tidak ada yang ditetapkan.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-09 Favorit | Selesai | `tests/Feature/Engagement/FavoriteTest.php`, `FavoriteApiTest.php`, `tests/Unit/Engagement/EngagementEnumsTest.php` |
| FR-11 Ulasan & peringkat | Selesai (tulis/ubah, rata-rata, daftar publik; moderasi = FR-14 di bawah) | `tests/Feature/Engagement/ReviewTest.php`, `ReviewApiTest.php`, `ReviewEligibilityTest.php`, `RatingDisplayTest.php`, `PublicReviewApiTest.php`, `tests/Unit/Engagement/ReviewerNameTest.php` |
| FR-14 (moderasi ulasan) | Selesai (admin menyembunyikan/memulihkan ulasan, P-14) | `tests/Feature/Engagement/ReviewModerationTest.php` |

## Keputusan terkait

K-05 (ulasan setelah proyek selesai muncul di alur Azra), K-15 (P-11 sampai P-16). Lihat `docs/decisions.md`.
