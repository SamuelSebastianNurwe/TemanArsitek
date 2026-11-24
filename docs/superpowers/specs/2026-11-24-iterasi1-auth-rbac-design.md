# Desain Iterasi 1 — Registrasi, Login, Logout, RBAC

Tanggal: 2026-11-24 · Pemilik: Samuel Sebastian Nurwe · Cakupan: FR-01–FR-04, NFR-01, NFR-02 (+ NFR-05, NFR-07, NFR-08 yang menyentuh auth)

Acuan: `CLAUDE.md`, `docs/TA_Modul_SamuelSebastianNurwe.pdf` (Tabel 3.7, 3.8, UC-01–UC-03, Tabel 3.9 UC-02).

## 1. Maksud dan alasan

Auth adalah fondasi tiga fitur berikutnya (profil & verifikasi, portofolio, dashboard) dan fitur anggota lain (Sandro: pencarian/konsultasi; Azra: pemesanan/pembayaran). Tujuan TA no. 1: registrasi & login berbasis peran yang menyimpan kata sandi ter-hash dan menolak akses tanpa autentikasi/hak, **dibuktikan seluruh skenario uji auth & otorisasi sesuai harapan**.

Kondisi saat ini (hasil audit 2026-11-24):
- `routes/api.php` **tidak terdaftar** di `bootstrap/app.php` → semua endpoint API 404.
- Migration `0001_01_02_add_profile_fields_to_users` masih *Pending* di MySQL (kolom `role`, `api_token` belum ada). Tabel `users` berisi 7 baris.
- `AuthController` gemuk (validasi + logika + query), peran `pelanggan/arsitek/admin` sebagai string, admin bisa daftar sendiri dengan kode, min. kata sandi 6, pesan Inggris, tidak ada cek status akun, tidak ada middleware peran (403).
- Web: `/login` menunjuk view yang tidak ada (500); `/logout` GET; `/arsitek` menunjuk view yang tidak ada; header memakai `session('username')` yang tidak pernah diisi.
- Folder bukan repo git.

## 2. Tujuan, non-tujuan, anti-tujuan

**Tujuan**
- FR-01 Registrasi (web + API): nama, email unik, kata sandi (min. 8, dikonfirmasi), peran `client` / `architect`. Admin tidak bisa dipilih.
- FR-02 Login (web + API) dengan email + kata sandi; API menerbitkan token; web membuat sesi. Diarahkan sesuai peran.
- FR-03 Logout: web mengakhiri sesi (POST); API mencabut token.
- FR-04 / NFR-02: middleware `role:` → 403; tanpa autentikasi → 401 (API) / redirect ke login (web). Akun `inactive` ditolak.
- NFR-01: `Hash::make` / cast `hashed`, tidak pernah dilog/ditampilkan.
- Refactor kode auth lama ke pola CLAUDE.md (Service, Form Request, Enum, Resource, middleware).

**Non-tujuan (iterasi ini)**
- Tabel `architect_profiles` & seluruh profil arsitek (iterasi 2), portofolio (iterasi 3), data dashboard asli (iterasi 4), halaman publik FR-15 (iterasi 3, spesifikasi di `docs/ui-profil-arsitek.md`).
- Lupa kata sandi, verifikasi email, multi-perangkat token API.
- Apa pun milik Sandro/Azra (beranda, gallery, rumah, denah, desaininterior, pencarian/filter, harga, pemesanan, pembayaran, proyek berjalan).

**Anti-tujuan (gagal meski "jalan")**
- Peran dicek hanya dengan menyembunyikan tombol (harus di server).
- Pesan login yang membocorkan apakah email terdaftar.
- Mengubah/menghapus kode milik Sandro/Azra, atau membuang kolom harga (`hourly_rate`).
- Menulis ulang migration lama, `migrate:fresh`, atau mengubah `.env`.

## 3. Batasan

- Laravel 12, PHP 8.2, MySQL (dev) / SQLite in-memory (test, dari `phpunit.xml`), XAMPP Windows.
- Pakai mekanisme token yang ada (`AuthenticateWithApiToken` + kolom `users.api_token`, hash SHA-256). Sanctum terpasang tapi tidak dipakai.
- Semua teks pengguna & pesan validasi Bahasa Indonesia; nama kode Bahasa Inggris.
- `.env` tidak diubah (termasuk `APP_LOCALE=en`); pesan Indonesia didefinisikan di Form Request / pesan eksplisit, nilai konfigurasi lewat `config/`.

## 4. Pendekatan yang dipertimbangkan

### 4.1 Cara Blade mengenali pengguna
| Opsi | Ringkas | Trade-off |
|---|---|---|
| **A. Dua pintu, satu logika (DIPILIH)** | Web: guard sesi bawaan (`web`) + CSRF. API: token `AuthenticateWithApiToken`. Keduanya memanggil `AuthService`. | Paling aman & standar; middleware `role:` dipakai di dua sisi. Dua jenis tes. |
| B. Blade = kulit, semua via API JS | Token di `localStorage`. | Halaman tidak bisa dilindungi server (melanggar NFR-02), rawan XSS. |
| C. API saja dulu | Blade di iterasi lain. | UC-02 langkah 7 (redirect per peran) tidak terpenuhi. |

Dipilih Samuel: **A**.

### 4.2 Penyimpanan token API
| Opsi | Ringkas | Trade-off |
|---|---|---|
| **1. Pertahankan kolom `api_token` (DIPILIH)** | Satu token per pengguna, hash SHA-256, middleware dirapikan. | Login API baru mencabut token lama (satu perangkat). Cukup untuk FR-02/FR-03, sesuai CLAUDE.md. |
| 2. Tabel token sendiri | Multi-perangkat, masa berlaku. | Kode/tabel tambahan yang belum dibutuhkan (YAGNI). |
| 3. Sanctum | Standar, sudah terpasang. | Ganti mekanisme → perlu diskusi kelompok. |

Dipilih Samuel: **1**.

### 4.3 Perubahan skema `users`
Pembuat migration pending tidak bisa dipastikan (tidak ada git), maka sesuai keputusan Samuel: **migration lama dibiarkan apa adanya, ditambah migration baru**. Karena `php artisan migrate` menjalankan keduanya berurutan, migration baru tidak bisa menambah `role` lagi; ia **mengonversi** kolom yang dibuat migration lama.

## 5. Keputusan (oleh Samuel)

1. `users` hanya ditambah/diatur: `role` ENUM(client, architect, admin), `status` ENUM(active, inactive), `api_token`. 7 baris lama → `client`/`active`. Admin hanya lewat seeder.
2. Migration lama tidak ditulis ulang; migration baru menyusul (lihat 6.1).
3. `hourly_rate` & data harga **bukan scope Samuel** — tidak dibuang. Catatan untuk kelompok: *kolom harga dikelola fitur pencarian/pemesanan*. `architect_profiles` (iterasi 2) dirancang mudah diperluas (kolom tambahan via migration milik fitur lain, model tidak `$guarded` ketat ke kolom Samuel saja — lihat iterasi 2).
4. Arsitek yang belum terverifikasi **tetap bisa login** (untuk melengkapi profil & mengajukan verifikasi); tidak tampil ke publik sebelum `verified`.
5. **Kontrak untuk anggota lain:** relasi dari fitur lain ke arsitek memakai `architect_profiles.id` (bukan `users.id`).
6. Pembagian halaman:
   - Milik Samuel: login, registrasi, view admin `dashboard`, `manajemenArsitek`, `manajemenuser`, `portofolio`; area arsitek; halaman publik FR-15 (iterasi 3).
   - Milik Sandro: `user/home`, `gallery`, `rumah`, `denah`, `desaininterior`, pencarian/filter/urutkan, layanan & harga.
   - Milik Azra: `admin/manajemenpemesanan`, `admin/manajemenpembayaran`, proyek berjalan.
   - Bersama: header & footer.
7. Header: blok `@php $isLoggedIn…` + `@if … @endif` (Login/Logout lama) **diganti** satu baris `@include('partials.auth-nav')`. Bagian lain header tidak diubah. Perubahan dikabarkan ke Sandro & Azra.
8. Logout jadi POST. View milik teman yang memanggil GET `/logout`/`logout.php` dilaporkan, tidak diubah (daftar di §9).
9. Tujuan sesudah login: admin → `/admin/dashboard`, arsitek → area arsitek, klien → beranda (`/`, route `home`).
10. "Project" di fitur Samuel = item portofolio (karya selesai), bukan proyek berjalan dari pemesanan.

## 6. Desain

### 6.1 Data
Migration baru `2026_11_24_000001_normalize_user_roles_and_add_status.php` (berjalan setelah migration lama):
- `up()`: ubah nilai `role`: `pelanggan`→`client`, `arsitek`→`architect` (nilai lain selain `admin` → `client`); ubah `role` menjadi ENUM(client, architect, admin) default `client` (`->change()`, didukung native Laravel 12); tambah `status` ENUM(active, inactive) default `active` setelah `role`.
- `down()`: hapus `status`; kembalikan `role` ke string default `pelanggan` dan nilai `client`→`pelanggan`, `architect`→`arsitek`.
- Kolom lama (`phone`, `address`, `skills`, `portfolio`, `hourly_rate`, `experience_years`, `certifications`, `bio`) **tetap ada, tidak dipakai** fitur auth; dicatat untuk didiskusikan kelompok.
- Menjalankan `php artisan migrate` pada MySQL lokal dilakukan **setelah konfirmasi Samuel** (ini juga menjalankan migration `personal_access_tokens` yang pending; tidak berbahaya).

### 6.2 Enum (`app/Enums`)
- `UserRole`: `Client='client'`, `Architect='architect'`, `Admin='admin'`; `label()` Indonesia (Klien/Arsitek/Admin); `registrable()` → [Client, Architect]; `homeRoute()` → nama route tujuan per peran.
- `UserStatus`: `Active='active'`, `Inactive='inactive'`; `label()` (Aktif/Nonaktif).
- Model `User` meng-cast `role` & `status` ke enum; `api_token` masuk `$hidden`; `isActive()`, `hasRole(UserRole ...$roles)`. Method token (`generateApiToken`, `revokeApiToken`) dipertahankan di model atau dipindah ke `AuthService` — keputusan builder, asal satu tempat.
- `$fillable` hanya `name`, `email`, `password` (role/status diisi eksplisit oleh service, bukan mass-assignment dari request).

### 6.3 Lapisan
- **Form Request** (`app/Http/Requests/Auth`): `RegisterRequest` (name required|string|max:100, email required|email|max:150|unique, password required|string|min:8|confirmed, role required|`Rule::enum(UserRole::class)->only(registrable)`), `LoginRequest` (email, password required). `messages()` + `attributes()` Bahasa Indonesia. Dipakai bersama web & API.
- **`AuthService`** (`app/Services/AuthService.php`): `register(array): User` (hash, role, status active), `attemptLogin(email, password): User` (melempar exception domain dengan pesan umum "Email atau kata sandi tidak valid." atau "Akun Anda dinonaktifkan."; cek status **setelah** kredensial cocok), `issueApiToken(User): string`, `revokeApiToken(User)`.
- **Controller tipis**: `Api\AuthController` (register 201, login 200, logout 200, me 200) dan `Web\AuthController` (showLogin, login, showRegister, register, logout). `AuthController` lama di-refactor/diganti menjadi `Api\AuthController`.
- **API Resource**: `UserResource` → `{id, name, email, role, role_label, status}`. Format respons API seragam: sukses `{ "message": "...", "data": {...} }` (login/register menambah `token` di dalam `data`); error `{ "message": "...", "errors": {...}? }`.
- **Middleware**:
  - `AuthenticateWithApiToken` (dirapikan): 401 "Anda belum masuk." tanpa token / token tidak valid; akun `inactive` → token dicabut, 403 "Akun Anda dinonaktifkan."; set user via `Auth::setUser` (perbaiki pemeriksaan `function_exists` yang mati).
  - `EnsureAccountIsActive` (web, alias `active`): akun `inactive` → logout sesi, redirect ke login dengan pesan "Akun Anda dinonaktifkan."
  - `EnsureUserHasRole` (alias `role`, mis. `role:admin` atau `role:architect,admin`): peran tidak cocok → 403 (API: JSON "Anda tidak memiliki akses ke fitur ini."; web: halaman 403 berbahasa Indonesia).
- **`bootstrap/app.php`**: daftarkan `api: routes/api.php`; alias middleware `role`, `active`; redirect tamu ke route `login`; pengguna login yang membuka `/login`/`/register` diarahkan ke beranda perannya; rendering exception untuk `api/*` selalu JSON (401/403/404/422/429) dengan pesan Indonesia.
- **Kode status login API** *(keputusan Claude)*: validasi format gagal → 422; email/kata sandi salah → 401 "Email atau kata sandi tidak valid."; akun nonaktif → 403 "Akun Anda dinonaktifkan." (sama dengan kasus middleware); terlalu banyak percobaan → 429. Web: kembali ke form dengan pesan yang sama.
- **Rate limit login**: 5 percobaan/menit per email+IP (web & API), 429 "Terlalu banyak percobaan masuk. Coba lagi dalam :seconds detik."
- **Konfigurasi**: `config/teman_arsitek.php` (admin seeder email/password dari env `ADMIN_EMAIL`/`ADMIN_PASSWORD`, batas percobaan login). `env()` tidak dipanggil di luar `config/`. `ADMIN_REGISTRATION_CODE` tidak dipakai lagi (nilai `.env` dibiarkan).

### 6.4 Route

API (`routes/api.php`, prefix `/api`):
| Method | URI | Middleware | Ket. |
|---|---|---|---|
| POST | /api/register | throttle | 201 + token |
| POST | /api/login | throttle:login | 200 + token |
| POST | /api/logout | auth token | cabut token |
| GET | /api/me | auth token | profil akun |
| GET | /api/admin/ping *(opsional, khusus uji RBAC)* | auth token, role:admin | builder boleh ganti dengan endpoint admin nyata iterasi 2 |

Web (`routes/web.php`, hanya route milik Samuel yang diubah/ditambah):
| Method | URI | Nama | Middleware |
|---|---|---|---|
| GET/POST | /login | login / login.store | guest |
| GET/POST | /register | register / register.store | guest |
| POST | /logout | logout | auth |
| GET | /admin/dashboard | admin.dashboard | auth, active, role:admin → view statis `admin.dashboard` |
| GET | /admin/arsitek, /admin/pengguna, /admin/portofolio | admin.* | sama → view statis yang ada |
| GET | /arsitek/dasbor | architect.dashboard | auth, active, role:architect → view placeholder baru |

- Route lama `GET /arsitek` (menunjuk view tidak ada) dihapus; `/arsitek` dan `/arsitek/{id}` (angka) dicadangkan untuk halaman publik iterasi 3.
- Route milik Sandro (home, gallery, rumah, denah, desaininterior, tentangkami) tidak diubah.
- Sesudah login: `redirect()->intended(route(role->homeRoute()))`.

### 6.5 Tampilan
- `resources/views/auth/login.blade.php`, `auth/register.blade.php` memakai `layouts.app` (header & footer bersama). Register: pilihan peran berupa dua pilihan jelas (Klien / Arsitek) dengan penjelasan singkat. Error ditampilkan per field + pesan umum di atas form; `old()` dipertahankan kecuali kata sandi.
- Komponen ulang: `components/form/input`, `components/form/error`, `components/alert`, `components/button` (aksen hijau). Responsif ≥ 360 px.
- `resources/views/partials/auth-nav.blade.php`: tamu → "Masuk" & "Daftar"; login → nama + label peran + tombol "Keluar" (form POST + `@csrf`), plus tautan "Dasbor" untuk admin/arsitek.
- `components/header.blade.php`: hanya blok login lama diganti `@include('partials.auth-nav')`.
- `resources/views/arsitek/dashboard.blade.php` (baru, placeholder): sambutan + status verifikasi "segera tersedia di iterasi 2". `arsitek/arsitek.blade.php` lama dibiarkan (tidak dihapus) — diganti di iterasi 2.
- View admin milik Samuel (`dashboard`, `manajemenArsitek`, `manajemenuser`, `portofolio`): isi konten tidak diubah; **sidebar** di keempatnya diganti satu partial `resources/views/partials/admin-sidebar.blade.php` (keputusan Samuel):
  - Dashboard, Manajemen User, Manajemen Arsitek, Portofolio → route bernama (`admin.dashboard`, `admin.users`, `admin.architects`, `admin.portfolios`); menu aktif ditandai sesuai route saat ini (`request()->routeIs(...)`).
  - Paket Jasa, Pemesanan, Pembayaran, Laporan → item nonaktif berlabel "Segera hadir" (tidak bisa diklik, `aria-disabled`), **kecuali** route-nya sudah ada dan berfungsi — maka diarahkan ke route itu (dicek dengan `Route::has(...)` pada nama route yang disepakati kelompok). Per 2026-11-24 belum ada satu pun route tersebut.
  - "Logout" `href="#"` diganti form POST "Keluar" + `@csrf`.
  - View admin milik Sandro/Azra (`paketjasa`, `laporan`, `manajemenpemesanan`, `manajemenpembayaran`) tidak disentuh.
- Halaman 403 `resources/views/errors/403.blade.php` Bahasa Indonesia.

### 6.6 Data uji
- `UserFactory`: default `role=client`, `status=active`; state `client()`, `architect()`, `admin()`, `inactive()`.
- `AdminUserSeeder` memakai `config('teman_arsitek.admin.*')`, tidak lagi membuat token. *(Keputusan Claude)* Di MySQL lokal sudah ada baris dengan email admin seeder lama; migration akan menjadikannya `client`. Maka seeder: jika email sudah ada → set `role=admin`, `status=active`, **kata sandi tidak diubah**; jika belum ada → buat baru dengan kata sandi dari config.
- `DatabaseSeeder`: 1 admin, 5 klien, 5 arsitek, 1 klien nonaktif, 1 arsitek nonaktif (idempoten berdasarkan email). Akun `test@example.com` lama tetap dibuat sebagai klien.

### 6.7 Pengujian (Feature, `tests/Feature/Auth/...`)
API & web, minimal:
- Registrasi sukses klien & arsitek (201 / redirect ke beranda peran); kata sandi tersimpan ter-hash (≠ teks asli, `Hash::check` benar).
- Registrasi gagal 422: field kosong, email tidak valid, email sudah terdaftar, kata sandi < 8, konfirmasi tidak cocok, `role=admin`, `role` tidak dikenal; pesan berbahasa Indonesia.
- Login sukses tiap peran; token valid di `/api/me`; redirect web sesuai peran; `intended` dihormati.
- Login gagal: email tidak terdaftar & kata sandi salah → **pesan identik**; akun nonaktif → "Akun Anda dinonaktifkan."; 429 setelah 5 percobaan.
- Logout: token lama → 401 setelah logout; sesi web berakhir; GET `/logout` → 405.
- RBAC: tanpa token → 401; token tidak valid → 401; klien/arsitek ke route admin → 403; tamu ke `/admin/dashboard` → redirect login; klien ke `/arsitek/dasbor` → 403.
- Akun dinonaktifkan saat masih login: permintaan berikutnya ditolak (API 403 + token dicabut; web logout + pesan).
- Respons tidak pernah memuat `password` / `api_token`.
- Migration konversi: baris `pelanggan`/`arsitek` lama menjadi `client`/`architect`.

`php artisan test` harus lulus dan `./vendor/bin/pint` dijalankan sebelum dinyatakan selesai.

### 6.8 Postman
`docs/TemanArsitek.postman_collection.json` diperbarui: hapus "Register Admin", ganti peran ke `client`/`architect`, hapus field arsitek lama dari body, tambah Login (simpan token ke variabel koleksi lewat test script), Me, Logout, contoh 401/403/422.

## 7. Langkah kerja & commit
0. **Butuh izin Samuel:** `git init` (atau beri tahu jika ada repo kelompok) sebelum coding, agar commit per langkah bisa dilakukan.
1. Commit kecil per langkah, mis. `feat(auth): tambah enum peran dan status`, `refactor(auth): pindahkan logika login ke AuthService`, `test(auth): skenario RBAC 401/403`.
2. Di akhir iterasi: ringkasan untuk Bab 3.4 dan daftar skenario black box untuk Bab 3.5.

## 8. Yang diserahkan ke builder
- Nama berkas/kelas pembantu (exception domain, komponen Blade), urutan commit.
- Detail tampilan form selama memenuhi §6.5 dan NFR-05/06.
- Apakah endpoint `/api/admin/ping` dibuat atau RBAC API diuji lewat route uji di test.
- Letak method token (model vs service), asal tidak terduplikasi.

## 9. Laporan untuk kelompok (bukan untuk diubah Samuel)
- Header bersama: blok login lama diganti `@include('partials.auth-nav')`; auth web kini memakai `auth()->user()`, bukan `session('username')`.
- `GET /logout` tidak ada lagi. Pemanggil `logout.php`/GET logout di view lain (tidak diubah): `resources/views/layout/arsitek.php`, `layout/denah.php`, `layout/detail_denah.php`, `layout/detail_rumah.php`, `layout/rumah.php`, `layout/tentangkami.php`, dan `arsitek/arsitek.blade.php` (milik Samuel, diganti iterasi 2).
- Peran resmi: `client`, `architect`, `admin` (Enum `App\Enums\UserRole`); middleware `role:` siap dipakai fitur lain.
- Kolom `users.hourly_rate`, `skills`, `portfolio`, `phone`, `address`, `experience_years`, `certifications`, `bio` dari migration lama tetap ada; **kolom harga dikelola fitur pencarian/pemesanan**; data profil arsitek akan berada di `architect_profiles` (iterasi 2).
- **Kontrak:** relasi ke arsitek memakai `architect_profiles.id`.
- `docs/referensi-ui/` belum ada di repo (dibutuhkan iterasi 3).
- Sidebar admin (`partials/admin-sidebar`): menu Paket Jasa (kemungkinan Sandro), Pemesanan & Pembayaran (Azra), Laporan (kemungkinan Azra) tampil "Segera hadir" sampai route-nya ada. Mohon pemiliknya memberi tahu nama route yang dipakai agar sidebar otomatis menautkannya. View admin mereka sendiri masih memakai sidebar lama (tautan `*.php` yang 404).
