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

Tabel diturunkan dari isi tes otomatis di `tests/Feature/Api/AuthApiTest.php`, `tests/Feature/Web/WebAuthTest.php`, `tests/Feature/Auth/*`, `tests/Unit/Enums/UserRoleTest.php`. Kolom "Tingkat uji" menyatakan tingkat tempat hasil diperiksa: **HTTP** (permintaan penuh ke route, lewat middleware, controller, dan service), **Form Request** (aturan validasi dijalankan langsung tanpa HTTP), **Service** (`AuthService` / exception dipanggil langsung), **Model/Skema** (model atau migration), **Unit** (enum tanpa framework).

| ID | FR/NFR | Tingkat uji | Skenario | Langkah | Data uji | Hasil yang diharapkan |
|---|---|---|---|---|---|---|
| BB-AUTH-01 | FR-01, NFR-01 | HTTP | Registrasi klien via API | POST `/api/register` | Nama `Budi`, email baru, kata sandi `rahasia123` + konfirmasi, role `client` | 201; pesan "Registrasi berhasil."; `data.user.role` = `client`; ada `data.token`; tidak ada `password` maupun `api_token` di `data.user` |
| BB-AUTH-02 | FR-01 | HTTP | Registrasi arsitek via API | POST `/api/register` | role `architect` | 201; `data.user.role` = `architect` |
| BB-AUTH-03 | FR-01, NFR-01 | Service | Kata sandi tersimpan ter-hash, peran dan status terisi | `AuthService::register` dengan data arsitek | Kata sandi `rahasia123` | Nilai mentah di DB berbeda dari teks asli dan lolos `Hash::check`; role `architect`; status `active` |
| BB-AUTH-04 | FR-01 | HTTP | Admin tidak bisa dipilih saat registrasi API | POST `/api/register` | role `admin` | 422 dengan galat validasi pada `role`; tidak ada akun admin di DB |
| BB-AUTH-05 | FR-01 | Form Request | Peran tidak dikenal ditolak | Jalankan aturan `RegisterRequest` | role `pelanggan` | Validasi gagal dengan galat pada `role` |
| BB-AUTH-06 | FR-01 | Form Request | Nama kosong | Jalankan aturan `RegisterRequest` | name kosong | Validasi gagal dengan galat pada `name` |
| BB-AUTH-07 | FR-01 | Form Request | Nama 101 karakter | Jalankan aturan `RegisterRequest` | name 101 karakter | Validasi gagal dengan galat pada `name` |
| BB-AUTH-08 | FR-01 | Form Request | Email tidak valid | Jalankan aturan `RegisterRequest` | email `bukan-email` | Validasi gagal dengan galat pada `email` |
| BB-AUTH-09 | FR-01 | Form Request | Email sudah terdaftar | Jalankan aturan `RegisterRequest` | email milik akun yang ada | Validasi gagal dengan galat pada `email` |
| BB-AUTH-10 | FR-01, NFR-01 | Form Request | Kata sandi 7 karakter | Jalankan aturan `RegisterRequest` | `pendek7` + konfirmasi sama | Validasi gagal dengan galat pada `password` |
| BB-AUTH-11 | FR-01 | Form Request | Konfirmasi kata sandi tidak cocok | Jalankan aturan `RegisterRequest` | konfirmasi `lain12345` | Validasi gagal dengan galat pada `password` |
| BB-AUTH-12 | FR-01, NFR-05 | Form Request | Pesan validasi berbahasa Indonesia | Jalankan aturan `RegisterRequest` pada tiga data tidak valid | (a) kata sandi `pendek7`; (b) role `admin`; (c) name kosong | (a) "Kata sandi minimal 8 karakter."; (b) "Peran harus Klien atau Arsitek."; (c) "nama wajib diisi." |
| BB-AUTH-13 | FR-01, FR-02 | Form Request + Service | Email dinormalisasi | Resolusi `RegisterRequest` lalu `AuthService::register`; resolusi `LoginRequest` lalu `attemptLogin` | Email ` Budi@Mail.COM ` (register) dan ` BUDI@mail.com ` (login) | Email tersimpan `budi@mail.com`; hasil validasi login `budi@mail.com`; login berhasil mengembalikan pengguna yang sama |
| BB-AUTH-14 | FR-01, NFR-02 | Form Request + Service | Field `status` dan `api_token` pada input registrasi diabaikan | Resolusi `RegisterRequest` lalu `AuthService::register` | Payload valid ditambah `status=inactive`, `api_token=abc` | Akun tersimpan aktif (`isActive()` benar) dan `api_token` null |
| BB-AUTH-15 | FR-01 | HTTP | Registrasi web arsitek lalu penolakan admin | POST `/register` (arsitek), POST `/logout`, POST `/register` dengan role `admin` | Data valid role `architect`; lalu email lain dengan role `admin` | Arsitek: redirect ke `architect.dashboard`, pesan sesi "Registrasi berhasil. Selamat datang!", terautentikasi. Admin: galat sesi pada `role` dan tetap tamu |
| BB-AUTH-16 | FR-01, FR-02, NFR-05 | HTTP | Halaman login dan registrasi tampil | GET `/login`, GET `/register` | - | `/login` 200 memuat "Masuk" dan "Belum punya akun?"; `/register` 200 memuat "Daftar Akun", "Klien", "Arsitek", dan tidak memuat "Admin" |
| BB-AUTH-17 | FR-02 | HTTP | Login API sukses | POST `/api/login`, lalu GET `/api/me` dengan token | Email dan kata sandi benar | Login 200, pesan "Berhasil masuk."; `/api/me` 200, pesan "OK", email sesuai |
| BB-AUTH-18 | FR-02 | HTTP | Pesan login gagal identik (API) | POST `/api/login` dua kali | Kata sandi salah; email tidak terdaftar | Keduanya 401 dengan pesan identik "Email atau kata sandi tidak valid." |
| BB-AUTH-19 | FR-02 | Service | Pesan login gagal identik (service) | `AuthService::attemptLogin` dua kali | Email tidak ada; kata sandi salah | Keduanya melempar `InvalidCredentialsException` dengan pesan identik "Email atau kata sandi tidak valid." |
| BB-AUTH-20 | FR-02 | Service | Akun nonaktif dengan kata sandi salah | `AuthService::attemptLogin` | Akun `inactive`, kata sandi salah | Melempar `InvalidCredentialsException` (bukan `AccountInactiveException`), sehingga status akun tidak terungkap |
| BB-AUTH-21 | FR-02 | Service | Akun nonaktif dengan kata sandi benar | `AuthService::attemptLogin` | Akun `inactive`, kata sandi benar | Melempar `AccountInactiveException` berpesan "Akun Anda dinonaktifkan." |
| BB-AUTH-22 | FR-02 | HTTP | Akun nonaktif tidak bisa login (API) | POST `/api/login` | Akun `inactive`, kata sandi benar | 403, pesan "Akun Anda dinonaktifkan." |
| BB-AUTH-23 | FR-02 | Service | Login sukses (service) | `AuthService::attemptLogin` | Kredensial benar | Mengembalikan pengguna yang sama |
| BB-AUTH-24 | FR-02 | HTTP | Validasi login API | POST `/api/login` | email kosong | 422 dengan galat validasi pada `email` |
| BB-AUTH-25 | FR-02, NFR-01 | Service | Token disimpan ter-hash dan dapat dicabut | `issueApiToken`, `findUserByApiToken`, `revokeApiToken` | Akun aktif | Token panjang 80 karakter; DB menyimpan SHA-256 token; token menemukan pengguna; setelah dicabut tidak menemukan siapa pun |
| BB-AUTH-26 | FR-02 | Service | Token tidak dikenal | `findUserByApiToken` | `tidak-ada` | Mengembalikan null |
| BB-AUTH-27 | FR-02 | HTTP | Login baru mencabut token lama | Login dua kali, lalu GET `/api/me` dengan token pertama | Akun sama | 401 untuk token pertama |
| BB-AUTH-28 | FR-02 | HTTP | Pembatasan percobaan login API | 5 login salah lalu percobaan ke-6 | Email sama | 5 percobaan pertama 401; ke-6 429 dengan pesan diawali "Terlalu banyak percobaan masuk." |
| BB-AUTH-29 | FR-02 | HTTP | Huruf besar/kecil email tidak menghindari batas | 5 login salah `Budi@x.test`, lalu `budi@x.test` | Email beda kapitalisasi | Percobaan berikutnya 429 |
| BB-AUTH-30 | FR-02 | HTTP | Login web mengarahkan sesuai peran | POST `/login` untuk tiap peran | Klien, arsitek, admin; kata sandi benar | Redirect ke `home`, `architect.dashboard`, `admin.dashboard`; terautentikasi sebagai pengguna itu |
| BB-AUTH-31 | FR-02 | HTTP | Tujuan semula dihormati | GET `/admin/dashboard` sebagai tamu, lalu POST `/login` sebagai admin | Akun admin | Tamu dialihkan ke `login`; setelah login redirect ke `/admin/dashboard` |
| BB-AUTH-32 | FR-02 | HTTP | Login web gagal | POST `/login` dari `/login` | Kata sandi salah | Redirect ke `/login`; galat `email` "Email atau kata sandi tidak valid."; email lama terisi; kata sandi tidak ada di input lama |
| BB-AUTH-33 | FR-02 | HTTP | Akun nonaktif di web | POST `/login` | Akun `inactive`, kata sandi benar | Galat sesi `email` "Akun Anda dinonaktifkan."; tetap tamu |
| BB-AUTH-34 | FR-02 | HTTP | Pembatasan percobaan login web | 5 login salah lalu percobaan ke-6 | Email sama | Redirect ke `/login` dengan galat `email` diawali "Terlalu banyak percobaan masuk." |
| BB-AUTH-35 | FR-02, FR-04 | HTTP | Pengguna login membuka halaman tamu | GET `/login` dan `/register` | Sesi arsitek | Redirect ke `architect.dashboard` |
| BB-AUTH-36 | FR-02 | HTTP | Navigasi header | GET `tentangkami` sebagai tamu, lalu sebagai pengguna login | Pengguna `Budi Santoso` | Tamu: tampil "Masuk" dan "Daftar". Login: tampil nama, "Keluar", dan tautan login (`login"`) tidak ada |
| BB-AUTH-37 | FR-03 | HTTP | Logout API | POST `/api/logout`, lalu GET `/api/me` dengan token sama | Token valid | Logout 200, pesan "Berhasil keluar."; `/api/me` 401 |
| BB-AUTH-38 | FR-03 | HTTP | Logout web | POST `/logout` | Sesi aktif | Redirect ke `home`; menjadi tamu |
| BB-AUTH-39 | FR-03 | HTTP | `GET /logout` web tidak diizinkan | GET `/logout` | - | 405 |
| BB-AUTH-40 | FR-03 | HTTP | `GET /api/logout` tidak diizinkan | GET `/api/logout` | - | 405 |
| BB-AUTH-41 | FR-04, NFR-02 | HTTP | Tanpa token atau token tidak valid | GET `/api/me` | Tanpa token; token `token-ngawur` | Keduanya 401, pesan "Anda belum masuk." |
| BB-AUTH-42 | FR-04, NFR-02 | HTTP | RBAC route admin API | GET `/api/admin/ping` | Tanpa token; token klien; token admin | 401; 403 dengan pesan "Anda tidak memiliki akses ke fitur ini."; 200 dengan pesan "OK" |
| BB-AUTH-43 | FR-04, NFR-02 | HTTP | Tamu ke area admin dan arsitek | GET `/admin/dashboard`, `/arsitek/dasbor` | Tanpa sesi | Redirect ke `login` |
| BB-AUTH-44 | FR-04, NFR-02 | HTTP | Admin membuka halaman admin | GET `/admin/dashboard`, `/admin/pengguna`, `/admin/arsitek`, `/admin/portofolio` | Sesi admin | Semua 200 |
| BB-AUTH-45 | FR-04, NFR-02 | HTTP | Klien dan arsitek ke halaman admin | GET empat halaman admin | Sesi klien; sesi arsitek | Semua 403 dan halaman memuat "Akses ditolak" |
| BB-AUTH-46 | FR-04, NFR-02 | HTTP | Hanya arsitek ke dasbor arsitek | GET `/arsitek/dasbor` | Sesi arsitek, klien, admin | Arsitek 200 dan memuat namanya; klien 403; admin 403 |
| BB-AUTH-47 | FR-04, FR-02 | HTTP | Akun dinonaktifkan saat sesi web aktif | GET `/admin/dashboard` sebagai admin `inactive` | Sesi admin nonaktif | Redirect ke `login` dengan galat "Akun Anda dinonaktifkan."; menjadi tamu |
| BB-AUTH-48 | FR-04, FR-02 | HTTP | Akun dinonaktifkan saat token API aktif | Nonaktifkan akun, GET `/api/me`; aktifkan lagi, GET `/api/me` | Token lama | Pertama 403 "Akun Anda dinonaktifkan."; kedua 401 (token sudah dicabut) |
| BB-AUTH-49 | NFR-02 | HTTP | Galat API selalu JSON | POST `/api/register` kosong, GET `/api/me`, GET `/api/tidak-ada` tanpa header Accept | - | 422, 401 ("Anda belum masuk."), 404 ("Data tidak ditemukan."); semuanya `application/json` |
| BB-AUTH-50 | FR-02, NFR-05 | Service | Galat domain dirender sesuai kanal | Render kedua exception untuk request API; render `InvalidCredentialsException` untuk request web | Request `/api/login`; request `/login` dengan email `a@x.test` | API: `InvalidCredentialsException` 401 dan `AccountInactiveException` 403, masing-masing dengan pesan Indonesia. Web: `InvalidCredentialsException` dialihkan dengan galat `email` "Email atau kata sandi tidak valid." (kasus akun nonaktif di web diuji di tingkat HTTP pada BB-AUTH-33) |
| BB-AUTH-51 | FR-04 | HTTP | Sidebar admin | GET `/admin/arsitek` sebagai admin | Sesi admin | Memuat URL `admin.architects`, teks "Segera hadir", dan "Keluar"; tidak memuat `pemesanan.php` |
| BB-AUTH-52 | FR-01 | Model/Skema | Migration konversi peran lama | `down()`, isi 3 baris (`pelanggan`, `arsitek`, `admin`), `up()` | 3 baris lama | Peran menjadi `client`, `architect`, `admin`; ketiganya berstatus `active` |
| BB-AUTH-53 | FR-04, NFR-01 | Model/Skema | Cast model dan kolom tersembunyi | Buat akun arsitek lalu periksa | Akun arsitek | `role` = enum Architect; `isActive()` benar; `hasRole(Architect, Admin)` benar; `toArray()` tanpa `password` dan `api_token` |
| BB-AUTH-54 | FR-01 | Unit | Peran yang bisa didaftarkan | `UserRole::registrable()` | - | Hanya Client dan Architect (tanpa Admin) |
| BB-AUTH-55 | FR-02 | Unit | Tujuan beranda per peran | `UserRole::homeRoute()` | Tiga peran | `home`, `architect.dashboard`, `admin.dashboard` |
| BB-AUTH-56 | FR-01 | Model/Skema | Seeder idempoten | Jalankan `DatabaseSeeder` dua kali | - | 1 admin, 7 klien, 6 arsitek, 2 akun nonaktif; kata sandi `klien1@temanarsitek.test` = `password` |
| BB-AUTH-57 | FR-04 | Model/Skema | Seeder admin pada akun lama | Jalankan `AdminUserSeeder` | Akun klien berisi email admin konfigurasi, kata sandi `lama12345` | Menjadi admin aktif; kata sandi `lama12345` tetap berlaku; jumlah pengguna tetap 1 |
| BB-AUTH-58 | FR-01 | Form Request | Email unik berlaku setelah normalisasi | Buat akun `budi@mail.com`, lalu resolusi `RegisterRequest` | Email ` Budi@Mail.COM ` | Melempar `ValidationException` (email dianggap sudah terdaftar) |

Catatan: kasus Form Request yang mirip (BB-AUTH-05 s.d. 11) dapat digabung menjadi satu baris bila tabel Bab 3.5 perlu lebih ringkas. Tingkat "HTTP" untuk validasi registrasi hanya dibuktikan untuk kasus role `admin` (BB-AUTH-04) dan login email kosong (BB-AUTH-24); kasus lain diuji di tingkat Form Request.

## C. Laporan untuk kelompok

- Header bersama: blok login lama diganti `@include('partials.auth-nav')`; auth web kini memakai `auth()->user()`, bukan `session('username')`.
- `GET /logout` tidak ada lagi. Pemanggil `logout.php`/GET logout di view lain (tidak diubah): `resources/views/layout/arsitek.php`, `layout/denah.php`, `layout/detail_denah.php`, `layout/detail_rumah.php`, `layout/rumah.php`, `layout/tentangkami.php`, dan `arsitek/arsitek.blade.php` (milik Samuel, diganti iterasi 2).
- Peran resmi: `client`, `architect`, `admin` (Enum `App\Enums\UserRole`); middleware `role:` siap dipakai fitur lain.
- Kolom `users.hourly_rate`, `skills`, `portfolio`, `phone`, `address`, `experience_years`, `certifications`, `bio` dari migration lama tetap ada; kolom harga dikelola fitur pencarian/pemesanan; data profil arsitek akan berada di `architect_profiles` (iterasi 2).
- Kontrak: relasi ke arsitek memakai `architect_profiles.id`.
- `docs/referensi-ui/` belum ada di repo (dibutuhkan iterasi 3).
- Sidebar admin (`partials/admin-sidebar`): menu Paket Jasa (kemungkinan Sandro), Pemesanan dan Pembayaran (Azra), Laporan (kemungkinan Azra) tampil "Segera hadir" sampai route-nya ada. Mohon pemiliknya memberi tahu nama route yang dipakai agar sidebar otomatis menautkannya. View admin mereka sendiri masih memakai sidebar lama (tautan `*.php` yang 404).
