# Iterasi 2 — Profil Arsitek & Verifikasi Admin: Rencana Implementasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Arsitek bisa melengkapi profil dan mengajukan verifikasi; admin bisa meninjau, menyetujui/menolak (dengan alasan + log), dan mengaktifkan/menonaktifkan akun — lewat web (tampilan sesuai desain hi-fi) dan API JSON.

**Architecture:** Pola iterasi 1: controller web (sesi) dan API (token `auth.token`) tipis, keduanya memanggil service yang sama (`ArchitectProfileService`, `VerificationService`, `UserAccountService`). Validasi di Form Request, kepemilikan/aturan target di Policy, peran lewat middleware `role:` di grup route, status lewat backed Enum. Pelanggaran aturan status dilempar sebagai `ValidationException::withMessages()` dari service (sudah dirender 422 JSON / `back()->withErrors()` oleh `bootstrap/app.php`), jadi tidak perlu kelas exception domain baru.

**Tech Stack:** Laravel 12, PHP 8.2, Blade + CSS biasa di `public/style` (tanpa build Vite), MySQL dev `teman_arsitek_samuel`, SQLite in-memory untuk tes, PHPUnit Feature test, Pint.

**Spec:** `docs/superpowers/specs/2026-11-25-iterasi2-profil-verifikasi-design.md` (baca §5 keputusan dan §6.9 tampilan sebelum mulai). Desain: `docs/desain/1-Prototype-HiFi/*.svg` (buka di browser).

## Global Constraints

- Semua teks yang dilihat pengguna & pesan validasi dalam Bahasa Indonesia; nama kelas/method/variabel Bahasa Inggris.
- Respons API berbentuk `{ "message": "...", "data": ... }`; daftar ber-pagination memakai format koleksi Laravel (`data`, `links`, `meta`) + `message`.
- Kode status: 200, 201, 401 (tanpa token), 403 (peran salah / bukan pemilik / profil terkunci), 404, 422.
- Gambar: disk `public`, DB simpan path relatif; `mimes:jpg,jpeg,png|max:5120`; direktori `architect-photos` (dari config).
- Tidak ada angka/string ajaib: batas dan nama direktori di `config/teman_arsitek.php`, status di Enum.
- Operasi multi-tabel atau tabel + file dalam `DB::transaction`; foto lama dihapus **setelah commit**, foto baru dihapus bila transaksi gagal.
- Eager loading + pagination (`config('teman_arsitek.pagination.per_page')` = 10); angka tab dari satu query agregat `GROUP BY`.
- Jangan ubah migration lama, jangan `migrate:fresh`, jangan ubah `.env`, jangan hapus berkas, jangan sentuh berkas Sandro/Azra (`resources/views/user/*`, `layout/*`, `admin/manajemenpemesanan|pembayaran|paketjasa|laporan`).
- `php artisan migrate`, `db:seed`, `storage:link` di DB dev hanya setelah Samuel mengizinkan; tes memakai SQLite in-memory jadi aman.
- Tiap task diakhiri `php artisan test` hijau dan commit kecil `feat(...)`/`test(...)`/`docs(...)` + baris `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Tampilan mengikuti `docs/desain/1-Prototype-HiFi` + token di spec §6.9. **Samuel meminta frontend yang bagus dan responsif** — standar wajib setiap halaman:
  - Pakai skill `ui-ux-pro-max:ui-ux-pro-max` saat menulis Blade/CSS (Task 5–9).
  - Diperiksa di 360, 768, 1024, 1440 px: tidak ada gulir horizontal halaman (kecuali di dalam pembungkus tabel), tidak ada teks terpotong/bertumpuk, tombol utama tetap terlihat.
  - Target sentuh ≥ 44 px, `:focus-visible` jelas (cincin hijau), kontras teks ≥ 4.5:1, semua input punya `<label>`, ikon dekoratif `aria-hidden`.
  - Transisi halus 150–200 ms untuk hover/fokus; hormati `prefers-reduced-motion`.
  - Tabel di ≤ 768 px: kolom sekunder (mis. Pengalaman, Bergabung) disembunyikan atau tabel berubah jadi kartu bertumpuk; aksi tetap bisa ditekan.
  - Form di ≤ 768 px satu kolom, tombol aksi penuh lebar; sidebar admin jadi drawer dengan tombol menu (bisa ditutup dengan Esc/klik luar).

## Review Focus

1. **Arsitek menyisipkan kolom terlarang** (`verification_status`, `user_id`, `submitted_at`, `photo_url`) di body simpan profil → diabaikan; status & pemilik tidak berubah. (Task 2)
2. **Keputusan ganda** — admin menekan Setujui dua kali / dua admin memutus profil yang sama → yang kedua 422, hanya satu log tercatat. (Task 3)
3. **Simpan profil `verified` dengan foto baru tetapi kolom lain kosong** → 422, foto baru dihapus, foto lama & status tetap. (Task 2)
4. **Pencarian berisi `%` atau `_`** → diperlakukan literal, tidak mencocokkan semua baris. (Task 3, Task 4)
5. **Pagination dengan cari/filter** → tautan halaman mempertahankan `search` dan `status`/`role`; halaman di luar jangkauan menampilkan empty state, bukan error. (Task 7, Task 8)

---

### Task 0: Branch & commit acuan

- [ ] **Step 1:** `git checkout -b feat/iterasi-2-profil-verifikasi` dari `master`.
- [ ] **Step 2:** Commit spec + desain + rencana ini:

```bash
git add docs/superpowers/specs/2026-11-25-iterasi2-profil-verifikasi-design.md docs/desain docs/superpowers/plans/2026-12-03-iterasi2-profil-verifikasi.md
git commit -m "docs(iterasi-2): spec, desain hi-fi, dan rencana implementasi"
```

Jangan menambahkan `TemanArsitek-SVG-Figma.zip` dan `TemanArsitek-Prototype.html` di root (biarkan untracked).

---

### Task 1: Data — config, enum, tabel, model, factory, profil saat registrasi

**Files:**
- Modify: `config/teman_arsitek.php`
- Create: `app/Enums/VerificationStatus.php`, `app/Enums/VerificationDecision.php`
- Create: `database/migrations/2026_12_03_000001_create_architect_profiles_table.php`, `2026_12_03_000002_create_verification_logs_table.php`, `2026_12_03_000003_backfill_architect_profiles.php`
- Create: `app/Models/ArchitectProfile.php`, `app/Models/VerificationLog.php`
- Create: `database/factories/ArchitectProfileFactory.php`, `database/factories/VerificationLogFactory.php`
- Modify: `app/Models/User.php`, `database/factories/UserFactory.php`, `app/Services/AuthService.php`
- Test: `tests/Unit/Enums/VerificationStatusTest.php`, `tests/Feature/Architect/ArchitectProfileSchemaTest.php`

**Interfaces — Produces:**
- Config: `teman_arsitek.pagination.per_page` = 10, `teman_arsitek.architect.max_experience_years` = 60, `teman_arsitek.uploads.max_image_kb` = 5120, `teman_arsitek.uploads.image_mimes` = `'jpg,jpeg,png'`, `teman_arsitek.uploads.architect_photo_dir` = `'architect-photos'`.
- `enum VerificationStatus: string` { `Draft='draft'`, `Pending='pending'`, `Verified='verified'`, `Rejected='rejected'` } dengan `label(): string` (Draf, Menunggu verifikasi, Terverifikasi, Ditolak), `shortLabel(): string` (Draf, Menunggu, Terverifikasi, Ditolak — untuk badge & tab, sesuai desain), `badgeVariant(): string` (`neutral`, `warning`, `success`, `danger`), `canBeEditedByOwner(): bool` (semua kecuali Pending), `canBeSubmitted(): bool` (Draft, Rejected).
- `enum VerificationDecision: string` { `Approved='approved'`, `Rejected='rejected'` } dengan `label()` (Disetujui, Ditolak).
- `UserStatus::badgeVariant(): string` (Active → `success`, Inactive → `neutral`) — tambahkan ke enum yang ada.
- `ArchitectProfile` model: `user(): BelongsTo`, `verificationLogs(): HasMany` (FK `architect_id`, urut `decided_at` desc), `latestRejection(): HasOne` (`ofMany` log `rejected` terbaru), `scopeVerified(Builder)`, `photoPublicUrl(): ?string`, `const REQUIRED_FOR_SUBMISSION = ['name' => 'Nama lengkap', 'photo' => 'Foto profil', 'bio' => 'Bio', 'specialization' => 'Keahlian', 'city' => 'Kota domisili', 'experience_years' => 'Pengalaman', 'phone' => 'Nomor telepon']`. `$fillable` = bio, specialization, city, experience_years, phone. Casts: `verification_status` → enum, `submitted_at` → datetime, `experience_years` → integer.
- `VerificationLog` model: `$timestamps = false`, `architectProfile(): BelongsTo` (FK `architect_id`), `admin(): BelongsTo` (FK `admin_id`). Casts `decision` → enum, `decided_at` → datetime.
- `User::architectProfile(): HasOne`.
- `ArchitectProfileFactory` states: `draft()` (kolom kosong), `complete()` (semua kolom + `photo_url` = `architect-photos/fake.jpg`), `pending()` (complete + `submitted_at` now), `verified()`, `rejected()`. Definisi bawaan membuat user arsitek lewat `User::factory()->architect()`.
- `UserFactory::architect()` → setelah dibuat, profil `draft` otomatis ada (`afterCreating`, hanya jika belum ada), supaya kontrak "arsitek selalu punya profil" juga berlaku di tes.
- `AuthService::register()` membuat user + profil `draft` (untuk arsitek) dalam satu `DB::transaction`.

- [ ] **Step 1: Tes gagal** — `tests/Unit/Enums/VerificationStatusTest.php`:
  - `test_labels_are_indonesian`: `label()` keempat kasus = Draf / Menunggu verifikasi / Terverifikasi / Ditolak.
  - `test_pending_profile_is_locked_for_owner`: `Pending->canBeEditedByOwner()` false; tiga lainnya true.
  - `test_only_draft_and_rejected_can_be_submitted`.

  `tests/Feature/Architect/ArchitectProfileSchemaTest.php` (RefreshDatabase):
  - `test_registering_architect_creates_draft_profile`: `app(AuthService::class)->register([... 'role' => 'architect'])` → `$user->architectProfile->verification_status === VerificationStatus::Draft`.
  - `test_registering_client_creates_no_profile`.
  - `test_api_register_architect_creates_profile`: `postJson('/api/register', ...)` → 201 dan `assertDatabaseHas('architect_profiles', ['user_id' => ..., 'verification_status' => 'draft'])`.
  - `test_backfill_migration_creates_missing_profiles`: buat user arsitek via `DB::table('users')->insert` (tanpa profil), jalankan `(require database_path('migrations/2026_12_03_000003_backfill_architect_profiles.php'))->up()`, assert satu profil draft untuk user itu dan tidak ada duplikat untuk arsitek yang sudah punya profil; klien tidak dapat profil.
  - `test_profile_user_id_is_unique`: insert profil kedua untuk user yang sama → `QueryException`.
  - `test_deleting_profile_cascades_logs`.

- [ ] **Step 2:** `php artisan test --filter="VerificationStatusTest|ArchitectProfileSchemaTest"` → FAIL (kelas/tabel belum ada).

- [ ] **Step 3: Implementasi** sesuai Interfaces dan spec §6.1 (kolom, tipe, panjang, index `verification_status`, `user_id` unique cascade, `admin_id` restrict, log tanpa timestamps). Backfill: `INSERT ... SELECT` atau loop chunk atas `users.role = architect` yang belum punya profil, isi `verification_status='draft'`, `created_at/updated_at = now()`; `down()` kosong dengan komentar alasan (spec §6.1).

- [ ] **Step 4:** `php artisan test` → semua PASS (termasuk tes iterasi 1).

- [ ] **Step 5:** Commit `feat(architect): tabel architect_profiles dan verification_logs`.

---

### Task 2: Profil arsitek — service, policy, request, resource, API

**Files:**
- Create: `app/Services/ArchitectProfileService.php`
- Create: `app/Policies/ArchitectProfilePolicy.php`
- Create: `app/Http/Requests/Architect/UpdateArchitectProfileRequest.php`
- Create: `app/Http/Resources/ArchitectProfileResource.php`, `app/Http/Resources/VerificationLogResource.php`
- Create: `app/Http/Controllers/Api/Architect/ProfileController.php`
- Modify: `routes/api.php`
- Test: `tests/Feature/Architect/ProfileApiTest.php`

**Interfaces:**
- Consumes: Task 1 (model, enum, config, `REQUIRED_FOR_SUBMISSION`).
- Produces:
  - `ArchitectProfileService::update(ArchitectProfile $profile, array $data, ?UploadedFile $photo): ArchitectProfile` — `$data` = output tervalidasi (`name`, `bio`, `specialization`, `city`, `experience_years`, `phone`; tanpa `photo`).
  - `ArchitectProfileService::submit(ArchitectProfile $profile): ArchitectProfile`.
  - `ArchitectProfileService::missingRequiredFields(ArchitectProfile $profile): array<string,string>` — key = nama field form (lihat `REQUIRED_FOR_SUBMISSION`), value = label; `name` dicek dari `$profile->user->name`, `photo` dari `photo_url`.
  - `ArchitectProfilePolicy::update(User $user, ArchitectProfile $profile): Response` — deny bila bukan pemilik (pesan "Anda tidak memiliki akses ke fitur ini.") atau `! canBeEditedByOwner()` (pesan **"Profil sedang ditinjau admin dan belum bisa diubah."**). `submit(User, ArchitectProfile): bool` — pemilik.
  - `ArchitectProfileResource` field persis spec §6.7: `id, user (UserResource), bio, specialization, city, experience_years, phone, photo_url (URL penuh / null), verification_status, verification_status_label, submitted_at (ISO-8601 / null), missing_fields (array label, hanya bila diminta pemilik/admin — selalu sertakan di endpoint arsitek & admin), latest_rejection_reason`, plus `verification_logs` (`VerificationLogResource::collection`) bila relasi dimuat (`whenLoaded`).
  - `VerificationLogResource`: `id, decision, decision_label, reason, decided_at, admin {id, name}`.
  - API: `GET /api/architect/profile`, `PUT /api/architect/profile` (multipart via POST + `_method=PUT`), `POST /api/architect/profile/submit`, middleware `auth.token` + `role:architect`. Controller mengambil `$request->user()->architectProfile` (tanpa ID di URL) dan memanggil `$this->authorize(...)`.

Aturan (spec §6.4, dijalankan di service):
- `update`: simpan foto baru (`$photo->store(config dir, 'public')`) sebelum transaksi → dalam `DB::transaction`: ubah `users.name`, isi kolom profil, `forceFill(['photo_url' => $newPath])` bila ada; bila status `Verified` → hitung `missingRequiredFields` pada model terisi, bila tidak kosong lempar `ValidationException::withMessages([...])` dengan pesan `"{label} wajib diisi sebelum mengajukan verifikasi."`; bila lengkap set `Pending` + `submitted_at = now()`. Gagal → hapus file baru, lempar ulang. Sukses → `DB::afterCommit`/setelah transaksi hapus file lama (bila diganti). Status `Draft`/`Rejected` tetap.
- `submit`: bila `! canBeSubmitted()` → `ValidationException` key `verification_status`: **"Profil sudah diajukan atau sudah terverifikasi."**; bila ada kolom kurang → `ValidationException` per kolom (pesan di atas); selain itu `Pending` + `submitted_at = now()`.

Form Request `UpdateArchitectProfileRequest` (authorize true; kepemilikan lewat policy): `name` required|string|max:100; `bio` nullable|string|max:2000; `specialization` nullable|string|max:100; `city` nullable|string|max:80; `experience_years` nullable|integer|min:0|max:`config(max_experience_years)`; `phone` nullable|string|regex:`/^[0-9+\-\s]+$/`|min:8|max:20; `photo` nullable|image|mimes:`config(image_mimes)`|max:`config(max_image_kb)`. Pesan & atribut Indonesia (mis. `photo.mimes` → "Foto harus berformat JPG atau PNG.", `photo.max` → "Ukuran foto maksimal 5 MB.", `phone.regex` → "Nomor telepon hanya boleh berisi angka, spasi, +, dan -."). Ikuti pola `AuthFormRequest` (messages generik + atribut); kalau perlu, ekstrak basis bersama `App\Http\Requests\IndonesianFormRequest` lalu `AuthFormRequest` mewarisinya — tanpa mengubah perilaku tes iterasi 1.

- [ ] **Step 1: Tes gagal** — `tests/Feature/Architect/ProfileApiTest.php` (`Storage::fake('public')`, token via `AuthService::issueApiToken`):
  - `test_architect_sees_own_profile` → 200, `data.verification_status = draft`, `data.missing_fields` berisi "Foto profil".
  - `test_saving_partial_draft_keeps_draft` → PUT hanya `name`+`city` → 200, status `draft`, DB berubah.
  - `test_validation_errors_are_indonesian` → `experience_years=-1` / `61`, `phone=abc`, `bio` 2001 karakter → 422, `errors.phone.0` = pesan regex di atas.
  - `test_photo_jpg_is_stored_and_path_saved` → `UploadedFile::fake()->image('a.jpg')` → file ada di disk, `photo_url` mulai `architect-photos/`, `data.photo_url` URL penuh.
  - `test_photo_wrong_type_or_too_big_rejected` → `fake()->create('a.pdf', 10, 'application/pdf')`, `fake()->image('a.gif')`, `fake()->image('b.jpg')->size(5121)` → 422 masing-masing, tidak ada file tersimpan.
  - `test_replacing_photo_deletes_old_file`.
  - `test_saving_pending_profile_is_forbidden` → 403, `message` = "Profil sedang ditinjau admin dan belum bisa diubah.".
  - `test_saving_verified_profile_returns_to_pending` → status `pending`, `submitted_at` terisi.
  - `test_saving_verified_profile_with_missing_field_keeps_old_photo` (Review Focus 3) → profil verified dengan foto lama ada di disk, kirim foto baru + `bio=''` → 422 `errors.bio`, foto baru tidak tersisa di disk, foto lama masih ada, status tetap `verified`.
  - `test_saving_rejected_profile_stays_rejected`.
  - `test_submit_complete_draft_becomes_pending` → 200, `pending`, `submitted_at` terisi.
  - `test_submit_incomplete_lists_missing_fields` → 422, `errors.photo.0` = "Foto profil wajib diisi sebelum mengajukan verifikasi.".
  - `test_submit_when_pending_or_verified_is_rejected` → 422 `errors.verification_status`.
  - `test_forbidden_fields_in_body_are_ignored` (Review Focus 1) → kirim `verification_status=verified`, `user_id=<arsitek lain>`, `submitted_at`, `photo_url` → status & pemilik & path tidak berubah; profil arsitek lain tidak berubah.
  - `test_rbac` → tanpa token 401; token klien & admin 403 di ketiga endpoint.
  - `test_response_has_no_secrets` → JSON tidak memuat `password` / `api_token`.

- [ ] **Step 2:** `php artisan test --filter=ProfileApiTest` → FAIL (route 404).
- [ ] **Step 3:** Implementasi sesuai Interfaces & aturan di atas.
- [ ] **Step 4:** `php artisan test` → PASS.
- [ ] **Step 5:** Commit `feat(architect): simpan dan ajukan profil lewat API`.

---

### Task 3: Verifikasi admin — service & API

**Files:**
- Create: `app/Services/VerificationService.php`
- Create: `app/Http/Requests/Admin/RejectArchitectRequest.php`, `app/Http/Requests/Admin/ArchitectIndexRequest.php`
- Create: `app/Http/Controllers/Api/Admin/ArchitectController.php`
- Create: `app/Support/LikePattern.php` (atau method privat bersama; lihat di bawah)
- Modify: `routes/api.php`
- Test: `tests/Feature/Admin/VerificationApiTest.php`

**Interfaces — Produces:**
- `VerificationService::approve(ArchitectProfile $profile, User $admin): ArchitectProfile`
- `VerificationService::reject(ArchitectProfile $profile, User $admin, string $reason): ArchitectProfile`
- `VerificationService::paginateForAdmin(?string $search, ?VerificationStatus $status): LengthAwarePaginator` — eager load `user`; cari di `users.name`, `users.email`, `architect_profiles.city`; urutan: `pending` dulu (`submitted_at` terlama dulu), lalu sisanya `updated_at` terbaru; `per_page` dari config; `withQueryString()`.
- `VerificationService::countByStatus(?string $search): array<string,int>` — key `draft|pending|verified|rejected|all`, nol untuk status tanpa baris, satu query `GROUP BY verification_status` dengan filter pencarian yang sama.
- `LikePattern::contains(string $term): string` — escape `\`, `%`, `_` lalu bungkus `%...%` (dipakai Task 3 & 4; Review Focus 4).
- `RejectArchitectRequest`: `reason` required|string|max:1000; pesan `reason.required` = **"Alasan penolakan wajib diisi."**.
- `ArchitectIndexRequest`: `search` nullable|string|max:100; `status` nullable|`Rule::enum(VerificationStatus::class)`.
- API (middleware `auth.token`, `role:admin`, prefix `admin`): `GET /architects`, `GET /architects/{architectProfile}` (load `user`, `verificationLogs.admin`), `POST /architects/{architectProfile}/approve`, `POST /architects/{architectProfile}/reject`. `{architectProfile}` `whereNumber`. `/api/admin/ping` tetap.

Keputusan: dalam `DB::transaction`, ambil ulang profil dengan `lockForUpdate()`; bila status bukan `Pending` → `ValidationException` key `verification_status`: **"Hanya profil yang menunggu verifikasi yang bisa diputuskan."**; set status (`Verified`/`Rejected`) dan buat `VerificationLog` (`admin_id`, `decision`, `reason` null untuk approve, `decided_at = now()`).

- [ ] **Step 1: Tes gagal** — `tests/Feature/Admin/VerificationApiTest.php`:
  - `test_list_paginates_and_filters` → 12 profil campuran; `?status=pending` hanya pending; `meta.per_page = 10`; pending terlama di urutan pertama.
  - `test_search_matches_name_email_city`.
  - `test_search_treats_wildcards_literally` (Review Focus 4) → `?search=%` → 0 hasil bila tidak ada nama/email/kota berisi `%`.
  - `test_list_has_no_n_plus_one` → `Model::preventLazyLoading()` di awal tes; request daftar 200.
  - `test_detail_includes_logs`.
  - `test_approve_pending` → 200, `verified`, 1 log `approved` dengan `admin_id`.
  - `test_reject_requires_reason` → 422 `errors.reason.0` = "Alasan penolakan wajib diisi.", status tetap `pending`, 0 log.
  - `test_reject_with_reason` → `rejected` + log dengan alasan; `GET /api/architect/profile` milik arsitek itu memuat `latest_rejection_reason`.
  - `test_deciding_non_pending_is_rejected` → profil draft/verified → 422.
  - `test_double_approve_creates_single_log` (Review Focus 2) → approve dua kali berurutan → kedua 422, `VerificationLog::count() === 1`.
  - `test_count_by_status_matches_database` → `countByStatus(null)` = hitungan `ArchitectProfile::where(...)->count()` tiap status, `all` = total.
  - `test_rbac` → tanpa token 401, token arsitek/klien 403.
  - `test_invalid_status_filter_is_422`.
- [ ] **Step 2:** `php artisan test --filter=VerificationApiTest` → FAIL.
- [ ] **Step 3:** Implementasi.
- [ ] **Step 4:** `php artisan test` → PASS.
- [ ] **Step 5:** Commit `feat(admin): setujui dan tolak verifikasi lewat API`.

---

### Task 4: Aktif/nonaktif akun — service, policy, API, middleware `active` global

**Files:**
- Create: `app/Services/UserAccountService.php`, `app/Policies/UserPolicy.php`
- Create: `app/Http/Requests/Admin/ChangeUserStatusRequest.php`, `app/Http/Requests/Admin/UserIndexRequest.php`
- Create: `app/Http/Controllers/Api/Admin/UserController.php`
- Modify: `routes/api.php`, `bootstrap/app.php`
- Test: `tests/Feature/Admin/UserManagementApiTest.php`

**Interfaces — Produces:**
- `UserAccountService::changeStatus(User $target, UserStatus $status): User` — set status; bila `Inactive` panggil `AuthService::revokeApiToken($target)`.
- `UserAccountService::paginateForAdmin(?string $search, ?UserRole $role, ?UserStatus $status): LengthAwarePaginator` — cari nama/email via `LikePattern::contains`, urut `created_at` desc, `withQueryString()`.
- `UserAccountService::countByRole(?string $search): array<string,int>` — key `client|architect|admin|all`, satu query `GROUP BY role`.
- `UserPolicy::changeStatus(User $admin, User $target): Response` — deny bila target admin: **"Akun admin tidak bisa diubah statusnya."**
- `ChangeUserStatusRequest`: `status` required|`Rule::enum(UserStatus::class)`. `UserIndexRequest`: `search` nullable|max:100, `role` nullable|enum, `status` nullable|enum.
- API: `GET /api/admin/users`, `PATCH /api/admin/users/{user}/status`.
- `bootstrap/app.php`: `$middleware->web(append: [EnsureAccountIsActive::class])` (spec §5.10); alias `active` tetap.

- [ ] **Step 1: Tes gagal** — `tests/Feature/Admin/UserManagementApiTest.php`:
  - `test_admin_lists_users_with_filters` (search, role, status; pagination).
  - `test_deactivate_architect_revokes_token_and_blocks_login` → PATCH `inactive` 200; token lama arsitek → `/api/me` 401/403; `postJson('/api/login')` → 403 "Akun Anda dinonaktifkan.".
  - `test_deactivated_web_session_is_logged_out_on_next_request` → `actingAs($architect)`; ubah status; `get('/arsitek/profil')` → redirect `login`, `assertGuest()`.
  - `test_inactive_client_is_logged_out_on_public_page` → `actingAs(klien nonaktif)->get('/')` → redirect `login`, guest (spec §5.10).
  - `test_reactivate_allows_login`.
  - `test_cannot_change_admin_status` → 403 pesan di atas (termasuk admin itu sendiri).
  - `test_invalid_status_is_422`.
  - `test_count_by_role_matches_database`.
  - `test_rbac` → 401/403.
- [ ] **Step 2:** FAIL. **Step 3:** Implementasi. **Step 4:** `php artisan test` PASS (perhatikan tes iterasi 1 yang memakai `actingAs` user nonaktif).
- [ ] **Step 5:** Commit `feat(admin): aktif/nonaktif akun dan middleware active global`.

---

### Task 5: Fondasi tampilan — CSS token, komponen, layout admin & arsitek

**Files:**
- Create: `public/style/panel.css` (token spec §6.9 sebagai CSS custom properties + gaya layout, kartu, tabel, tab, badge, tombol, form, modal, navbar arsitek, sidebar admin, breakpoint 1024/768/360)
- Create: `resources/views/layouts/admin.blade.php`, `resources/views/layouts/architect.blade.php`
- Create komponen: `components/icon.blade.php` (prop `name`: `home, shield, image, users, grid, box, cart, card, chart, logout, search, eye, upload, check, x, info, alert, menu, user`; SVG inline stroke `currentColor`), `components/status-badge.blade.php` (prop `status`: `VerificationStatus|UserStatus`; pakai `shortLabel()`/`label()` + `badgeVariant()`), `components/avatar.blade.php` (props `name`, `src` nullable, `size` sm|md|lg; inisial 2 huruf, warna pastel deterministik dari nama), `components/filter-tabs.blade.php` (props `tabs` = list `['value','label','count']`, `param`, `current`; tautan mempertahankan `search`), `components/search-box.blade.php` (props `placeholder`, `value`; form GET yang mempertahankan filter aktif lewat input hidden), `components/modal.blade.php` (props `id`, `title`, `open` bool; `<dialog>`, dibuka otomatis bila `open`), `components/form/textarea.blade.php`, `components/form/file.blade.php`
- Modify: `resources/views/partials/admin-sidebar.blade.php` (markup baru sesuai D2: grup MENU ADMIN — Dashboard, Kelola Arsitek, Moderasi Portofolio, Kelola Pengguna; grup FITUR TIM LAIN — daftar `Route::has` yang sudah ada, label "Segera hadir"; Keluar merah; inline `<style>` lama dihapus, gaya pindah ke `panel.css`)
- Modify: `resources/views/admin/dashboard.blade.php`, `resources/views/admin/portofolio.blade.php` → `@extends('layouts.admin')`; isi konten mock dipertahankan, hanya kerangka (head, sidebar CSS lama) yang diganti agar sidebar baru tidak rusak
- Test: `tests/Feature/Ui/PanelLayoutTest.php`

**Interfaces — Produces:**
- `layouts.admin`: `@section('title')`, `@section('page_title')`, `@section('page_subtitle')`, `@section('content')`, `@stack('styles'|'scripts')`; header menampilkan `<x-avatar>` + nama + email admin; tombol menu mobile membuka sidebar (JS kecil inline, tanpa pustaka).
- `layouts.architect`: navbar R1 (Profil Saya aktif → `architect.profile.edit`; "Portofolio Saya" & "Lihat Halaman Publik" `Route::has` ? link : span "Segera hadir"; avatar + nama + form Keluar); flash `status` via `<x-alert>`; footer sederhana "© {tahun} Teman Arsitek".
- Kedua layout memuat font Inter (`<link>` Google Fonts / Bunny Fonts) dan `style/panel.css`.

- [ ] **Step 1: Tes gagal** — `tests/Feature/Ui/PanelLayoutTest.php`:
  - `test_admin_sidebar_marks_active_menu_and_team_slots` → `GET /admin/arsitek` memuat `style/panel.css`, teks "Kelola Arsitek", "Kelola Pengguna", "Segera hadir", "Keluar", dan item Kelola Arsitek ber-class aktif (`aria-current="page"`).
  - `test_admin_dashboard_still_renders_in_new_layout` → `/admin/dashboard` 200 + `style/panel.css`.
  - `test_status_badge_renders_label_and_variant` → `$this->blade('<x-status-badge :status="$s" />', ['s' => VerificationStatus::Pending])` berisi "Menunggu" dan `badge-warning`.
  - `test_avatar_falls_back_to_initials` → nama "Galih Ramadhan" tanpa `src` → "GR".
- [ ] **Step 2:** FAIL. **Step 3:** Implementasi. Perbarui `tests/Feature/Auth/RoleAccessTest::test_admin_sidebar_marks_active_and_disables_unbuilt_menus` hanya bila teksnya berubah (route tetap).
- [ ] **Step 4:** `php artisan test` PASS.
- [ ] **Step 5:** Commit `feat(ui): token desain, komponen, dan layout panel admin & arsitek`.

---

### Task 6: Web arsitek — Profil Saya (R1)

**Files:**
- Create: `app/Http/Controllers/Web/Architect/ProfileController.php` (`edit`, `update`, `submit`)
- Create: `resources/views/architect/profile.blade.php` (+ partial `architect/partials/verification-steps.blade.php`)
- Modify: `routes/web.php` (route spec §6.8; `/arsitek/dasbor` → `Route::redirect`-setara yang tetap bernama `architect.dashboard` dan tetap di grup `role:architect`)
- Modify: `tests/Feature/Auth/RoleAccessTest.php` (`test_only_architect_can_open_architect_dashboard`: kini redirect ke profil untuk arsitek, 403 untuk klien/admin)
- Test: `tests/Feature/Architect/ProfileWebTest.php`

**Interfaces:** Consumes Task 2 service & policy, Task 5 layout/komponen. Controller: `edit` → view dengan `profile` (load `user`, `latestRejection`), `missingFields`; `update(UpdateArchitectProfileRequest)` → `authorize('update')`, service, redirect `architect.profile.edit` + flash "Profil berhasil disimpan." (atau "Profil disimpan dan dikirim untuk ditinjau ulang." bila status berubah ke pending); `submit` → flash "Profil berhasil diajukan. Admin akan meninjaunya."

Isi tampilan: persis spec §6.9 "Area arsitek" (judul, pita info per status termasuk kotak alasan penolakan, kartu foto, kartu Langkah verifikasi + daftar kolom kurang, form dua kolom dengan `autocomplete` (`name`, `address-level2` untuk kota, `tel`), tombol per status, peringatan saat verified, input `disabled` saat pending). Form `enctype="multipart/form-data"`, `@method('PUT')`.

- [ ] **Step 1: Tes gagal** — `tests/Feature/Architect/ProfileWebTest.php`:
  - `test_dashboard_redirects_to_profile` → `/arsitek/dasbor` → redirect `/arsitek/profil`; login arsitek berakhir di profil (ikuti redirect).
  - `test_draft_profile_page_shows_info_and_buttons` → "Profil Saya", "Draf", "Simpan perubahan", "Ajukan Verifikasi", "Langkah verifikasi".
  - `test_pending_profile_is_read_only` → `assertSee('disabled', false)`, `assertDontSee('Simpan perubahan')`, teks "Profil sedang ditinjau admin".
  - `test_verified_profile_shows_review_warning`.
  - `test_rejected_profile_shows_reason`.
  - `test_update_and_submit_via_web` → PUT dengan foto (Storage fake) → redirect + flash; POST ajukan → status pending.
  - `test_submit_incomplete_shows_field_errors` → `assertSessionHasErrors('photo')`.
  - `test_update_while_pending_is_forbidden` → 403.
  - `test_guest_and_wrong_roles` → tamu redirect login; klien/admin 403.
- [ ] **Step 2:** FAIL. **Step 3:** Implementasi. **Step 4:** `php artisan test` PASS.
- [ ] **Step 5:** Commit `feat(architect): halaman Profil Saya`.

---

### Task 7: Web admin — Kelola Arsitek (D2), Tinjau (D3), modal tolak (D3b)

**Files:**
- Create: `app/Http/Controllers/Web/Admin/ArchitectController.php` (`index`, `show`, `approve`, `reject`)
- Create: `resources/views/admin/architects/index.blade.php`, `resources/views/admin/architects/show.blade.php`
- Modify: `routes/web.php` (`admin.architects` kini controller; `admin.architects.show|approve|reject`)
- Test: `tests/Feature/Admin/VerificationWebTest.php`

`admin/manajemenArsitek.blade.php` lama tidak dipakai lagi dan **tidak dihapus**.

Isi tampilan: spec §6.9 D2/D3/D3b. Tab default `pending` bila `status` kosong di web (API tetap tanpa default); tab "Semua" = `status=all` yang dipetakan ke `null`. Modal tolak terbuka otomatis bila `$errors->has('reason')`. Fallback tanpa JS: tombol "Tolak" adalah `<a href="#tolak">` ke form tolak biasa di bawah kartu keputusan yang ditampilkan via `:target`/`<noscript>` — atau cara lain yang tetap berfungsi tanpa JS.

- [ ] **Step 1: Tes gagal**:
  - `test_index_defaults_to_pending_tab_with_counts` → hanya baris pending; teks tab "Menunggu" diikuti angka = jumlah pending di DB; "Semua" = total.
  - `test_index_search_and_pagination_keep_query` (Review Focus 5) → 15 pending bernama "Arsitek Uji", `?search=Uji` → tautan halaman 2 memuat `search=Uji`; `?page=99` → 200 dengan empty state.
  - `test_show_displays_profile_and_history` → nama, email, "Keputusan verifikasi", "Riwayat keputusan", "Belum ada keputusan."; tidak ada teks "Nonaktifkan".
  - `test_approve_and_reject_from_web` → redirect ke detail + flash; reject tanpa alasan → `assertSessionHasErrors('reason')` dan status tetap pending.
  - `test_buttons_only_for_pending` → profil verified tidak menampilkan form Setujui.
  - `test_rbac` → arsitek/klien 403.
- [ ] **Step 2:** FAIL. **Step 3:** Implementasi. **Step 4:** `php artisan test` PASS.
- [ ] **Step 5:** Commit `feat(admin): halaman kelola dan tinjau arsitek`.

---

### Task 8: Web admin — Kelola Pengguna (D5)

**Files:**
- Create: `app/Http/Controllers/Web/Admin/UserController.php` (`index`, `updateStatus`)
- Create: `resources/views/admin/users/index.blade.php`
- Modify: `routes/web.php` (`admin.users` kini controller; `PATCH /admin/pengguna/{user}/status` → `admin.users.status`)
- Test: `tests/Feature/Admin/UserManagementWebTest.php`

`admin/manajemenuser.blade.php` lama tidak dipakai dan **tidak dihapus**.

Isi tampilan: spec §6.9 D5 (tab peran + jumlah, kolom, "Akun kamu" untuk admin yang login, admin lain tanpa tombol, Nonaktifkan dengan `onsubmit="return confirm('Nonaktifkan akun {nama}? Pengguna ini tidak akan bisa masuk.')"`).

- [ ] **Step 1: Tes gagal**:
  - `test_index_shows_role_tabs_with_counts` (angka = DB).
  - `test_own_row_says_akun_kamu_and_other_admin_has_no_button`.
  - `test_deactivate_and_activate_from_web` → redirect + flash "Akun {nama} dinonaktifkan." / "diaktifkan."; status DB berubah.
  - `test_cannot_change_admin_status_from_web` → 403.
  - `test_pagination_keeps_role_and_search`.
- [ ] **Step 2:** FAIL. **Step 3:** Implementasi. **Step 4:** `php artisan test` PASS.
- [ ] **Step 5:** Commit `feat(admin): halaman kelola pengguna`.

---

### Task 9: Halaman Masuk & Daftar (A1, A1b, A2)

**Files:**
- Create: `resources/views/layouts/auth.blade.php` (dua kolom; panel kiri hijau gradasi, tiga poin centang; ≤ 768 px panel kiri jadi logo di atas form)
- Modify: `resources/views/auth/login.blade.php`, `resources/views/auth/register.blade.php`, `public/style/auth.css` (tetap nama berkas ini — `FinalReviewFixesTest` memeriksanya; boleh memakai variabel dari `panel.css`)
- Modify: `app/Enums/UserRole.php` → `registrationHint(): string` (Klien: "Saya mencari arsitek untuk proyek saya"; Arsitek: "Saya ingin menampilkan profil & karya") menggantikan ternary di view (temuan tunda iterasi 1)
- Test: `tests/Feature/Web/AuthPagesTest.php`

Isi: spec §6.9 "Halaman Masuk & Daftar". Teks: "Masuk ke akunmu", "Masukkan email dan kata sandi yang kamu daftarkan.", "Belum punya akun? Daftar sekarang"; "Buat akun baru", "Isi data di bawah. Hanya butuh satu menit.", label "Daftar sebagai", "Nama lengkap", "Ulangi kata sandi", tombol "Buat Akun", info "Akun admin tidak bisa didaftarkan di sini.". Error login (`email`) tampil sebagai kotak merah di atas form; `throttle` ditampilkan di halaman daftar. Input punya `autocomplete` (`email`, `current-password`, `new-password`, `name`). Tanpa tombol akun demo.

- [ ] **Step 1: Tes gagal**:
  - `test_login_page_matches_design_copy` → teks-teks di atas, `style/auth.css`, `autocomplete="current-password"`.
  - `test_failed_login_shows_alert_box` → POST salah → ikuti redirect → "Email atau kata sandi tidak valid." di dalam elemen `role="alert"`.
  - `test_register_page_has_role_cards_and_admin_note`.
  - `test_register_throttle_message_is_shown` → 11 POST register per menit → halaman memuat pesan "Terlalu banyak permintaan".
- [ ] **Step 2:** FAIL. **Step 3:** Implementasi; sesuaikan asersi teks lama di `WebAuthTest` hanya bila salinan berubah (perilaku tidak boleh berubah). Perbarui `UserRoleTest` untuk `registrationHint()`.
- [ ] **Step 4:** `php artisan test` PASS.
- [ ] **Step 5:** Commit `feat(auth): tampilan masuk dan daftar sesuai desain`.

---

### Task 10: Seeder, dokumen, Postman

**Files:**
- Modify: `database/seeders/DatabaseSeeder.php` (+ boleh `ArchitectProfileSeeder.php`)
- Modify: `tests/Feature/Auth/SeederTest.php`
- Modify: `docs/PANDUAN-TIM.md`, `docs/TemanArsitek.postman_collection.json`, `README.md`
- Create: `docs/laporan/iterasi-2-ringkasan.md`

Seeder (spec §6.11): `arsitek1` verified (lengkap + log approved oleh admin), `arsitek2` pending, `arsitek3` rejected (+ log dengan alasan "Foto profil belum jelas dan pengalaman belum dijelaskan."), `arsitek4` draft setengah terisi, `arsitek5` draft kosong, `arsitek.nonaktif` verified + akun nonaktif. Profil hanya diisi bila masih draft kosong. Foto demo: generate PNG kecil dengan GD (`imagecreatetruecolor` warna solid) atau `UploadedFile::fake()->image()` lalu simpan ke `architect-photos/` disk `public`; bila GD tidak tersedia, profil "lengkap" tetap butuh file nyata — gagal keras dengan pesan jelas.

- [ ] **Step 1: Tes gagal** — `SeederTest`: `test_seeder_creates_architect_profiles_with_varied_status` (status per email sesuai daftar, log ada, file foto ada di `Storage::fake('public')`); `test_seeder_is_idempotent_and_keeps_manual_profiles` (jalankan dua kali; profil yang sudah diisi manual tidak berubah; jumlah log tidak bertambah).
- [ ] **Step 2:** FAIL. **Step 3:** Implementasi seeder.
- [ ] **Step 4:** Dokumen:
  - PANDUAN-TIM: `$user->architectProfile`, enum `VerificationStatus`, scope `ArchitectProfile::verified()`, syarat tampil = verified **dan** akun aktif, middleware `active` global, komponen panel (`status-badge`, `avatar`, `filter-tabs`, layout admin/arsitek) dan cara menambah menu sidebar, tabel akun demo + kolom status verifikasi, `php artisan storage:link`, desain di `docs/desain`.
  - Postman: folder "Profil Arsitek" dan "Admin – Arsitek & Pengguna" untuk semua endpoint §6.8 + contoh 401/403/422 + upload foto form-data (POST + `_method=PUT`). JSON harus valid (`php -r "json_decode(file_get_contents('docs/TemanArsitek.postman_collection.json'), flags: JSON_THROW_ON_ERROR);"`).
  - README: hapus baris `ADMIN_REGISTRATION_CODE`.
  - Ringkasan Bab 3.4 + tabel skenario black box Bab 3.5 (format seperti `docs/laporan/iterasi-1-ringkasan.md`); catat berkas lama yang tidak dipakai lagi (`arsitek/arsitek.blade.php`, `arsitek/dashboard.blade.php`, `admin/manajemenArsitek.blade.php`, `admin/manajemenuser.blade.php`) untuk diputuskan Samuel.
- [ ] **Step 5:** `php artisan test` PASS; commit `feat(seed): profil arsitek demo` dan `docs(iterasi-2): panduan tim, postman, ringkasan`.

---

### Task 11: Verifikasi akhir

- [ ] **Step 1:** `./vendor/bin/pint` lalu `php artisan test` → semua PASS; simpan output untuk laporan.
- [ ] **Step 2:** `php artisan route:list --path=arsitek` dan `--path=admin` dan `--path=api` → route spec §6.8 ada dengan middleware benar.
- [ ] **Step 3:** Minta izin Samuel lalu jalankan `php artisan migrate`, `php artisan storage:link`, `php artisan db:seed` di DB dev.
- [ ] **Step 4:** `php artisan serve`; tangkap layar headless Chrome (1440, 1024, 768, 360 px) untuk `/login`, `/register`, `/arsitek/profil` (arsitek1–5), `/admin/arsitek`, `/admin/arsitek/{id}` (+ modal tolak dengan error), `/admin/pengguna`; bandingkan dengan `docs/desain/1-Prototype-HiFi/*.svg`; periksa daftar standar frontend di Global Constraints untuk tiap layar dan perbaiki semua yang gagal (warna, jarak, urutan, teks, overflow, fokus). Tunjukkan tangkapan layar 1440 & 360 px ke Samuel.
- [ ] **Step 5:** Commit perbaikan pint/visual bila ada.
