# Ringkasan Iterasi 1 — Registrasi, Login, Logout, dan RBAC

Cakupan: FR-01 s.d. FR-04, NFR-01, NFR-02 (menyentuh NFR-05, NFR-07, NFR-08). Hasil pengujian akhir: 63 tes lulus (242 assertion).

## A. Bahan Bab 3.4 — Implementasi

### A.1 Struktur lapisan

Alur permintaan: **Form Request** (validasi) → **Controller** (tipis) → **Service** (logika bisnis) → **Model/Enum** (data) → **Resource/View** (respons).

| Lapisan | Berkas | Peran |
|---|---|---|
| Enum | `app/Enums/UserRole.php` | Peran `client`, `architect`, `admin`; `label()` Indonesia, `registrable()` (tanpa admin), `homeRoute()` (tujuan setelah login) |
| Enum | `app/Enums/UserStatus.php` | Status `active`, `inactive`; `label()` Indonesia |
| Model | `app/Models/User.php` | Cast `role`/`status` ke enum, cast `hashed` pada kata sandi, `api_token` disembunyikan, `isActive()`, `hasRole()`; `$fillable` hanya nama, email, kata sandi |
| Form Request | `app/Http/Requests/Auth/AuthFormRequest.php` | Induk bersama: normalisasi email (huruf kecil, trim), pesan dan nama atribut Bahasa Indonesia |
| Form Request | `RegisterRequest.php`, `LoginRequest.php` | Aturan validasi registrasi (kata sandi min. 8 + konfirmasi, peran hanya klien/arsitek) dan login; dipakai web dan API |
| Service | `app/Services/AuthService.php` | `register`, `attemptLogin`, `issueApiToken`, `revokeApiToken`, `findUserByApiToken` |
| Exception domain | `app/Exceptions/Auth/InvalidCredentialsException.php`, `AccountInactiveException.php` | Dilempar service; merender sendiri JSON (401/403) untuk API atau redirect dengan error untuk web |
| Controller API | `app/Http/Controllers/Api/AuthController.php` | `register` (201), `login` (200), `logout`, `me` |
| Controller Web | `app/Http/Controllers/Web/AuthController.php` | `showLogin`, `login`, `showRegister`, `register`, `logout` (POST) |
| Resource | `app/Http/Resources/UserResource.php` | Bentuk JSON akun: id, name, email, role, role_label, status (tanpa kata sandi/token) |
| Middleware | `AuthenticateWithApiToken.php` | Memvalidasi token Bearer (hash SHA-256); 401 bila tidak valid; akun nonaktif: token dicabut dan 403 |
| Middleware | `EnsureAccountIsActive.php` (alias `active`) | Web: akun nonaktif di tengah sesi di-logout dan diarahkan ke login |
| Middleware | `EnsureUserHasRole.php` (alias `role`) | `role:admin` / `role:architect,admin`; peran salah 403 |
| Konfigurasi | `bootstrap/app.php`, `config/teman_arsitek.php`, `AppServiceProvider` | Pendaftaran `routes/api.php`, alias middleware, redirect tamu/pengguna login, render exception JSON untuk `api/*`, rate limiter `login` dan `register` |
| Route | `routes/api.php`, `routes/web.php` | 5 route API (register, login, logout, me, admin/ping) dan route web login/register/logout serta area admin dan arsitek |
| Data | `database/migrations/2026_11_24_000001_normalize_user_roles_and_add_status.php` | Normalisasi peran dan kolom `status` (lihat A.4) |
| Seeder | `AdminUserSeeder.php`, `DatabaseSeeder.php` | Admin dari konfigurasi dan akun uji (lihat A.5) |

### A.2 Alur login API

1. `POST /api/login` melewati throttle `login` (5 percobaan/menit per email + IP).
2. `LoginRequest` memvalidasi dan menormalisasi email; gagal → 422.
3. `Api\AuthController::login` memanggil `AuthService::attemptLogin`.
4. Service mencari pengguna dan memeriksa `Hash::check`. Email tidak ada atau kata sandi salah melempar `InvalidCredentialsException` dengan pesan yang sama ("Email atau kata sandi tidak valid.") → 401. Status akun diperiksa **sesudah** kredensial cocok; akun nonaktif melempar `AccountInactiveException` → 403.
5. Bila berhasil, `issueApiToken` membuat token acak; yang disimpan di `users.api_token` hanya hash SHA-256. Token lama otomatis tidak berlaku (satu token per pengguna).
6. Respons 200: `{message, data: {user (UserResource), token}}`. Permintaan berikutnya memakai `Authorization: Bearer <token>` dan melewati `AuthenticateWithApiToken`, lalu `role:` bila diperlukan.
7. Logout: `POST /api/logout` memanggil `revokeApiToken`, sehingga token lama menghasilkan 401.

### A.3 Alur login web

1. `GET /login` (middleware `guest`) menampilkan `auth/login.blade.php`.
2. `POST /login` melewati throttle yang sama dan `LoginRequest`, lalu `Web\AuthController::login` memanggil `AuthService::attemptLogin` yang sama dengan API.
3. Gagal: exception domain mengembalikan redirect ke form dengan pesan error dan email lama (tanpa kata sandi).
4. Berhasil: `Auth::login`, `session()->regenerate()` (cegah session fixation), lalu `redirect()->intended(route(peran->homeRoute()))`: admin ke `admin.dashboard`, arsitek ke `architect.dashboard`, klien ke `home`.
5. Halaman terlindungi memakai `auth`, `active`, dan `role:`. Tamu dialihkan ke login; peran salah mendapat halaman 403 Bahasa Indonesia; akun yang dinonaktifkan saat masih login di-logout pada permintaan berikutnya.
6. Logout hanya via `POST /logout` (CSRF); `GET /logout` menghasilkan 405.

### A.4 Migration normalisasi

Migration lama (`0001_01_02_add_profile_fields_to_users`) tidak ditulis ulang. Migration baru berjalan sesudahnya: `up()` mengubah nilai `pelanggan` menjadi `client`, `arsitek` menjadi `architect`, nilai lain selain `admin` menjadi `client`; mengubah `role` menjadi ENUM(client, architect, admin) default `client`; menambah `status` ENUM(active, inactive) default `active`. `down()` membalik perubahan itu. Kolom profil lama (termasuk `hourly_rate`) tidak disentuh. Dibuktikan oleh `UserSchemaTest`.

### A.5 Data uji (seeder)

`AdminUserSeeder` memakai `config('teman_arsitek.admin.*')`: bila email sudah ada, akun dijadikan admin aktif tanpa mengubah kata sandi; bila belum ada, dibuat baru. Tidak membuat token. `DatabaseSeeder` memanggilnya lalu membuat `test@example.com`, `klien1..5@`, `arsitek1..5@`, `klien.nonaktif@`, `arsitek.nonaktif@` (domain `temanarsitek.test`, kata sandi `password`), idempoten per email.

### A.6 Keputusan keamanan

Kata sandi di-hash (cast `hashed`); token disimpan ter-hash; pesan login tidak membocorkan keberadaan email; peran diperiksa di server lewat middleware; `role`/`status` tidak bisa diisi dari request (mass assignment dibatasi dan `RegisterRequest` hanya menerima klien/arsitek); respons tidak memuat `password`/`api_token`.

## B. Bahan Bab 3.5 — Skenario black box

Tabel diturunkan dari tes otomatis di `tests/Feature/Api/AuthApiTest.php`, `tests/Feature/Web/WebAuthTest.php`, `tests/Feature/Auth/*`, `tests/Unit/Enums/UserRoleTest.php`.

| ID | FR/NFR | Skenario | Langkah | Data uji | Hasil yang diharapkan |
|---|---|---|---|---|---|
| BB-AUTH-01 | FR-01 | Registrasi klien via API | POST `/api/register` | Nama, email baru, kata sandi 8+ karakter + konfirmasi, role `client` | 201; berisi data akun dan token; tidak ada `password`/`api_token` di respons |
| BB-AUTH-02 | FR-01 | Registrasi arsitek via API | POST `/api/register` | role `architect` | 201; akun berperan arsitek, status aktif |
| BB-AUTH-03 | FR-01, NFR-01 | Kata sandi tersimpan ter-hash | Registrasi, lalu periksa DB | Kata sandi `password123` | Nilai di DB berbeda dari teks asli dan lolos `Hash::check` |
| BB-AUTH-04 | FR-01 | Admin tidak bisa dipilih saat registrasi | POST `/api/register` dengan role `admin` | role `admin` | 422, pesan kesalahan pada peran, akun tidak dibuat |
| BB-AUTH-05 | FR-01 | Peran tidak dikenal ditolak | Registrasi | role `superuser` | 422 |
| BB-AUTH-06 | FR-01 | Nama kosong | Registrasi | name kosong | 422, pesan "nama wajib diisi." |
| BB-AUTH-07 | FR-01 | Nama lebih dari 100 karakter | Registrasi | name 101 karakter | 422 |
| BB-AUTH-08 | FR-01 | Email tidak valid | Registrasi | email `bukan-email` | 422, "Format email tidak valid." |
| BB-AUTH-09 | FR-01 | Email sudah terdaftar | Registrasi | Email milik akun yang ada | 422 |
| BB-AUTH-10 | FR-01, NFR-01 | Kata sandi kurang dari 8 karakter | Registrasi | Kata sandi 7 karakter | 422 |
| BB-AUTH-11 | FR-01 | Konfirmasi kata sandi tidak cocok | Registrasi | Konfirmasi berbeda | 422 |
| BB-AUTH-12 | FR-01, NFR-05 | Pesan validasi berbahasa Indonesia | Kirim payload tidak valid | Payload kosong | Semua pesan error dalam Bahasa Indonesia |
| BB-AUTH-13 | FR-01 | Email dinormalisasi | Registrasi/login | Email huruf besar dengan spasi | Diperlakukan sama dengan huruf kecil; aturan unik tetap berlaku |
| BB-AUTH-14 | FR-01, NFR-02 | Field `role`/`status`/token tidak bisa disisipkan | Registrasi dengan field tambahan `status=inactive`, `api_token` | Field tambahan | Diabaikan; akun aktif, token tidak dipakai dari input |
| BB-AUTH-15 | FR-01 | Registrasi via web | Isi form `/register`, kirim | Data valid klien dan arsitek | Otomatis masuk; klien ke beranda, arsitek ke `/arsitek/dasbor` |
| BB-AUTH-16 | FR-01, NFR-05 | Halaman login/registrasi tampil Indonesia | GET `/login`, `/register` | - | 200; teks berbahasa Indonesia |
| BB-AUTH-17 | FR-02 | Login API sukses | POST `/api/login` | Email dan kata sandi benar | 200; ada token; token berfungsi pada `GET /api/me` |
| BB-AUTH-18 | FR-02 | Login gagal, kata sandi salah / email tidak terdaftar | POST `/api/login` | Dua kasus | 401 dengan pesan identik "Email atau kata sandi tidak valid." |
| BB-AUTH-19 | FR-02 | Akun nonaktif tidak bisa login | POST `/api/login` | Akun `inactive`, kata sandi benar | 403 "Akun Anda dinonaktifkan." |
| BB-AUTH-20 | FR-02 | Akun nonaktif dengan kata sandi salah | Login | Akun `inactive`, kata sandi salah | Pesan umum "Email atau kata sandi tidak valid." (status tidak bocor) |
| BB-AUTH-21 | FR-02 | Validasi login | POST `/api/login` | Email/kata sandi kosong | 422 |
| BB-AUTH-22 | FR-02 | Login baru mencabut token lama | Login dua kali | Akun sama | Token pertama 401, token kedua berfungsi |
| BB-AUTH-23 | FR-02 | Pembatasan percobaan login | 6 kali login salah | Email sama | Percobaan ke-6 mendapat 429 dengan pesan Indonesia; huruf besar/kecil email tidak menghindari batas |
| BB-AUTH-24 | FR-02 | Login web per peran | Login di `/login` | Admin, arsitek, klien | Redirect ke dasbor admin, dasbor arsitek, beranda |
| BB-AUTH-25 | FR-02 | Tujuan semula dihormati | Buka halaman terlindungi sebagai tamu, lalu login | URL `intended` | Setelah login diarahkan ke halaman tujuan semula |
| BB-AUTH-26 | FR-02 | Login web gagal | Login web | Kata sandi salah | Kembali ke form; pesan umum; email terisi ulang, kata sandi tidak |
| BB-AUTH-27 | FR-02 | Akun nonaktif di web | Login web | Akun `inactive` | Kembali ke form dengan "Akun Anda dinonaktifkan." |
| BB-AUTH-28 | FR-02 | Pembatasan percobaan login web | 6 login salah | Email sama | Pesan terlalu banyak percobaan |
| BB-AUTH-29 | FR-02, FR-04 | Pengguna login membuka halaman tamu | GET `/login`/`/register` saat login | Sesi aktif | Diarahkan ke beranda perannya |
| BB-AUTH-30 | FR-02 | Navigasi header | Buka halaman sebagai tamu dan login | - | Tamu: "Masuk"/"Daftar"; login: nama, peran, tombol "Keluar" |
| BB-AUTH-31 | FR-03 | Logout API | POST `/api/logout` dengan token | Token valid | 200; token yang sama sesudahnya 401 |
| BB-AUTH-32 | FR-03 | Logout web | POST `/logout` | Sesi aktif | Sesi berakhir; halaman terlindungi kembali meminta login |
| BB-AUTH-33 | FR-03 | `GET /logout` tidak diizinkan | GET `/logout` (web) dan `/api/logout` | - | 405 |
| BB-AUTH-34 | FR-04, NFR-02 | Tanpa token | GET `/api/me` | Tanpa header | 401 "Anda belum masuk." |
| BB-AUTH-35 | FR-04, NFR-02 | Token tidak valid | GET `/api/me` | Token acak | 401 |
| BB-AUTH-36 | FR-04, NFR-02 | Peran salah di API | GET `/api/admin/ping` | Token klien / arsitek | 403 "Anda tidak memiliki akses ke fitur ini." |
| BB-AUTH-37 | FR-04, NFR-02 | Admin mengakses route admin API | GET `/api/admin/ping` | Token admin | 200 |
| BB-AUTH-38 | FR-04, NFR-02 | Tamu ke area admin/arsitek web | GET `/admin/dashboard`, `/arsitek/dasbor` | Tanpa sesi | Redirect ke `/login` |
| BB-AUTH-39 | FR-04, NFR-02 | Admin membuka halaman admin | GET halaman admin | Sesi admin | 200 untuk dasbor, pengguna, arsitek, portofolio |
| BB-AUTH-40 | FR-04, NFR-02 | Klien/arsitek ke halaman admin | GET halaman admin | Sesi klien / arsitek | 403 (halaman Indonesia) |
| BB-AUTH-41 | FR-04, NFR-02 | Hanya arsitek ke dasbor arsitek | GET `/arsitek/dasbor` | Sesi klien, admin, arsitek | Klien dan admin 403; arsitek 200 |
| BB-AUTH-42 | FR-04, FR-02 | Akun dinonaktifkan saat sesi aktif (web) | Nonaktifkan akun, lalu buka halaman terlindungi | Sesi aktif | Logout otomatis, redirect ke login dengan pesan nonaktif |
| BB-AUTH-43 | FR-04, FR-02 | Akun dinonaktifkan saat token aktif (API) | Nonaktifkan akun, lalu GET `/api/me` | Token lama | 403 dan token dicabut |
| BB-AUTH-44 | FR-04 | Sidebar admin | Buka dasbor admin | Sesi admin | Menu aktif ditandai; menu belum tersedia berlabel "Segera hadir" dan tidak bisa diklik |
| BB-AUTH-45 | NFR-02 | Error API selalu JSON | Request tanpa header Accept ke `api/*` | Tanpa token | Respons JSON (bukan HTML/redirect) |
| BB-AUTH-46 | FR-01, NFR-01 | Akun tidak membocorkan rahasia | Registrasi/login/`me` | - | `password` dan `api_token` tidak pernah ada di respons; token di DB berbentuk hash |
| BB-AUTH-47 | FR-01 | Migration konversi peran lama | Jalankan migration pada data lama | Baris `pelanggan`, `arsitek` | Menjadi `client`, `architect`; status `active` |
| BB-AUTH-48 | FR-01 | Seeder idempoten | Jalankan seeder dua kali | - | 1 admin, 7 klien, 6 arsitek, 2 nonaktif; tanpa duplikat |
| BB-AUTH-49 | FR-04 | Seeder admin pada akun lama | Jalankan `AdminUserSeeder` | Akun klien berisi email admin | Menjadi admin aktif; kata sandi lama tetap berlaku |

Catatan: kasus yang mirip (mis. BB-AUTH-06 s.d. 11) dapat digabung menjadi satu baris bila tabel Bab 3.5 perlu lebih ringkas.

## C. Laporan untuk kelompok

- Header bersama: blok login lama diganti `@include('partials.auth-nav')`; auth web kini memakai `auth()->user()`, bukan `session('username')`.
- `GET /logout` tidak ada lagi. Pemanggil `logout.php`/GET logout di view lain (tidak diubah): `resources/views/layout/arsitek.php`, `layout/denah.php`, `layout/detail_denah.php`, `layout/detail_rumah.php`, `layout/rumah.php`, `layout/tentangkami.php`, dan `arsitek/arsitek.blade.php` (milik Samuel, diganti iterasi 2).
- Peran resmi: `client`, `architect`, `admin` (Enum `App\Enums\UserRole`); middleware `role:` siap dipakai fitur lain.
- Kolom `users.hourly_rate`, `skills`, `portfolio`, `phone`, `address`, `experience_years`, `certifications`, `bio` dari migration lama tetap ada; kolom harga dikelola fitur pencarian/pemesanan; data profil arsitek akan berada di `architect_profiles` (iterasi 2).
- Kontrak: relasi ke arsitek memakai `architect_profiles.id`.
- `docs/referensi-ui/` belum ada di repo (dibutuhkan iterasi 3).
- Sidebar admin (`partials/admin-sidebar`): menu Paket Jasa (kemungkinan Sandro), Pemesanan dan Pembayaran (Azra), Laporan (kemungkinan Azra) tampil "Segera hadir" sampai route-nya ada. Mohon pemiliknya memberi tahu nama route yang dipakai agar sidebar otomatis menautkannya. View admin mereka sendiri masih memakai sidebar lama (tautan `*.php` yang 404).
