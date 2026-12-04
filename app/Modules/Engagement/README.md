# Modul Engagement

- **Pemilik:** Sandro Dellino (NIM 707012400005); dikerjakan Samuel atas dasar K-12
- **Namespace:** `App\Modules\Engagement` · **View:** `engagement::` · **Provider:** `EngagementServiceProvider`
- **Dokumen TA:** `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf`
- **Rencana:** `docs/plans/2026-12-04-iterasi5-konsultasi-ulasan.md` (iterasi 5). Saat ini tersedia favorit (Task 8); ulasan dan moderasinya menyusul (Task 9–10).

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

## Tabel milik modul

- `favorites`: `id`, `user_id` (FK `users`, cascade), `design_id` (FK `designs`, nullable, cascade), `architect_id` (FK `architect_profiles`, nullable, cascade), timestamps; unik `[user_id, design_id]` dan `[user_id, architect_id]`. Tepat satu dari `design_id`/`architect_id` terisi. Model `Favorite` tanpa mass assignment (service memakai `forceFill`).
- `reviews` (belum dibuat; Task 9).

## Event

Tidak ada yang ditetapkan.

## Status FR

| FR | Status | Bukti test |
|---|---|---|
| FR-09 Favorit | Selesai | `tests/Feature/Engagement/FavoriteTest.php`, `FavoriteApiTest.php`, `tests/Unit/Engagement/EngagementEnumsTest.php` |
| FR-11 Ulasan & peringkat | Belum | - |
| FR-14 (moderasi ulasan) | Belum | - |

## Keputusan terkait

K-05 (ulasan setelah proyek selesai muncul di alur Azra), K-15 (P-11 favorit, P-12). Lihat `docs/decisions.md`.
