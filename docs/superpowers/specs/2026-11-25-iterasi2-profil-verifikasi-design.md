# Desain Iterasi 2 — Profil Arsitek & Verifikasi Admin

Tanggal: 2026-11-25 · Pemilik: Samuel Sebastian Nurwe · Cakupan: FR-05–FR-09 (+ NFR-02, NFR-03, NFR-04, NFR-05, NFR-06, NFR-07, NFR-08 yang menyentuh fitur ini)

Acuan: `CLAUDE.md` (FR, NFR, model data, aturan status, aturan clean code), `docs/PANDUAN-TIM.md`, desain iterasi 1 (`2026-11-24-iterasi1-auth-rbac-design.md`). `docs/TA_Modul_SamuelSebastianNurwe.pdf` (§3.2.3 proses bisnis usulan, Tabel 3.7 FR, Tabel 3.11 UC-13 Verifikasi Arsitek, Tabel 3.12 skema `architect_profiles`, Tabel 3.15 skema `verification_logs`, §3.3.3.2–3.3.3.3 wireframe). Bila PDF bertentangan dengan dokumen ini, PDF yang berlaku.

**Acuan visual (wajib):** desain hi-fi di `docs/desain/1-Prototype-HiFi/` (SVG, bisa diimpor ke Figma; lo-fi di `2-Wireframe-LoFi/`). Layar iterasi ini: A1 Masuk, A1b Login gagal, A2 Daftar Akun, R1 Profil Saya, D2 Kelola Arsitek, D3 Tinjau Arsitek, D3b Modal tolak, D5 Kelola Pengguna. Bila desain bertentangan dengan skema/FR, skema/FR yang berlaku (lihat §5.11–5.15).

## 1. Maksud dan alasan

Setelah iterasi 1, arsitek dan admin bisa masuk tetapi tidak bisa melakukan apa pun: dasbor arsitek berisi "Segera tersedia", halaman admin Manajemen Arsitek & Manajemen User berisi data contoh yang ditulis langsung di HTML. Iterasi 2 membuat bagian pertama yang benar-benar dipakai:

- Arsitek melengkapi profil profesionalnya dan mengajukan verifikasi.
- Admin meninjau, menyetujui/menolak (dengan alasan dan log), serta mengaktifkan/menonaktifkan akun.

Status `verified` adalah gerbang kepercayaan untuk fitur berikutnya: halaman publik FR-15 (iterasi 3, Samuel) dan pencarian/pemesanan (Sandro, Azra) hanya menampilkan arsitek `verified`. Karena itu verifikasi harus berarti "data profil ini sudah dicek admin" — itulah alasan keputusan §5.1.

## 2. Tujuan, non-tujuan, anti-tujuan

**Tujuan**
- FR-05: arsitek mengelola profil (nama, foto, bio, keahlian, kota, pengalaman, telepon), web + API.
- FR-06: arsitek mengajukan verifikasi; profil tidak lengkap ditolak dengan pesan per kolom.
- FR-07: admin melihat daftar arsitek dengan pencarian, filter status verifikasi, pagination.
- FR-08: admin menyetujui/menolak profil `pending`; tolak wajib alasan; setiap keputusan tercatat di `verification_logs`.
- FR-09: admin mengaktifkan/menonaktifkan akun klien & arsitek.
- Kontrak untuk tim: `$user->architectProfile` selalu ada untuk setiap akun arsitek; enum `VerificationStatus` tersedia.
- Tampilan area arsitek, area admin (yang disentuh iterasi ini), serta halaman Masuk/Daftar mengikuti desain hi-fi (§5.11, §5.15).

**Non-tujuan (iterasi ini)**
- Halaman publik daftar/profil arsitek (FR-15, iterasi 3, `docs/ui-profil-arsitek.md`).
- Portofolio & moderasi (iterasi 3), angka dashboard admin (iterasi 4; `admin/dashboard` dan `admin/portofolio` tidak diubah).
- Notifikasi email/in-app tentang keputusan verifikasi.
- Admin mengedit profil arsitek, menghapus akun, membuat akun.
- Apa pun milik Sandro/Azra (pencarian, harga, pemesanan, pembayaran).

**Anti-tujuan (gagal meski "jalan")**
- Arsitek bisa mengubah profil yang sudah `verified` tanpa ditinjau ulang.
- Penolakan tanpa alasan, atau keputusan tanpa log.
- Pemeriksaan peran/kepemilikan hanya di tampilan (harus di server).
- Akun nonaktif masih bisa memakai sesi/token yang sudah ada.
- File foto yatim (foto lama tertinggal saat diganti, atau file tersimpan padahal transaksi DB gagal).
- Mengubah migration lama, `migrate:fresh`, mengubah `.env`, atau menyentuh berkas milik Sandro/Azra.

## 3. Batasan

- Laravel 12, PHP 8.2, MySQL (dev, DB `teman_arsitek_samuel`) / SQLite in-memory (test, `phpunit.xml`), XAMPP Windows.
- Pola iterasi 1 wajib dilanjutkan: web (sesi) dan API (token `auth.token`) memanggil service yang sama; Form Request; Enum; Policy; API Resource dengan format `{ "message": "...", "data": ... }`; teks Indonesia; konfigurasi lewat `config/teman_arsitek.php`.
- Gambar: `Storage` disk `public`, DB hanya menyimpan path relatif; `mimes:jpg,jpeg,png|max:5120` (NFR-04).
- Responsif sampai 360 px (NFR-06), termasuk area admin.
- `public/storage` belum ada di mesin dev: `php artisan storage:link` perlu dijalankan (sudah tercantum di PANDUAN-TIM §1).

## 4. Pendekatan yang dipertimbangkan

| Opsi | Ringkas | Trade-off |
|---|---|---|
| **A. Pola iterasi 1: dua pintu, satu logika (DIPILIH)** | Controller web & API tipis, keduanya memanggil `ArchitectProfileService`, `VerificationService`, `UserAccountService`. | Konsisten dengan kode yang ada dan aturan `CLAUDE.md`; dua jenis tes (web & API). |
| B. API dulu, web menyusul | Hanya endpoint JSON. | Arsitek & admin tetap tidak bisa bekerja di browser — justru keluhan yang memicu iterasi ini. |
| C. Logika di controller web, API terpisah | Cepat ditulis. | Logika ganda, melanggar aturan controller tipis. |

Satu-satunya cara yang masuk akal adalah A; Samuel menyetujui.

## 5. Keputusan

Oleh Samuel:
1. **Profil `verified` yang diubah kembali ke `pending`** (tersembunyi dari publik sampai disetujui ulang). Sama dengan aturan portofolio di `CLAUDE.md`.

Diusulkan Claude, disetujui Samuel dalam percakapan (2026-11-25):
2. **Selama `pending`, profil terkunci** dari pengeditan (admin meninjau data yang stabil).
3. **Syarat ajukan verifikasi:** semua kolom profil terisi, termasuk foto. Draf boleh disimpan setengah jadi.
4. **Tampilan admin:** daftar arsitek → halaman detail berisi profil, riwayat keputusan, tombol Setujui, form Tolak dengan alasan wajib.
5. **FR-09** berlaku untuk akun klien & arsitek, tombolnya ada di Manajemen Arsitek (detail) dan Manajemen User. Akun admin tidak bisa dinonaktifkan dari sini. Penonaktifan langsung menghentikan token API dan sesi web (mekanisme iterasi 1).
6. Arsitek melihat **alasan penolakan terakhir** di halaman Profil Saya (lihat §5.13).
7. **Seeder** membuat profil arsitek demo dengan status beragam.

Keputusan Claude (bisa dikoreksi Samuel, ditandai *[Claude]* di bawah):
8. *[Claude]* **Profil dibuat saat registrasi**, bukan saat pertama dibuka: `AuthService::register` membuat `architect_profiles` berstatus `draft` dalam transaksi yang sama untuk peran arsitek, dan migration baru mengisi profil `draft` untuk akun arsitek lama yang belum punya. Alasan: daftar admin (FR-07) dan kontrak tim (`$user->architectProfile` tidak pernah null untuk arsitek) butuh setiap arsitek punya baris profil. (Ini mengganti usul "dibuat saat pertama dibuka" di percakapan.)
9. *[Claude]* Kolom tambahan `submitted_at` (kapan terakhir diajukan) dan `timestamps` di `architect_profiles`, untuk urutan antrean verifikasi (terlama dulu) di sini dan di dashboard iterasi 4.
10. *[Claude]* Middleware `active` dipasang di seluruh grup `web` (bukan hanya area admin/arsitek), supaya klien yang dinonaktifkan juga langsung keluar di halaman publik. Tidak mengubah perilaku halaman Sandro/Azra bagi akun aktif. (Menutup temuan tunda iterasi 1.)

Oleh Samuel, setelah meninjau desain hi-fi (2026-12-03):
11. **Tampilan mengikuti desain hi-fi** `docs/desain/1-Prototype-HiFi/` (§6.9).
12. **Kolom "Nama studio / biro" di R1 & D3 dibuang** — tidak ada di skema (`CLAUDE.md`, PDF Tabel 3.12). Di D3, baris di bawah nama cukup email.
13. **Tidak ada halaman dasbor arsitek terpisah.** Landing arsitek = Profil Saya (R1), yang memuat status, alasan penolakan, dan langkah verifikasi. Nama route `architect.dashboard` dipertahankan (kontrak tim iterasi 1) tetapi mengarahkan (redirect) ke `architect.profile.edit`. Menggantikan rencana dasbor di §6.9 versi sebelumnya dan keputusan 6 (alasan penolakan kini tampil di Profil Saya).
14. **Tombol Aktifkan/Nonaktifkan hanya di Kelola Pengguna (D5)**, tidak di Tinjau Arsitek (D3). Mengubah keputusan 5.
15. **Halaman Masuk & Daftar (iterasi 1) ikut ditata ulang** sesuai A1/A1b/A2. Perilaku, route, validasi, dan pesan tetap sama; hanya tampilan. Tombol "Akun demo prototype" di A1 **tidak** dibuat (khusus prototype; mengisi kata sandi otomatis tidak pantas di aplikasi nyata).

## 6. Desain

### 6.1 Data (migration baru; migration lama tidak diubah)

`create_architect_profiles_table`:
| Kolom | Tipe |
|---|---|
| id | bigIncrements |
| user_id | FK `users.id`, **unique**, cascadeOnDelete |
| bio | text, nullable |
| specialization | string(100), nullable (PDF Tabel 3.12) |
| city | string(80), nullable (PDF Tabel 3.12) |
| experience_years | unsignedSmallInteger, nullable (PDF: SMALLINT) |
| phone | string(20), nullable |
| photo_url | string, nullable — path relatif di disk `public`, bukan URL penuh (nama kolom mengikuti model data `CLAUDE.md`) |
| verification_status | enum(draft, pending, verified, rejected), default `draft`, index |
| submitted_at | timestamp, nullable *[Claude]* |
| timestamps | |

`create_verification_logs_table`:
| Kolom | Tipe |
|---|---|
| id | bigIncrements |
| architect_id | FK `architect_profiles.id`, cascadeOnDelete |
| admin_id | FK `users.id` (restrict) |
| decision | enum(approved, rejected) |
| reason | text, nullable (wajib di level aplikasi jika `rejected`) |
| decided_at | timestamp |

Tanpa `created_at/updated_at` (log tidak diubah); model `$timestamps = false`.

`backfill_architect_profiles` (data migration): untuk setiap `users.role = architect` tanpa profil, sisipkan baris `draft`. `down()` tidak menghapus apa pun (tidak bisa membedakan baris hasil backfill) — dicatat di komentar.

Nama migration & urutan file: keputusan builder; timestamp setelah `2026_11_24_000001`.

Kolom lama di `users` (`phone`, `bio`, `experience_years`, dst.) tidak dipakai dan tidak dihapus.

### 6.2 Enum (`app/Enums`)

- `VerificationStatus`: `Draft`, `Pending`, `Verified`, `Rejected`.
  - `label()`: Draf, Menunggu verifikasi, Terverifikasi, Ditolak.
  - `badgeColor()` atau sejenisnya untuk komponen badge (abu, kuning, hijau, merah).
  - `canBeEditedByOwner()`: semua kecuali `Pending`.
  - `canBeSubmitted()`: `Draft`, `Rejected`.
- `VerificationDecision`: `Approved`, `Rejected`; `label()`: Disetujui, Ditolak.

### 6.3 Model

- `ArchitectProfile`: `belongsTo(User)`, `hasMany(VerificationLog, 'architect_id')`, `latestRejection()` (relasi `hasOne` ke log `rejected` terbaru, atau method), scope `verified()` (dipakai iterasi 3 & tim). Cast `verification_status` → enum, `submitted_at` → datetime. `$fillable`: `bio`, `specialization`, `city`, `experience_years`, `phone`. `photo_url`, `verification_status`, `submitted_at` diisi lewat `forceFill` oleh service. Accessor `photo_public_url` (atau di Resource) → `Storage::disk('public')->url($path)` atau null.
- `VerificationLog`: `belongsTo(ArchitectProfile, 'architect_id')`, `belongsTo(User, 'admin_id')` sebagai `admin`. Cast `decision` → enum, `decided_at` → datetime.
- `User`: tambah `hasOne(ArchitectProfile)` → `architectProfile`.
- Factory: `ArchitectProfileFactory` dengan state `draft()` (kosong), `complete()` (semua kolom + path foto palsu), `pending()`, `verified()`, `rejected()`; `VerificationLogFactory`.

### 6.4 Aturan status (dijalankan di service)

| Aksi | Dari status | Hasil | Jika tidak boleh |
|---|---|---|---|
| Simpan profil (arsitek) | draft | tetap draft | — |
| | rejected | tetap rejected (perbaiki, lalu ajukan) | — |
| | verified | **pending**, `submitted_at = now()`; kolom wajib lengkap | profil tak lengkap → 422 per kolom |
| | pending | — | 403 "Profil sedang ditinjau admin dan belum bisa diubah." |
| Ajukan verifikasi | draft, rejected | pending, `submitted_at = now()` | tak lengkap → 422 per kolom, mis. "Foto profil wajib diisi sebelum mengajukan verifikasi." |
| | pending, verified | — | 422 "Profil sudah diajukan atau sudah terverifikasi." |
| Setujui (admin) | pending | verified + log `approved` | status lain → 422 "Hanya profil yang menunggu verifikasi yang bisa diputuskan." |
| Tolak (admin) | pending | rejected + log `rejected` dengan alasan | idem; alasan kosong → 422 |

- Status + log ditulis dalam satu `DB::transaction` (`lockForUpdate` pada profil agar dua admin tidak memutus bersamaan — keputusan builder apakah perlu).
- Pengubahan `users.name` dan `architect_profiles` dalam satu transaksi.
- Kolom wajib untuk diajukan: nama, foto, bio, keahlian, kota, pengalaman, telepon. Daftarnya didefinisikan sekali (mis. konstanta/method di model atau service), dipakai pengajuan & simpan-saat-verified.

### 6.5 Foto

- Disimpan di `architect-photos/` disk `public` (nama direktori di `config/teman_arsitek.php`), nama file acak dari `store()`.
- Ganti foto: simpan file baru → update DB dalam transaksi → **setelah commit** hapus file lama. Jika transaksi gagal, hapus file baru. Tidak ada file yatim (NFR-07).
- Opsi "hapus foto" tanpa mengganti: tidak dibuat (YAGNI).

### 6.6 Aktif/nonaktif akun (FR-09)

- `UserAccountService::changeStatus(User $target, UserStatus $status)`: set status; jika `Inactive` → cabut token API (`AuthService::revokeApiToken`). Sesi web berakhir di permintaan berikutnya lewat middleware `active` (keputusan §5.10).
- `UserPolicy::changeStatus(User $admin, User $target)`: target bukan admin → selain itu 403 "Akun admin tidak bisa diubah statusnya."
- Status arsitek nonaktif tidak mengubah `verification_status`. Catatan untuk iterasi 3 & tim: halaman publik/pencarian juga harus mensyaratkan `users.status = active`.

### 6.7 Lapisan

**Form Request** (`app/Http/Requests/...`, pesan & atribut Indonesia, dipakai web & API):
- `Architect/UpdateArchitectProfileRequest`: `name` required|string|max:100; `bio` nullable|string|max:2000; `specialization` nullable|string|max:100; `city` nullable|string|max:80; `experience_years` nullable|integer|min:0|max:(config, 60); `phone` nullable|string|regex (angka, `+`, spasi, `-`)|min:8|max:20; `photo` nullable|image|mimes:jpg,jpeg,png|max:5120. Angka batas dari config.
- `Admin/RejectArchitectRequest`: `reason` required|string|max:1000.
- `Admin/ChangeUserStatusRequest`: `status` required|`Rule::enum(UserStatus::class)`.
- `Admin/ArchitectIndexRequest` / `UserIndexRequest` (opsional, keputusan builder): `search` nullable|string|max:100, `status`/`role` nullable|enum.

**Service** (`app/Services`):
- `ArchitectProfileService`: `update(ArchitectProfile, array $data, ?UploadedFile $photo)`, `submit(ArchitectProfile)`, `missingRequiredFields(ArchitectProfile): array`.
- `VerificationService`: `approve(ArchitectProfile, User $admin)`, `reject(ArchitectProfile, User $admin, string $reason)`, `paginateForAdmin(?string $search, ?VerificationStatus $status)` (eager load `user`; cari di nama/email/kota; urut `pending` terlama dulu lalu terbaru; per halaman dari config), `countByStatus(?string $search): array` (satu query `GROUP BY`, untuk tab D2).
- `UserAccountService`: `changeStatus(...)`, `paginateForAdmin(?string $search, ?UserRole $role, ?UserStatus $status)` (admin ikut tampil, tanpa tombol; baris sendiri berlabel "Akun kamu"), `countByRole(?string $search): array` (satu query `GROUP BY`, untuk tab D5).
- `AuthService::register`: buat profil `draft` untuk arsitek dalam transaksi.
- Pelanggaran aturan status dilempar sebagai exception domain (mis. `App\Exceptions\Architect\...`) yang dirender 422 (JSON) / kembali ke form dengan error (web). Nama & bentuk: keputusan builder; hindari duplikasi `render()` seperti temuan iterasi 1.

**Policy** (`app/Policies`):
- `ArchitectProfilePolicy`: `update` (pemilik dan status bisa diedit; pesan 403 khusus saat `pending`), `submit` (pemilik).
- `UserPolicy::changeStatus`.
- Peran tetap lewat middleware `role:` di grup route, bukan di policy.

**Controller tipis**:
- Web: `Web\Architect\ProfileController` (edit, update, submit), route `architect.dashboard` cukup `Route::redirect`/redirect ke `architect.profile.edit` (§5.13), `Web\Admin\ArchitectController` (index, show, approve, reject), `Web\Admin\UserController` (index, updateStatus).
- API: `Api\Architect\ProfileController` (show, update, submit), `Api\Admin\ArchitectController` (index, show, approve, reject), `Api\Admin\UserController` (index, updateStatus).

**API Resource**:
- `ArchitectProfileResource`: `id, user (UserResource), bio, specialization, city, experience_years, phone, photo_url (URL penuh atau null), verification_status, verification_status_label, submitted_at, missing_fields (hanya untuk pemilik/admin), latest_rejection_reason`.
- `VerificationLogResource`: `id, decision, decision_label, reason, decided_at, admin {id, name}`.
- Detail admin menyertakan `verification_logs`.
- Daftar: koleksi ber-pagination standar Laravel (`data`, `links`, `meta`) dengan `message`.

### 6.8 Route

API (prefix `/api`):
| Method | URI | Middleware | Ket. |
|---|---|---|---|
| GET | /architect/profile | auth.token, role:architect | profil milik sendiri |
| PUT | /architect/profile | idem | multipart; Postman mengirim POST + `_method=PUT` karena PHP tidak mem-parse multipart PUT |
| POST | /architect/profile/submit | idem | ajukan verifikasi |
| GET | /admin/architects?search=&status=&page= | auth.token, role:admin | FR-07 |
| GET | /admin/architects/{architectProfile} | idem | detail + log |
| POST | /admin/architects/{architectProfile}/approve | idem | FR-08 |
| POST | /admin/architects/{architectProfile}/reject | idem | `reason` wajib |
| GET | /admin/users?search=&role=&status=&page= | idem | daftar akun |
| PATCH | /admin/users/{user}/status | idem | FR-09, `status` |

`/api/admin/ping` dipertahankan (dipakai tes RBAC iterasi 1).

Web:
| Method | URI | Nama | Middleware |
|---|---|---|---|
| GET | /arsitek/dasbor | architect.dashboard | auth, active, role:architect (sudah ada; kini redirect ke `architect.profile.edit`, §5.13) |
| GET | /arsitek/profil | architect.profile.edit | idem |
| PUT | /arsitek/profil | architect.profile.update | idem |
| POST | /arsitek/profil/ajukan | architect.profile.submit | idem |
| GET | /admin/arsitek | admin.architects | auth, active, role:admin (sudah ada; kini data asli) |
| GET | /admin/arsitek/{architectProfile} | admin.architects.show | idem |
| POST | /admin/arsitek/{architectProfile}/setujui | admin.architects.approve | idem |
| POST | /admin/arsitek/{architectProfile}/tolak | admin.architects.reject | idem |
| GET | /admin/pengguna | admin.users | idem (sudah ada; kini data asli) |
| PATCH | /admin/pengguna/{user}/status | admin.users.status | idem |

- `{architectProfile}` dan `{user}` memakai route model binding (`whereNumber`).
- `/arsitek` dan `/arsitek/{id}` tetap dicadangkan untuk halaman publik iterasi 3; route area arsitek di atas memakai segmen kata (`dasbor`, `profil`) sehingga tidak bentrok.

### 6.9 Tampilan (acuan: `docs/desain/1-Prototype-HiFi/`)

Umum: Bahasa Indonesia sehari-hari, aksen hijau, status dengan badge berwarna, responsif 360 px, atribut `autocomplete` di input (temuan tunda iterasi 1), pesan flash `status` ditampilkan (temuan tunda iterasi 1). Desain dibuat untuk 1440 px; tata letak ≤ 768 px dan 360 px diturunkan builder (kolom ditumpuk, tabel digulir horizontal, sidebar admin disembunyikan di balik tombol menu).

**Token visual** (dari SVG; ditulis sekali sebagai CSS custom properties di satu berkas, mis. `public/style/panel.css` — proyek tidak memakai build Vite, jadi CSS biasa seperti berkas `public/style` lain):
| Peran | Nilai |
|---|---|
| Font | Inter (400/500/600/700), fallback `system-ui, sans-serif` |
| Teks utama / sekunder / redup | `#0f172a` / `#64748b` / `#94a3b8` (label `#334155`) |
| Latar halaman / kartu / garis | `#f8fafc` / `#ffffff` / `#e2e8f0` |
| Aksen (tombol utama, menu aktif, tautan) | `#15803d`, latar lembut `#dcfce7` |
| Bahaya (tolak, nonaktifkan, error) | `#b91c1c`, garis `#fca5a5`, latar `#fee2e2` |
| Tab terpilih | latar `#0f172a`, teks putih |
| Badge | Terverifikasi/Aktif hijau (`#dcfce7`/`#15803d`), Menunggu kuning (`#fef3c7`/`#b45309`), Ditolak merah (`#fee2e2`/`#b91c1c`), Draf/Nonaktif abu (`#f1f5f9`/`#475569`); semuanya pil dengan titik di depan |
| Bentuk | kartu radius ±16 px garis 1 px, input & tombol radius ±8–10 px tinggi ±44 px, avatar inisial bulat berwarna pastel |

Ikon garis (rumah, perisai, gambar, pengguna, mata, unggah, centang, silang): SVG inline di komponen `icon`, tidak menambah pustaka ikon baru.

Komponen baru (`resources/views/components`), dipakai ulang di iterasi 3–4: `status-badge` (menerima enum `VerificationStatus` atau `UserStatus`), `avatar` (foto atau inisial), `icon`, `filter-tabs` (tab berlabel + jumlah, mempertahankan query `search`), `search-box`, `modal` (pakai `<dialog>`), serta `form/textarea` dan `form/file` sesuai kebutuhan. Pakai ulang `form/input`, `form/error`, `alert`, `button` yang sudah ada; boleh disesuaikan gayanya asal pemakainya di iterasi 1 tetap jalan.

**Halaman Masuk & Daftar (A1, A1b, A2; §5.15)** — layout baru `layouts/auth.blade.php`:
- Dua kolom: panel kiri hijau gradasi (logo, judul besar, satu kalimat, tiga poin centang: "Arsitek diverifikasi admin", "Portofolio ditinjau sebelum tampil", "Gratis untuk calon klien"); panel kanan form. ≤ 768 px: panel kiri disembunyikan/diringkas jadi logo di atas form.
- Masuk: judul "Masuk ke akunmu", email, kata sandi, tombol hijau penuh "Masuk", tautan "Daftar sekarang", tautan "← Kembali ke beranda". Login gagal / akun nonaktif / throttle: kotak merah di atas form (A1b) dengan pesan yang sudah ada.
- Daftar: judul "Buat akun baru", pilihan peran sebagai dua kartu radio (Klien: "Saya mencari arsitek untuk proyek saya"; Arsitek: "Saya ingin menampilkan profil & karya"; kartu terpilih bergaris hijau), Nama lengkap, Email, Kata sandi (petunjuk "Minimal 8 karakter."), Ulangi kata sandi, tombol "Buat Akun", info "Akun admin tidak bisa didaftarkan di sini.", tautan "Masuk". Pesan error `throttle` ikut ditampilkan (temuan tunda iterasi 1).
- Tidak ada perubahan route, Form Request, atau service auth. Tes iterasi 1 harus tetap lulus.

**Area arsitek (R1; §5.13)** — layout baru `layouts/architect.blade.php`:
- Navbar putih: logo "Teman Arsitek" kiri; menu tengah "Profil Saya" (aktif, pil hijau), "Portofolio Saya" dan "Lihat Halaman Publik" (non-aktif dengan label "Segera hadir" sampai iterasi 3); kanan avatar + nama + tombol "Keluar". ≤ 768 px: menu jadi baris yang bisa digulir atau tombol menu.
- Halaman Profil Saya (`/arsitek/profil`):
  - Judul "Profil Saya", subjudul "Data ini yang dilihat calon klien di halaman profilmu.", badge status di kanan.
  - Pita info per status: draf — "Profil kamu masih **Draf**. Lengkapi data lalu klik **Ajukan Verifikasi** agar profil tampil ke calon klien."; menunggu — "Profil sedang ditinjau admin. Data belum bisa diubah."; terverifikasi — "Profil kamu sudah terverifikasi dan tampil ke calon klien."; ditolak — kotak merah berisi alasan penolakan terakhir + "Perbaiki data lalu ajukan ulang."
  - Kolom kiri: kartu foto (avatar besar/foto, tombol "Ganti foto", "JPG atau PNG, maks 5 MB."), lalu kartu "Langkah verifikasi" (1 Lengkapi profil, 2 Ajukan verifikasi, 3 Ditinjau admin, 4 Tampil di katalog) dengan langkah aktif/selesai sesuai status. Bila ada kolom yang belum lengkap, tampilkan daftarnya di kartu ini.
  - Kolom kanan: kartu "Data Profil", grid dua kolom: Nama lengkap*, Keahlian*, Kota domisili*, Pengalaman (tahun)*, Nomor telepon* ("Hanya terlihat oleh pengguna yang sudah masuk."), Bio singkat* lebar penuh ("Disarankan 2–5 kalimat."). Tanda * = wajib untuk mengajukan, bukan untuk menyimpan draf. Tanpa "Nama studio / biro" (§5.12).
  - Footer form: "Simpan perubahan" (sekunder) dan "Ajukan Verifikasi" (utama, ikon perisai; tampil/aktif hanya bila `canBeSubmitted()`). Saat `pending`: semua input `disabled`, kedua tombol tidak tampil. Saat `verified`: tombol Ajukan tidak tampil; peringatan di dekat Simpan: "Menyimpan perubahan akan mengirim profil untuk ditinjau ulang dan menyembunyikannya dari publik sampai disetujui."
  - ≤ 768 px: kolom kiri di atas, form satu kolom, tombol penuh lebar.
- `arsitek/dashboard.blade.php` dan `arsitek/arsitek.blade.php` lama tidak dipakai dan **tidak dihapus** (perlu izin Samuel); dicatat di laporan.

**Area admin (D2, D3, D3b, D5)** — layout baru `layouts/admin.blade.php`:
- Sidebar putih lebar ±264 px: logo; grup "MENU ADMIN" (Dashboard, Kelola Arsitek, Moderasi Portofolio, Kelola Pengguna — item aktif pil hijau); grup "FITUR TIM LAIN" (Paket Jasa, Pemesanan, Pembayaran, Laporan — abu dengan label "Segera hadir"); "Keluar" merah di bawah. Kontrak menu `partials/admin-sidebar` untuk tim tetap (cara menambah menu tidak berubah; label "Manajemen …" menjadi "Kelola …"). ≤ 768 px: sidebar tersembunyi, dibuka lewat tombol menu di header.
- Header halaman: judul + subjudul kiri, avatar + nama + email admin kanan.
- `admin/dashboard` dan `admin/portofolio` pindah ke layout ini di iterasinya masing-masing; Dashboard & Moderasi Portofolio tetap bisa diklik di sidebar.
- **Kelola Arsitek (D2, `/admin/arsitek`)** — subjudul "Verifikasi dan pantau data arsitek": kotak cari "Cari nama atau email arsitek…" (juga cocok ke kota, §6.7); tab status dengan jumlah: Menunggu (default), Terverifikasi, Ditolak, Draf, Semua. Jumlah dihitung dengan satu query agregat `GROUP BY verification_status` (mis. `VerificationService::countByStatus()`), bukan per baris. Tabel: Arsitek (avatar + nama + email), Kota, Pengalaman ("7 tahun"), Diajukan ("23 Nov 2026", "—" bila belum), Status (badge), tombol "Tinjau" hijau. Pagination di bawah, mempertahankan query. Empty state per tab, mis. "Tidak ada arsitek yang menunggu verifikasi."
- **Tinjau Arsitek (D3, `/admin/arsitek/{id}`)** — subjudul "Periksa data sebelum memutuskan"; breadcrumb "Kelola Arsitek / Nama". Kartu kiri: avatar/foto besar, nama, email, badge; grid label-di-atas-nilai: Keahlian, Kota domisili, Pengalaman, Telepon, Bergabung (bulan tahun); Bio. Bagian "Jumlah portofolio" dan kartu "Portofolio" **tidak** dibuat sekarang (iterasi 3). Kolom kanan: kartu "Keputusan verifikasi" (status saat ini, tanggal diajukan, tombol "Setujui" hijau penuh dan "Tolak" outline merah — hanya saat `pending`; selain itu kalimat status, mis. "Profil ini belum diajukan."), catatan "Penolakan wajib disertai alasan. Setiap keputusan dicatat di log."; kartu "Riwayat keputusan" (tanggal, admin, keputusan, alasan; kosong: "Belum ada keputusan."). Tidak ada tombol aktif/nonaktif di sini (§5.14). ≤ 1024 px: kolom kanan pindah ke bawah.
- **Modal tolak (D3b)** — `<dialog>`: judul "Tolak verifikasi {nama}?", teks "Alasan akan dikirim ke arsitek supaya ia bisa memperbaiki data lalu mengajukan ulang.", textarea "Alasan penolakan*" (placeholder "mis. Foto profil belum ada dan pengalaman belum dijelaskan."), tombol "Batal" dan "Tolak Verifikasi" merah. Validasi tetap di server: bila alasan kosong, halaman dimuat ulang dengan modal terbuka dan pesan "Alasan penolakan wajib diisi." di bawah textarea (garis merah). Tanpa JavaScript, form tolak tetap bisa dipakai (mis. form tampil di bawah kartu keputusan) — keputusan builder.
- **Kelola Pengguna (D5, `/admin/pengguna`)** — subjudul "Akun nonaktif tidak bisa masuk ke sistem": kotak cari "Cari nama atau email…"; tab peran dengan jumlah: Semua, Klien, Arsitek, Admin (satu query agregat). Tabel: Pengguna (avatar + nama + email), Peran (pil abu), Bergabung ("Jun 2026"), Status (badge Aktif/Nonaktif), aksi: "Nonaktifkan" (outline merah, minta konfirmasi) atau "Aktifkan" (outline netral). Baris admin yang sedang login: teks "Akun kamu"; admin lain: tanpa tombol. Filter `status` tetap didukung lewat query/API meski tidak ada tab-nya. Pagination.
- Aksi yang mengubah data memakai form POST/PATCH + `@csrf`; penonaktifan meminta konfirmasi (`confirm()` cukup), penolakan memakai modal.

Saat mengerjakan tampilan, pakai skill `ui-ux-pro-max:ui-ux-pro-max` (sesuai `docs/ui-profil-arsitek.md`). Setelah tampilan jadi, bandingkan tangkapan layar halaman asli dengan PNG/SVG desain pada 1440 px dan 360 px.

### 6.10 Konfigurasi (`config/teman_arsitek.php`)

Tambah: `pagination.per_page` (10), `architect.max_experience_years` (60), `uploads.max_image_kb` (5120), `uploads.image_mimes` (`jpg,jpeg,png`), `uploads.architect_photo_dir` (`architect-photos`).

### 6.11 Seeder

- `DatabaseSeeder` (tetap idempoten berdasarkan email; tidak menimpa data yang ada):
  - `arsitek1` verified (lengkap + 1 log approved oleh admin), `arsitek2` pending (lengkap, `submitted_at` terisi), `arsitek3` rejected (lengkap + log rejected dengan alasan), `arsitek4` draft setengah terisi, `arsitek5` draft kosong, `arsitek.nonaktif` verified tapi akun nonaktif.
  - Profil seeder hanya diisi jika profil masih `draft` kosong (tidak menimpa isian manual, mis. akun Samuel yang didaftarkan sendiri).
  - Foto demo: *[Claude]* dibuat dengan `UploadedFile::fake()->image(...)` disimpan ke disk `public`, atau path dibiarkan null untuk akun tanpa foto — keputusan builder, asal file benar-benar ada untuk profil yang berstatus lengkap.
- Tabel akun demo di PANDUAN-TIM diperbarui dengan kolom status verifikasi.

### 6.12 Pengujian (Feature, `tests/Feature/...`)

Web & API, minimal:
- Registrasi arsitek membuat profil `draft`; registrasi klien tidak. Migration backfill membuat profil untuk arsitek lama.
- Profil: lihat milik sendiri (200); simpan draft sebagian (200, tetap draft); validasi gagal (422: pengalaman negatif/terlalu besar, telepon tidak valid, teks terlalu panjang) dengan pesan Indonesia; foto JPG/PNG diterima & tersimpan di disk `public` (`Storage::fake('public')`), path di DB; foto PDF/GIF dan > 5 MB → 422; ganti foto menghapus file lama.
- Status: simpan saat `pending` → 403; simpan saat `verified` → `pending`; simpan saat `rejected` tetap `rejected`; ajukan dari draft lengkap → `pending` + `submitted_at`; ajukan tidak lengkap → 422 dengan kolom yang kurang; ajukan saat `pending`/`verified` → 422.
- Admin: daftar (200) dengan cari nama/email/kota & filter status; pagination; tidak ada N+1 (mis. hitung query atau `preventLazyLoading` di test); detail berisi log.
- Setujui `pending` → verified + 1 log approved berisi admin_id; tolak tanpa alasan → 422 dan status tidak berubah; tolak dengan alasan → rejected + log; memutus profil yang bukan `pending` → 422.
- FR-09: nonaktifkan arsitek → token API lama 401/403, sesi web keluar di permintaan berikutnya, login ditolak; aktifkan kembali → bisa login; ubah status admin → 403; status tidak valid → 422. Klien nonaktif di halaman publik ikut keluar (§5.10).
- RBAC: tanpa token → 401; klien/admin ke endpoint arsitek → 403; arsitek/klien ke endpoint admin → 403; tamu web → redirect login.
- Kepemilikan: endpoint arsitek selalu memakai profil milik user yang login (tidak ada ID di URL), jadi tidak ada jalan mengubah profil orang lain; tetap uji bahwa arsitek A tidak bisa memengaruhi profil B lewat parameter tambahan (mis. `user_id`, `verification_status` di body diabaikan).
- Respons tidak memuat `password`/`api_token`.
- Tampilan: `/arsitek/dasbor` → redirect ke `/arsitek/profil`; login arsitek berakhir di Profil Saya; jumlah di tab D2/D5 sama dengan hitungan langsung dari DB; Profil Saya `pending` merender input `disabled` tanpa tombol Simpan/Ajukan; tolak tanpa alasan mengembalikan error `reason` (modal terbuka); baris admin yang login berlabel "Akun kamu" tanpa tombol; halaman Masuk/Daftar memuat pesan `throttle`. Semua tes iterasi 1 tetap lulus setelah tampilan auth ditata ulang.

`php artisan test` lulus dan `./vendor/bin/pint` dijalankan sebelum dinyatakan selesai.

### 6.13 Dokumen & Postman

- `docs/TemanArsitek.postman_collection.json`: folder "Profil Arsitek" dan "Admin – Arsitek & Pengguna" untuk semua endpoint §6.8, termasuk contoh 401/403/422 dan upload foto (form-data).
- `docs/PANDUAN-TIM.md`: `$user->architectProfile` kini tersedia; enum `VerificationStatus`; scope `ArchitectProfile::verified()`; syarat "verified **dan** akun aktif" untuk tampil/dipesan; akun demo dengan status verifikasi; `storage:link`.
- `README.md` baris tentang `ADMIN_REGISTRATION_CODE` diperbaiki (sudah tidak dipakai sejak iterasi 1).
- `docs/laporan/iterasi-2-ringkasan.md`: ringkasan Bab 3.4 + skenario black box Bab 3.5.

## 7. Langkah kerja & commit

- Branch baru dari `master`: `feat/iterasi-2-profil-verifikasi`; commit kecil per langkah, mis. `feat(architect): tabel architect_profiles dan verification_logs`, `feat(architect): simpan dan ajukan profil`, `feat(admin): setujui dan tolak verifikasi`, `feat(admin): aktif/nonaktif akun`.
- Perintah yang butuh konfirmasi Samuel sebelum dijalankan di DB dev: `php artisan migrate` (menambah 2 tabel + backfill), `php artisan db:seed`, `php artisan storage:link`.
- Urutan yang disarankan: data & enum → profil arsitek (API lalu web) → verifikasi admin → aktif/nonaktif → seeder → dokumen/Postman → ringkasan.

## 8. Diserahkan ke builder

- Nama berkas migration, exception domain, komponen Blade tambahan, controller dashboard vs view.
- Bentuk sidebar mobile, tata letak ≤ 768 px / 360 px, dan detail kecil yang tidak terlihat di desain, selama mengikuti desain hi-fi, §6.9, dan NFR-05/06.
- Apakah `lockForUpdate` dipakai pada keputusan verifikasi.
- Apakah admin ikut tampil di daftar Manajemen User (tanpa tombol).
- Cara membuat foto demo di seeder.

## 9. Laporan untuk kelompok

- `$user->architectProfile` tersedia dan selalu ada untuk akun arsitek; FK dari fitur lain tetap ke `architect_profiles.id`.
- Arsitek boleh tampil/dipesan hanya jika `verification_status = verified` **dan** `users.status = active`; pakai scope `ArchitectProfile::verified()` + cek status akun.
- Middleware `active` kini berlaku di seluruh halaman web: akun yang dinonaktifkan admin langsung keluar di halaman mana pun.
- Kolom profil lama di `users` tetap tidak dipakai; data profil arsitek ada di `architect_profiles`.
