# Ringkasan Iterasi 2 — Profil Arsitek, Verifikasi, dan Kelola Pengguna

Cakupan: FR-05 s.d. FR-09, NFR-02, NFR-04, NFR-05, NFR-06, NFR-07 (menyentuh NFR-03, NFR-08). Tampilan mengikuti desain hi-fi `docs/desain/1-Prototype-HiFi` (layar R1, D2, D3, D5, A1, A2). Hasil pengujian akhir: 179 tes lulus (739 assertion).

## A. Bahan Bab 3.4 — Implementasi

### A.1 Struktur lapisan

Pola tetap sama dengan iterasi 1: **Form Request** → **Controller tipis** (web dan API memanggil service yang sama) → **Service** → **Model/Enum** → **Resource/View**. Kepemilikan data diperiksa **Policy**, peran diperiksa middleware `role:` di grup route.

| Lapisan | Berkas | Peran |
|---|---|---|
| Enum | `app/Enums/VerificationStatus.php` | `draft`, `pending`, `verified`, `rejected`; `label()` Indonesia, `badgeVariant()`, `canBeEditedByOwner()` (bukan `pending`), `canBeSubmitted()` (`draft`/`rejected`) |
| Enum | `app/Enums/VerificationDecision.php` | `approved`, `rejected` untuk log keputusan |
| Migration | `2026_12_03_000001_create_architect_profiles_table.php` | Tabel profil, `user_id` unik + cascade, indeks `verification_status`, `submitted_at` |
| Migration | `2026_12_03_000002_create_verification_logs_table.php` | Log keputusan: `architect_id` (cascade), `admin_id` (restrict), `decision`, `reason`, `decided_at` |
| Migration | `2026_12_03_000003_backfill_architect_profiles.php` | Membuat profil draf untuk akun arsitek lama yang belum punya profil (per 500 baris) |
| Model | `ArchitectProfile.php`, `VerificationLog.php`, relasi `User::architectProfile()` | Daftar kolom wajib sebelum diajukan, scope `verified()`, relasi `latestRejection()`, `photoPublicUrl()` |
| Form Request | `Architect/UpdateArchitectProfileRequest.php` | Validasi profil + foto (`mimes:jpg,jpeg,png`, `max:5120`), nomor telepon, pengalaman 0–60 |
| Form Request | `Admin/RejectArchitectRequest.php`, `ArchitectIndexRequest.php`, `ChangeUserStatusRequest.php`, `UserIndexRequest.php` | Alasan tolak wajib; filter status/peran dan kata kunci tervalidasi |
| Service | `ArchitectProfileService.php` | `update` (simpan profil + foto dalam transaksi), `submit`, `missingRequiredFields` |
| Service | `VerificationService.php` | `approve`/`reject` (transaksi + `lockForUpdate`, catat log), `paginateForAdmin`, `countByStatus` |
| Service | `UserAccountService.php` | `changeStatus` (nonaktif → token API dicabut), `paginateForAdmin`, `countByRole` |
| Pendukung | `app/Support/LikePattern.php` | Pencarian `LIKE` aman: `%` dan `_` dari pengguna dianggap huruf biasa |
| Policy | `ArchitectProfilePolicy.php`, `UserPolicy.php` | Hanya pemilik yang boleh mengubah profil; profil `pending` terkunci; status akun admin tidak bisa diubah |
| Resource | `ArchitectProfileResource.php`, `VerificationLogResource.php` | JSON profil (URL foto penuh, kolom yang kurang, alasan penolakan terakhir) tanpa data rahasia |
| Controller API | `Api/Architect/ProfileController`, `Api/Admin/ArchitectController`, `Api/Admin/UserController` | 9 endpoint baru (lihat README) |
| Controller Web | `Web/Architect/ProfileController`, `Web/Admin/ArchitectController`, `Web/Admin/UserController` | Halaman Profil Saya, Kelola/Tinjau Arsitek, Kelola Pengguna |
| Middleware | `bootstrap/app.php` | `EnsureAccountIsActive` dipasang di seluruh grup web: akun yang dinonaktifkan langsung keluar di halaman mana pun |
| Tampilan | `public/style/panel.css`, `public/js/panel.js`, `layouts/{admin,architect,auth}`, `components/*` | Token warna, komponen badge/avatar/tab/modal/pagination, tabel yang menjadi kartu di ponsel, sidebar laci, mobile-first sampai 360 px |
| Seeder | `ArchitectProfileSeeder.php` | Profil demo dengan semua status (lihat A.5) |

### A.2 Alur ubah dan ajukan profil (FR-05, FR-06)

1. Arsitek membuka `/arsitek/profil` (atau `GET /api/architect/profile`). `/arsitek/dasbor` diarahkan ke halaman ini.
2. `PUT /arsitek/profil` divalidasi `UpdateArchitectProfileRequest`; gagal → kembali ke form dengan pesan per kolom (API: 422).
3. `ArchitectProfilePolicy::update` menolak bukan pemilik dan profil berstatus `pending` (403 "Profil sedang ditinjau admin dan belum bisa diubah.").
4. `ArchitectProfileService::update`: foto baru disimpan dulu di disk `public`, lalu dalam `DB::transaction` nama akun dan kolom profil diperbarui. Profil `verified` yang diubah wajib tetap lengkap dan kembali ke `pending` (perlu ditinjau ulang). Jika transaksi gagal, foto baru dihapus; jika berhasil, foto lama dihapus, jadi tidak ada berkas yatim.
5. Tombol **Ajukan Verifikasi** mengirim `intent=submit`: profil disimpan lalu `submit()` memeriksa status (`draft`/`rejected`) dan kelengkapan. Kolom yang kurang dilaporkan satu per satu ("Bio wajib diisi sebelum mengajukan verifikasi."). Berhasil → `pending` dan `submitted_at` diisi.

### A.3 Alur verifikasi admin (FR-07, FR-08)

1. `/admin/arsitek` menampilkan tab status beserta jumlahnya (satu query agregat `countByStatus`), kotak cari (nama, email, kota), dan pagination 10 baris. Tab bawaan: Menunggu; antrean diurutkan dari yang paling lama diajukan.
2. Detail `/admin/arsitek/{id}` menampilkan data profil dan riwayat keputusan.
3. **Setujui** / **Tolak** memanggil `VerificationService`. Dalam transaksi, baris profil dikunci (`lockForUpdate`) lalu statusnya diperiksa ulang. Jika bukan `pending` (mis. dua admin menekan bersamaan), keputusan ditolak dan tidak ada log ganda.
4. Tolak wajib alasan (`RejectArchitectRequest`); alasan disimpan di `verification_logs` dan ditampilkan ke arsitek di halaman Profil Saya.

### A.4 Alur aktif/nonaktif akun (FR-09)

1. `/admin/pengguna` menampilkan tab peran dengan jumlah, pencarian, dan status akun.
2. `PATCH /admin/pengguna/{id}/status` → `UserPolicy` menolak target admin → `UserAccountService::changeStatus`.
3. Nonaktif: token API dicabut (permintaan API berikutnya 401) dan sesi web keluar pada permintaan berikutnya dengan pesan "Akun Anda dinonaktifkan."; login berikutnya ditolak. Tombol Nonaktifkan meminta konfirmasi.

### A.5 Data uji (seeder)

`php artisan db:seed` (kata sandi `password`): `arsitek1` verified (lengkap + foto, log disetujui), `arsitek2` pending, `arsitek3` rejected (dengan alasan), `arsitek4` draf setengah terisi, `arsitek5` draf kosong, `arsitek.nonaktif` verified tetapi akun nonaktif. Foto demo berupa PNG yang dibuat seeder. Seeder hanya mengisi profil yang masih draf kosong, sehingga aman dijalankan ulang dan tidak menimpa isian manual.

### A.6 Keputusan desain dan keamanan

- Kolom yang tidak boleh diisi pengguna (`verification_status`, `photo_url`, `submitted_at`, `user_id`) tidak ada di `$fillable` dan diabaikan bila dikirim.
- Nomor telepon hanya ditampilkan ke pengguna yang sudah masuk (catatan untuk fitur publik).
- Pencarian memakai karakter escape `!` agar `%`/`_` dari pengguna tidak menjadi wildcard (berlaku di MySQL dan SQLite).
- Unggah foto lewat API dengan `multipart/form-data` memakai `POST` + `_method=PUT`, karena PHP tidak membaca berkas pada request PUT multipart.
- Halaman diperiksa pada lebar 1440 dan 360 px: tabel berubah menjadi kartu di layar ≤ 768 px, sidebar admin menjadi laci (tutup dengan Esc atau klik di luar), target sentuh ≥ 44 px, fokus terlihat, dan animasi dimatikan bila `prefers-reduced-motion`.

## B. Bahan Bab 3.5 — Skenario black box

Diturunkan dari tes di `tests/Feature/Architect/*`, `tests/Feature/Admin/*`, `tests/Feature/Web/AuthPagesTest.php`, `tests/Feature/Auth/SeederTest.php`, dan `tests/Unit/Enums/VerificationStatusTest.php`. Semua skenario diuji di tingkat **HTTP** (permintaan penuh lewat middleware, controller, dan service) kecuali ditandai lain.

| ID | FR/NFR | Skenario | Langkah | Data uji | Hasil yang diharapkan |
|---|---|---|---|---|---|
| BB-PRF-01 | FR-05 | Registrasi arsitek membuat profil draf | Daftar sebagai arsitek | role `architect` | Profil `draft` terbentuk; klien tidak mendapat profil |
| BB-PRF-02 | FR-05 | Arsitek melihat profil sendiri | Buka `/arsitek/profil` / GET `/api/architect/profile` | Akun arsitek | 200; data profil, status, daftar kolom yang belum lengkap |
| BB-PRF-03 | FR-05 | `/arsitek/dasbor` diarahkan | Buka `/arsitek/dasbor` | Akun arsitek | Redirect ke `/arsitek/profil` |
| BB-PRF-04 | FR-05 | Simpan draf setengah terisi | Ubah sebagian kolom, Simpan | Kota saja | 200 / "Profil berhasil disimpan."; status tetap `draft` |
| BB-PRF-05 | FR-05, NFR-05 | Validasi berbahasa Indonesia | Kirim data tidak valid | nama kosong; bio 2001 karakter; pengalaman -1 / 61 | 422: "Nama lengkap wajib diisi.", "Bio maksimal 2000 karakter.", galat pada `experience_years` |
| BB-PRF-06 | FR-05, NFR-04 | Unggah foto JPG/PNG | Pilih foto lalu Simpan | `foto.jpg` 100 KB | Tersimpan di `architect-photos/`; URL foto muncul di respons |
| BB-PRF-07 | NFR-04 | Foto salah tipe | Unggah | `anim.gif`, PDF | 422 "Foto harus berformat JPG atau PNG." |
| BB-PRF-08 | NFR-04 | Foto terlalu besar | Unggah | JPG 5121 KB | 422 "Ukuran foto maksimal 5 MB." |
| BB-PRF-09 | NFR-07 | Ganti foto tidak meninggalkan berkas lama | Unggah foto baru | Profil dengan foto lama | Berkas lama terhapus, berkas baru ada |
| BB-PRF-10 | NFR-07 | Simpan gagal tidak meninggalkan berkas baru | Ubah profil terverifikasi dengan bio kosong + foto baru | bio `''` | 422 "Bio wajib diisi sebelum mengajukan verifikasi."; foto lama tetap; foto baru tidak tersimpan; status tetap `verified` |
| BB-PRF-10b | NFR-07 | Penulisan foto ke disk gagal (tingkat Service) | Simpan profil saat disk gagal menulis | Profil dengan foto lama | Galat "Foto gagal disimpan. Coba lagi."; foto lama dan path-nya tetap |
| BB-PRF-11 | FR-05 | Kolom terlarang diabaikan | Kirim `verification_status`, `photo_url`, `user_id` | `verified` | Status dan pemilik tidak berubah |
| BB-PRF-12 | FR-06 | Ajukan profil lengkap | Klik Ajukan Verifikasi | Profil draf lengkap | Status `pending`; `submitted_at` terisi; pesan "Profil berhasil diajukan. Admin akan meninjaunya." |
| BB-PRF-13 | FR-06 | Ajukan profil belum lengkap | Klik Ajukan Verifikasi | Profil tanpa foto & bio | 422; pesan per kolom, mis. "Bio wajib diisi sebelum mengajukan verifikasi."; status tetap `draft` (isian tetap tersimpan di web) |
| BB-PRF-14 | FR-06 | Ajukan ulang saat sudah pending/verified | Ajukan lagi | Profil `pending` / `verified` | 422 "Profil sudah diajukan atau sudah terverifikasi." |
| BB-PRF-15 | FR-06 | Profil pending terkunci | Ubah profil | Profil `pending` | Form tampil hanya-baca; PUT → 403 "Profil sedang ditinjau admin dan belum bisa diubah." |
| BB-PRF-16 | FR-06 | Ubah profil terverifikasi | Ubah bio lalu Simpan | Profil `verified` | Status kembali `pending` (ditinjau ulang) |
| BB-PRF-17 | FR-06 | Profil ditolak menampilkan alasan | Buka Profil Saya | Profil `rejected` + log | Alasan penolakan terakhir tampil; simpan tetap `rejected` sampai diajukan ulang |
| BB-PRF-18 | FR-04, NFR-02 | Akses profil oleh peran lain | GET/PUT profil | tanpa token; token klien; token admin | 401; 403; 403 |
| BB-VER-01 | FR-07 | Daftar arsitek dengan tab status | Buka `/admin/arsitek` | Data campuran | Tab Menunggu aktif; jumlah per tab sama dengan hitungan DB; urutan menunggu terlama di atas |
| BB-VER-02 | FR-07 | Cari arsitek | Ketik kata kunci | nama / email / kota | Hanya baris yang cocok; filter dan kata kunci tetap saat pindah halaman |
| BB-VER-03 | FR-07 | Kata kunci berisi wildcard | Cari | `%`, `_` | Diperlakukan sebagai huruf biasa (tidak menampilkan semua data) |
| BB-VER-04 | FR-07 | Filter status tidak valid | GET `/api/admin/architects?status=abc` | `abc` | 422 |
| BB-VER-05 | FR-07 | Detail arsitek | Buka detail | ID ada / tidak ada | 200 dengan riwayat keputusan / 404 |
| BB-VER-06 | FR-08 | Setujui profil pending | Klik Setujui | Profil `pending` | Status `verified`; log `approved` dengan admin & waktu; pesan "Profil {nama} disetujui dan kini tampil ke publik." |
| BB-VER-07 | FR-08 | Tolak tanpa alasan | Tolak, alasan kosong | `reason` kosong | 422 "Alasan penolakan wajib diisi."; di web modal terbuka kembali; status tidak berubah |
| BB-VER-08 | FR-08 | Tolak dengan alasan | Tolak + alasan | "Foto profil belum jelas." | Status `rejected`; log berisi alasan; alasan tampil ke arsitek |
| BB-VER-09 | FR-08 | Memutuskan profil yang bukan pending | Setujui/tolak | Profil `draft`/`verified` | 422 "Hanya profil yang menunggu verifikasi yang bisa diputuskan."; tombol tidak tampil di web |
| BB-VER-10 | FR-08, NFR-07 | Persetujuan ganda | Setujui dua kali | Profil `pending` | Hanya satu log tercatat |
| BB-VER-11 | FR-04, NFR-02 | Akses verifikasi oleh non-admin | Buka/POST endpoint admin | tanpa token; arsitek; klien | 401; 403; 403 |
| BB-USR-01 | FR-09 | Daftar pengguna per peran | Buka `/admin/pengguna`, pilih tab | Tab Arsitek | Hanya arsitek; jumlah per tab sama dengan hitungan DB |
| BB-USR-02 | FR-09 | Nonaktifkan akun | Klik Nonaktifkan → konfirmasi | Akun arsitek aktif | Status `inactive`; token API dicabut (401); sesi web keluar dengan "Akun Anda dinonaktifkan."; login ditolak |
| BB-USR-03 | FR-09 | Aktifkan kembali | Klik Aktifkan | Akun nonaktif | Status `active`; bisa login lagi |
| BB-USR-04 | FR-09 | Ubah status akun admin | PATCH status | Akun admin lain / diri sendiri | 403 "Akun admin tidak bisa diubah statusnya."; baris sendiri bertanda "Akun kamu" tanpa tombol |
| BB-USR-05 | FR-09 | Status tidak valid | PATCH status | `banned` | 422 "Status akun harus Aktif atau Nonaktif." |
| BB-USR-06 | FR-04, NFR-02 | Akses kelola pengguna oleh non-admin | Buka/PATCH | tanpa token; arsitek; klien | 401; 403; 403 |
| BB-UI-01 | FR-01, NFR-05 | Halaman masuk sesuai desain | Buka `/login` | — | Judul "Masuk ke akunmu"; tidak ada tombol akun demo |
| BB-UI-02 | FR-02 | Login gagal | Isi kata sandi salah | `salah-sekali` | Kotak peringatan "Email atau kata sandi tidak valid."; email tetap terisi |
| BB-UI-03 | FR-01 | Halaman daftar | Buka `/register`, kirim data salah | role arsitek, email tidak valid | Kartu peran Klien/Arsitek; catatan "Akun admin tidak bisa didaftarkan di sini."; peran yang dipilih tetap tercentang; "Format email tidak valid." |
| BB-UI-04 | NFR-06 | Tampilan responsif | Buka halaman di lebar 360 px | — | Tidak ada gulir horizontal; tabel tampil sebagai kartu; sidebar menjadi menu laci (uji manual) |
| BB-SEED-01 | — | Seeder data demo (tingkat Seeder) | `db:seed` dua kali | — | Profil dengan semua status, foto PNG nyata; tidak ada log/berkas ganda; isian manual tidak ditimpa |

## C. Laporan untuk kelompok

- Profil arsitek kini di `architect_profiles` (`$user->architectProfile`). Kontrak: hanya arsitek `verified` dengan akun `active` yang tampil di pencarian / boleh dipesan. Contoh query ada di `docs/PANDUAN-TIM.md` bagian 2.b.
- Middleware `active` sekarang berlaku di seluruh grup web: pengguna yang dinonaktifkan admin langsung keluar, termasuk di halaman publik.
- Halaman admin baru memakai `@extends('layouts.admin')`; komponen panel (badge, avatar, tabel responsif, modal, pagination) boleh dipakai ulang (Panduan bagian 2.f).
- View lama milik Samuel yang tidak dipakai lagi (tidak dihapus, menunggu keputusan): `resources/views/arsitek/dashboard.blade.php`, `arsitek/arsitek.blade.php`, `admin/manajemenArsitek.blade.php`, `admin/manajemenuser.blade.php`.
- `php artisan storage:link` wajib dijalankan agar foto profil tampil.
