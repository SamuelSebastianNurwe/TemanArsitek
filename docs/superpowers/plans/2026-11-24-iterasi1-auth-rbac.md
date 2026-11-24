# Iterasi 1 — Registrasi, Login, Logout, RBAC Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Registrasi, login, logout berbasis peran (client/architect/admin) untuk web (sesi) dan API (token), dengan middleware peran 401/403 dan refactor kode auth lama ke pola CLAUDE.md.

**Architecture:** Dua pintu satu logika: `Web\AuthController` (guard sesi `web`) dan `Api\AuthController` (token `AuthenticateWithApiToken`) sama-sama tipis dan memanggil `App\Services\AuthService`. Validasi di Form Request bersama, peran/status sebagai backed Enum, respons API lewat `UserResource`. Skema `users` dinormalisasi lewat migration baru yang mengonversi kolom buatan migration lama.

**Tech Stack:** Laravel 12.41, PHP 8.2, MySQL (dev) / SQLite 3.39 in-memory (test), PHPUnit 11, Blade, Pint.

**Spec:** `docs/superpowers/specs/2026-11-24-iterasi1-auth-rbac-design.md` (baca dulu; §-referensi di bawah menunjuk ke sana). Aturan proyek: `CLAUDE.md`.

## Global Constraints

- Jangan ubah `.env`, jangan `migrate:fresh`, jangan tulis ulang `database/migrations/0001_01_02_add_profile_fields_to_users.php`.
- Jangan sentuh view/route milik Sandro/Azra: `user/*`, `layout/*`, `admin/paketjasa`, `admin/laporan`, `admin/manajemenpemesanan`, `admin/manajemenpembayaran`, route `home/gallery/rumah/denah/desaininterior/tentangkami`. Header bersama: hanya blok login lama yang diganti.
- `env()` hanya di `config/`. Tanpa string peran/status literal di luar `app/Enums` (kecuali migration & test).
- Teks pengguna & pesan Bahasa Indonesia; nama kode Bahasa Inggris. Pesan baku (salin persis):
  - `Email atau kata sandi tidak valid.` · `Akun Anda dinonaktifkan.` · `Anda belum masuk.` · `Anda tidak memiliki akses ke fitur ini.` · `Terlalu banyak percobaan masuk. Coba lagi dalam :seconds detik.` · `Data tidak ditemukan.`
- Kata sandi min. 8 + `confirmed`; name max 100; email max 150.
- Kode status API: 200, 201, 401, 403, 404, 405, 422, 429. Format sukses `{ "message", "data" }`, error `{ "message", "errors"? }`.
- Semua respons `api/*` JSON, apa pun header `Accept`-nya.
- Login: 5 percobaan/menit per (email lowercase + IP); registrasi: 10/menit per IP — nilai dari `config/teman_arsitek.php`.
- Commit per task: `type(scope): deskripsi Indonesia` + baris `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Akhir pekerjaan: `./vendor/bin/pint --dirty` (hanya berkas yang diubah) dan `php artisan test` lulus, output ditunjukkan.

## Review Focus

1. Request API tanpa header `Accept: application/json` (default Postman/curl) ke endpoint mana pun → tetap JSON (422/401/403), tidak pernah 302 ke halaman login. *Test: Task 3 `test_api_errors_are_json_without_accept_header`.*
2. Email dengan huruf besar/spasi (`" Budi@Mail.com "`) → dinormalisasi (trim + lowercase) sebelum validasi: registrasi ganda ditolak, login berhasil. *Test: Task 2 `test_email_is_normalized_for_register_and_login`.*
3. Field tambahan di body registrasi (`status=inactive`, `api_token`, `role=admin`) → tidak pernah tersimpan; akun baru selalu `active`, peran hanya client/architect. *Test: Task 2 `test_register_ignores_status_and_token_fields`.*
4. Pengguna yang sudah login membuka `/login` atau `/register` → diarahkan ke beranda perannya, bukan melihat form. *Test: Task 5 `test_authenticated_user_is_redirected_away_from_guest_pages`.*
5. Batas percobaan login tidak bisa diakali dengan mengubah huruf besar email. *Test: Task 3 `test_login_throttle_key_ignores_email_case`.*

---

## File Structure

| Berkas | Tanggung jawab |
|---|---|
| `app/Enums/UserRole.php`, `app/Enums/UserStatus.php` | Nilai peran/status, label Indonesia, peran yang boleh daftar, route beranda per peran |
| `database/migrations/2026_11_24_000001_normalize_user_roles_and_add_status.php` | Konversi `role` → enum, tambah `status` |
| `app/Models/User.php` | Cast enum, `$fillable`/`$hidden`, helper peran/status (token dipindah ke service) |
| `database/factories/UserFactory.php` | State `client/architect/admin/inactive` |
| `config/teman_arsitek.php` | Batas percobaan, kredensial admin seeder |
| `app/Http/Requests/Auth/RegisterRequest.php`, `LoginRequest.php` | Validasi + normalisasi email + pesan Indonesia |
| `app/Exceptions/Auth/InvalidCredentialsException.php`, `AccountInactiveException.php` | Kegagalan login domain; me-render dirinya (JSON / redirect back) |
| `app/Services/AuthService.php` | Register, verifikasi login, terbit/cabut/cari token |
| `app/Http/Resources/UserResource.php` | Bentuk JSON pengguna |
| `app/Http/Controllers/Api/AuthController.php` | (pindahan `AuthController` lama) endpoint API tipis |
| `app/Http/Middleware/AuthenticateWithApiToken.php` | 401/403 token, set user |
| `app/Http/Middleware/EnsureUserHasRole.php` (`role`), `EnsureAccountIsActive.php` (`active`) | RBAC & akun nonaktif (web) |
| `bootstrap/app.php`, `app/Providers/AppServiceProvider.php` | Daftar API route, alias middleware, render exception JSON, rate limiter |
| `routes/api.php`, `routes/web.php` | Route (hanya bagian Samuel) |
| `app/Http/Controllers/Web/AuthController.php` | Form login/registrasi/logout web |
| `resources/views/auth/login.blade.php`, `auth/register.blade.php` | Halaman auth |
| `resources/views/components/form/input.blade.php`, `form/error.blade.php`, `alert.blade.php`, `button.blade.php` | Komponen form beraksen hijau |
| `resources/views/partials/auth-nav.blade.php` | Navigasi Masuk/Daftar/Keluar di header |
| `resources/views/partials/admin-sidebar.blade.php` | Sidebar admin bersama 4 view Samuel |
| `resources/views/arsitek/dashboard.blade.php` | Placeholder area arsitek |
| `resources/views/errors/403.blade.php` | Halaman 403 Indonesia |
| `public/style/auth.css` | Gaya halaman auth & komponen (responsif 360 px) |
| `database/seeders/AdminUserSeeder.php`, `DatabaseSeeder.php` | Data dummy |
| `docs/TemanArsitek.postman_collection.json` | Koleksi API |
| `docs/laporan/iterasi-1-ringkasan.md` | Bahan Bab 3.4 & 3.5 |

---

### Task 1: Enum peran/status, migration normalisasi, model & factory

**Files:**
- Create: `app/Enums/UserRole.php`, `app/Enums/UserStatus.php`, `database/migrations/2026_11_24_000001_normalize_user_roles_and_add_status.php`
- Modify: `app/Models/User.php`, `database/factories/UserFactory.php`
- Test: `tests/Feature/Auth/UserSchemaTest.php`, `tests/Unit/Enums/UserRoleTest.php`

**Interfaces:**
- Produces:
  - `enum UserRole: string { Client='client'; Architect='architect'; Admin='admin' }` with `label(): string` (Klien/Arsitek/Admin), `static registrable(): array` (`[self::Client, self::Architect]`), `homeRoute(): string` (`Client→'home'`, `Architect→'architect.dashboard'`, `Admin→'admin.dashboard'`).
  - `enum UserStatus: string { Active='active'; Inactive='inactive' }` with `label(): string` (Aktif/Nonaktif).
  - `User`: casts `role => UserRole::class`, `status => UserStatus::class`, `password => 'hashed'`; `$fillable = ['name','email','password']`; `$hidden = ['password','remember_token','api_token']`; `isActive(): bool`; `hasRole(UserRole ...$roles): bool`. `generateApiToken()`/`revokeApiToken()` **dihapus** dari model (pindah ke `AuthService`, Task 2) — jangan biarkan dua tempat.
  - `UserFactory` default `role=client`, `status=active`; states `client()`, `architect()`, `admin()`, `inactive()`.

- [ ] **Step 1: Write failing tests**

`tests/Unit/Enums/UserRoleTest.php`:
```php
public function test_registrable_roles_exclude_admin(): void
{
    $this->assertSame([UserRole::Client, UserRole::Architect], UserRole::registrable());
}
public function test_home_routes_per_role(): void
{
    $this->assertSame('home', UserRole::Client->homeRoute());
    $this->assertSame('architect.dashboard', UserRole::Architect->homeRoute());
    $this->assertSame('admin.dashboard', UserRole::Admin->homeRoute());
}
```

`tests/Feature/Auth/UserSchemaTest.php` (`RefreshDatabase`):
```php
public function test_migration_converts_legacy_roles_and_adds_active_status(): void
{
    $migration = require database_path('migrations/2026_11_24_000001_normalize_user_roles_and_add_status.php');
    $migration->down();
    DB::table('users')->insert([
        ['name' => 'A', 'email' => 'a@x.test', 'password' => 'x', 'role' => 'pelanggan'],
        ['name' => 'B', 'email' => 'b@x.test', 'password' => 'x', 'role' => 'arsitek'],
        ['name' => 'C', 'email' => 'c@x.test', 'password' => 'x', 'role' => 'admin'],
    ]);
    $migration->up();
    $this->assertSame(['client', 'architect', 'admin'],
        DB::table('users')->orderBy('email')->pluck('role')->all());
    $this->assertSame(3, DB::table('users')->where('status', 'active')->count());
}
public function test_user_casts_and_hides_sensitive_fields(): void
{
    $user = User::factory()->architect()->create();
    $this->assertSame(UserRole::Architect, $user->role);
    $this->assertTrue($user->isActive());
    $this->assertTrue($user->hasRole(UserRole::Architect, UserRole::Admin));
    $this->assertArrayNotHasKey('password', $user->toArray());
    $this->assertArrayNotHasKey('api_token', $user->toArray());
}
```

- [ ] **Step 2: Run** `php artisan test --filter="UserRoleTest|UserSchemaTest"` → FAIL (class/migration not found).

- [ ] **Step 3: Implement enums, migration, model, factory**

Migration `up()`: `DB::table('users')->where('role','pelanggan')->update(['role'=>'client'])`; `arsitek→architect`; `whereNotIn('role',['client','architect','admin'])→client`; lalu `Schema::table`: `$table->enum('role', ['client','architect','admin'])->default('client')->change()` (nilai literal; migration tidak bergantung pada enum yang bisa berubah); `$table->enum('status', ['active','inactive'])->default('active')->after('role')`. `down()`: drop `status`; `role` → `string` default `'pelanggan'` via `->change()`; nilai `client→pelanggan`, `architect→arsitek`.

- [ ] **Step 4: Run** `php artisan test --filter="UserRoleTest|UserSchemaTest"` → PASS. Lalu `php artisan test` (seluruhnya; `ExampleTest` tetap lulus).

- [ ] **Step 5: Commit** `feat(auth): tambah enum peran/status dan migration normalisasi users`

> Jangan jalankan `php artisan migrate` di MySQL pada task ini — itu dilakukan di Task 6 setelah konfirmasi Samuel.

---

### Task 2: AuthService, Form Request, exception domain, config

**Files:**
- Create: `config/teman_arsitek.php`, `app/Services/AuthService.php`, `app/Http/Requests/Auth/RegisterRequest.php`, `app/Http/Requests/Auth/LoginRequest.php`, `app/Exceptions/Auth/InvalidCredentialsException.php`, `app/Exceptions/Auth/AccountInactiveException.php`
- Test: `tests/Feature/Auth/AuthServiceTest.php`, `tests/Feature/Auth/AuthRequestValidationTest.php`

**Interfaces:**
- Consumes: Task 1 enums & `User`.
- Produces:
  - `config('teman_arsitek.auth.login_max_attempts')` = 5, `config('teman_arsitek.auth.register_max_attempts')` = 10, `config('teman_arsitek.admin.email')` = `env('ADMIN_EMAIL','admin@example.com')`, `config('teman_arsitek.admin.password')` = `env('ADMIN_PASSWORD','password')`, `config('teman_arsitek.admin.name')` = `'Admin'`.
  - `AuthService::register(array $data): User` — `$data` = validated (`name,email,password,role`); `forceFill` role dari `UserRole::from`, status `Active`.
  - `AuthService::attemptLogin(string $email, string $password): User` — throws `InvalidCredentialsException` (email tak ada / hash tak cocok) lalu `AccountInactiveException` (cek status **setelah** kredensial cocok).
  - `AuthService::issueApiToken(User $user): string` — plain `bin2hex(random_bytes(40))`, simpan `hash('sha256', plain)` ke `api_token`, kembalikan plain.
  - `AuthService::revokeApiToken(User $user): void` — `api_token = null`.
  - `AuthService::findUserByApiToken(string $plainToken): ?User`.
  - `InvalidCredentialsException` / `AccountInactiveException` — message baku (Global Constraints); `render(Request $request)`: jika `$request->is('api/*') || $request->expectsJson()` → JSON `{message}` 401 / 403; selain itu `back()->withErrors(['email' => message])->onlyInput('email')`.
  - `RegisterRequest` / `LoginRequest`: `prepareForValidation()` men-trim + lowercase `email`; `messages()` & `attributes()` Indonesia (`name`→nama, `email`→email, `password`→kata sandi, `role`→peran). Rule `role`: `['required', Rule::enum(UserRole::class)->only(UserRole::registrable())]`, pesan `role` gagal: `Peran harus Klien atau Arsitek.`

- [ ] **Step 1: Write failing tests**

`AuthServiceTest`:
```php
public function test_register_hashes_password_and_sets_active_role(): void
{
    $user = app(AuthService::class)->register(['name'=>'Rina','email'=>'rina@x.test','password'=>'rahasia123','role'=>'architect']);
    $this->assertNotSame('rahasia123', $user->getRawOriginal('password'));
    $this->assertTrue(Hash::check('rahasia123', $user->password));
    $this->assertSame(UserRole::Architect, $user->role);
    $this->assertSame(UserStatus::Active, $user->status);
}
public function test_wrong_email_and_wrong_password_throw_same_exception(): void   // both InvalidCredentialsException, same getMessage() === 'Email atau kata sandi tidak valid.'
public function test_inactive_account_throws_after_correct_credentials(): void     // AccountInactiveException, 'Akun Anda dinonaktifkan.'
public function test_inactive_account_with_wrong_password_gets_generic_message(): void // InvalidCredentialsException (tidak membocorkan status)
public function test_token_is_stored_hashed_and_can_be_revoked(): void
{
    $svc = app(AuthService::class); $user = User::factory()->create();
    $plain = $svc->issueApiToken($user);
    $this->assertSame(hash('sha256', $plain), $user->fresh()->api_token);
    $this->assertTrue($svc->findUserByApiToken($plain)->is($user));
    $svc->revokeApiToken($user);
    $this->assertNull($svc->findUserByApiToken($plain));
}
```

`AuthRequestValidationTest` (uji Form Request langsung via `Validator::make($data, (new RegisterRequest)->rules(), (new RegisterRequest)->messages(), (new RegisterRequest)->attributes())`, atau via route API di Task 3 — pilih via validator di sini agar task mandiri):
```php
/** @dataProvider invalidRegisterPayloads */
public function test_invalid_register_payload_fails(array $override, string $field): void
// cases: name kosong→name; name 101 char→name; email 'bukan-email'→email; email sudah ada→email;
// password 'pendek7'→password; konfirmasi beda→password; role 'admin'→role; role 'pelanggan'→role
public function test_messages_are_indonesian(): void
// password 7 karakter → pesan mengandung 'kata sandi' dan '8'; role admin → 'Peran harus Klien atau Arsitek.'
public function test_email_is_normalized_for_register_and_login(): void
// RegisterRequest dengan ' Budi@Mail.COM ' saat budi@mail.com sudah ada → gagal unique;
// AuthService::attemptLogin('budi@mail.com', ...) berhasil untuk akun yang didaftarkan dengan huruf besar (normalisasi terjadi di request; test lewat ->validated() dari instance request yang diisi lalu ->validateResolved()).
public function test_register_ignores_status_and_token_fields(): void
// AuthService::register($request->validated()) dengan body berisi status=inactive, api_token=abc → user active, api_token null.
```

- [ ] **Step 2: Run** `php artisan test --filter="AuthServiceTest|AuthRequestValidationTest"` → FAIL.
- [ ] **Step 3: Implement** berkas di atas sesuai Interfaces. Pesan `unique` email: `Email sudah terdaftar.`; `confirmed`: `Konfirmasi kata sandi tidak cocok.`; `min`: `Kata sandi minimal 8 karakter.`; `required`: `:attribute wajib diisi.`; `email`: `Format email tidak valid.`; `max`: `:attribute maksimal :max karakter.`
- [ ] **Step 4: Run** filter yang sama → PASS.
- [ ] **Step 5: Commit** `feat(auth): tambah AuthService, form request, dan exception login`

---

### Task 3: Endpoint API auth (register, login, logout, me), token middleware, JSON exceptions, throttle, Postman

**Files:**
- Move: `app/Http/Controllers/AuthController.php` → `app/Http/Controllers/Api/AuthController.php` (`git mv`, disetujui di spec §6.3; isi ditulis ulang)
- Create: `app/Http/Resources/UserResource.php`
- Modify: `app/Http/Middleware/AuthenticateWithApiToken.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `routes/api.php`, `docs/TemanArsitek.postman_collection.json`
- Test: `tests/Feature/Api/AuthApiTest.php`

**Interfaces:**
- Consumes: Task 2 `AuthService`, requests, exceptions, config.
- Produces:
  - Rate limiter `login` (key `Str::lower(email).'|'.ip`, `perMinute(config login_max_attempts)`), `register` (key ip, `perMinute(config register_max_attempts)`), didaftarkan di `AppServiceProvider::boot()`.
  - `bootstrap/app.php`: `api: __DIR__.'/../routes/api.php'`; `$exceptions->shouldRenderJsonWhen(fn ($r) => $r->is('api/*') || $r->expectsJson())`; render `ThrottleRequestsException` → pesan 429 baku (`:seconds` dari header `Retry-After`) — JSON untuk API, `back()->withErrors(['email'=>...])` untuk web; `AuthenticationException` di API → 401 `Anda belum masuk.`; `NotFoundHttpException` di API → 404 `Data tidak ditemukan.`
  - `UserResource`: `{id, name, email, role, role_label, status, status_label}`.
  - API JSON:
    - `POST /api/register` (throttle:register) → 201 `{message:'Registrasi berhasil.', data:{user, token}}`
    - `POST /api/login` (throttle:login) → 200 `{message:'Berhasil masuk.', data:{user, token}}`
    - `POST /api/logout` → 200 `{message:'Berhasil keluar.'}`
    - `GET /api/me` → 200 `{message:'OK', data:{user}}`
  - Route group middleware alias `auth.token` = `AuthenticateWithApiToken` (didaftarkan di `bootstrap/app.php`).
  - `AuthenticateWithApiToken`: tidak ada / tidak valid → 401 `Anda belum masuk.`; user `inactive` → `revokeApiToken` lalu 403 `Akun Anda dinonaktifkan.`; sukses → `Auth::setUser($user)` + `$request->setUserResolver`. Pakai `AuthService::findUserByApiToken`.

- [ ] **Step 1: Write failing tests** (`AuthApiTest`, `RefreshDatabase`; pakai `postJson`/`getJson` kecuali disebut lain)
```php
test_register_client_returns_201_with_token_and_without_secrets   // assertCreated, data.user.role=='client', data.token string, assertJsonMissingPath('data.user.password'), ('data.user.api_token')
test_register_architect_succeeds                                   // data.user.role=='architect'
test_register_admin_role_is_rejected_with_422                      // assertUnprocessable, assertJsonValidationErrors('role'); User::where('role','admin')->doesntExist()
test_login_success_returns_token_usable_on_me                      // token → withToken()->getJson('/api/me')->assertOk()->assertJsonPath('data.user.email', ...)
test_login_wrong_password_and_unknown_email_return_identical_401  // both assertUnauthorized, same json('message') === 'Email atau kata sandi tidak valid.'
test_login_inactive_account_returns_403                            // message 'Akun Anda dinonaktifkan.'
test_login_validation_returns_422                                  // email kosong
test_new_login_revokes_previous_token                              // token1, login lagi → token1 di /api/me 401
test_logout_revokes_token                                          // logout 200, lalu /api/me dengan token sama 401
test_me_without_token_401_and_invalid_token_401                    // message 'Anda belum masuk.'
test_token_of_user_deactivated_later_gets_403_and_is_revoked       // set status inactive → /api/me 403; set active lagi → token lama 401
test_login_is_throttled_after_five_attempts                        // 5x salah → ke-6 assertStatus(429), message diawali 'Terlalu banyak percobaan masuk.'
test_login_throttle_key_ignores_email_case                         // 5x 'Budi@x.test' salah, ke-6 'budi@x.test' → 429
test_api_errors_are_json_without_accept_header                     // $this->post('/api/register', [])->assertStatus(422)->assertHeader('content-type','application/json'); $this->get('/api/me')->assertStatus(401) JSON
test_get_logout_on_api_returns_405                                 // getJson('/api/logout') → 405
```
- [ ] **Step 2: Run** `php artisan test --filter=AuthApiTest` → FAIL (404, route belum terdaftar).
- [ ] **Step 3: Implement** sesuai Interfaces. Controller method masing-masing ≤ ~6 baris: terima Form Request → panggil service → `UserResource`/JSON.
- [ ] **Step 4: Run** `php artisan test --filter=AuthApiTest` → PASS; `php artisan route:list --path=api` menampilkan 4 route.
- [ ] **Step 5: Update Postman**: variabel koleksi `baseUrl` (`http://127.0.0.1:8000`) & `token`; item: Register Klien, Register Arsitek (body hanya name/email/password/password_confirmation/role), Login (test script `pm.collectionVariables.set('token', pm.response.json().data.token)`), Me, Logout (auth Bearer `{{token}}`), contoh gagal: Login salah (401), Register role admin (422), Me tanpa token (401). Hapus "Register Admin". Validasi: `php -r "json_decode(file_get_contents('docs/TemanArsitek.postman_collection.json'), flags: JSON_THROW_ON_ERROR); echo 'ok';"` → `ok`.
- [ ] **Step 6: Commit** `refactor(auth): API auth tipis via AuthService, token middleware, dan koleksi Postman`

---

### Task 4: Middleware peran & akun aktif, area admin/arsitek, sidebar admin, halaman 403

**Files:**
- Create: `app/Http/Middleware/EnsureUserHasRole.php`, `app/Http/Middleware/EnsureAccountIsActive.php`, `resources/views/partials/admin-sidebar.blade.php`, `resources/views/arsitek/dashboard.blade.php`, `resources/views/errors/403.blade.php`
- Modify: `bootstrap/app.php` (alias `role`, `active`; `redirectGuestsTo(fn () => route('login'))`), `routes/web.php` (hapus route `GET /arsitek` lama; tambah grup), `routes/api.php` (`/api/admin/ping`), `resources/views/admin/dashboard.blade.php`, `admin/manajemenArsitek.blade.php`, `admin/manajemenuser.blade.php`, `admin/portofolio.blade.php` (**hanya** blok `<div class="sidebar">…</div>` → `@include('partials.admin-sidebar')`)
- Test: `tests/Feature/Auth/RoleAccessTest.php`

**Interfaces:**
- Consumes: Task 1 `UserRole`, `User::hasRole/isActive`; Task 3 `auth.token`, JSON exception rendering; Task 2 `AuthService::revokeApiToken` tidak dipakai di sini.
- Produces:
  - `EnsureUserHasRole::handle(Request $request, Closure $next, string ...$roles)`: tanpa user → `AuthenticationException`; peran tidak cocok → `abort(403, 'Anda tidak memiliki akses ke fitur ini.')`. Pemakaian: `role:admin`, `role:architect,admin`.
  - `EnsureAccountIsActive` (web): user `inactive` → `Auth::logout()`, invalidate + regenerate token sesi, `redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan.'])`.
  - Route web (grup `auth`, `active`):
    - `role:admin`, prefix `admin`, name `admin.`: `Route::view('/dashboard','admin.dashboard')->name('dashboard')`, `/pengguna`→`admin.manajemenuser` (`users`), `/arsitek`→`admin.manajemenArsitek` (`architects`), `/portofolio`→`admin.portofolio` (`portfolios`).
    - `role:architect`: `Route::view('/arsitek/dasbor','arsitek.dashboard')->name('architect.dashboard')`.
  - API: `GET /api/admin/ping` (`auth.token`, `role:admin`) → 200 `{message:'OK'}`.
  - `admin-sidebar`: judul seperti sidebar lama; item aktif via `request()->routeIs('admin.dashboard')` dst. (kelas `active` yang sudah dipakai CSS view lama). Item lain dari array `[['Paket Jasa','admin.service-packages'],['Pemesanan','admin.orders'],['Pembayaran','admin.payments'],['Laporan','admin.reports']]`: `Route::has($name)` → `<a href="{{ route($name) }}">`, selain itu `<span class="is-disabled" aria-disabled="true">Label <small>Segera hadir</small></span>` (gaya `@once <style>` kecil di partial: abu-abu, `cursor: not-allowed`). Penutup: `<form method="POST" action="{{ route('logout') }}">@csrf<button>Keluar</button></form>`.
  - Route `logout`: di task ini `GET /logout` lama dihapus dan diganti `Route::post('/logout', …)->middleware('auth')->name('logout')` berupa closure sementara (`Auth::logout()`, invalidate, regenerateToken, redirect `home`). Task 5 menggantinya dengan `Web\AuthController@logout`.
  - `arsitek/dashboard.blade.php`: `@extends('layouts.app')`, sambutan "Halo, {nama}", kartu "Profil & verifikasi — segera tersedia", "Portofolio — segera tersedia".
  - `errors/403.blade.php`: `@extends('layouts.app')`, judul "Akses ditolak", pesan `$exception->getMessage() ?: 'Anda tidak memiliki akses ke fitur ini.'`, tombol kembali ke beranda.

- [ ] **Step 1: Write failing tests** (`RoleAccessTest`)
```php
test_guest_is_redirected_to_login_from_admin_and_architect_areas   // get('/admin/dashboard')->assertRedirect(route('login')); same '/arsitek/dasbor'
test_admin_can_open_all_admin_pages                                // actingAs(admin): 4 URI assertOk
test_client_and_architect_get_403_on_admin_pages                   // assertForbidden + assertSee('Akses ditolak')
test_only_architect_can_open_architect_dashboard                   // architect 200 + assertSee nama; client 403; admin 403
test_deactivated_user_is_logged_out_on_next_web_request            // actingAs(inactive admin)->get('/admin/dashboard')->assertRedirect(route('login'))->assertSessionHasErrors(['email'=>'Akun Anda dinonaktifkan.']); assertGuest()
test_api_admin_ping_enforces_role                                  // no token 401; client token 403 JSON message baku; admin token 200
test_admin_sidebar_marks_active_and_disables_unbuilt_menus         // admin get('/admin/arsitek'): assertSee(route('admin.architects')), assertSee('Segera hadir'), assertDontSee('pemesanan.php'), assertSee('Keluar')
test_get_logout_is_not_allowed                                     // get('/logout')->assertStatus(405)
```
- [ ] **Step 2: Run** `php artisan test --filter=RoleAccessTest` → FAIL.
- [ ] **Step 3: Implement** sesuai Interfaces. Di 4 view admin, hanya blok sidebar yang diganti; cek `git diff --stat` hanya menyentuh blok itu.
- [ ] **Step 4: Run** `php artisan test --filter=RoleAccessTest` → PASS; `php artisan test` → semua PASS.
- [ ] **Step 5: Commit** `feat(auth): middleware peran dan akun aktif, area admin/arsitek terlindungi`

---

### Task 5: Halaman web login, registrasi, logout, navigasi header

**Files:**
- Create: `app/Http/Controllers/Web/AuthController.php`, `resources/views/auth/login.blade.php`, `resources/views/auth/register.blade.php`, `resources/views/components/form/input.blade.php`, `components/form/error.blade.php`, `components/alert.blade.php`, `components/button.blade.php`, `resources/views/partials/auth-nav.blade.php`, `public/style/auth.css`
- Modify: `routes/web.php` (ganti closure `/login`, `POST /login`, closure logout Task 4), `bootstrap/app.php` (`redirectUsersTo(fn (Request $r) => route($r->user()->role->homeRoute()))`), `resources/views/components/header.blade.php` (**hanya** hapus blok `@php $isLoggedIn…@endphp` dan `@if ($isLoggedIn)…@endif`, ganti `@include('partials.auth-nav')`). `layouts/app.blade.php` **tidak diubah** (dipakai halaman Sandro); `auth.css` dimuat lewat `@push('styles')` di view auth dan `partials/auth-nav`.
- Test: `tests/Feature/Web/WebAuthTest.php`

**Interfaces:**
- Consumes: Task 2 service/requests/exceptions (exception me-render redirect back untuk web), Task 1 `homeRoute()`, Task 4 route area.
- Produces: route `login` (GET `/login`, `guest`), `login.store` (POST `/login`, `guest`, `throttle:login`), `register` (GET `/register`, `guest`), `register.store` (POST `/register`, `guest`, `throttle:register`), `logout` (POST `/logout`, `auth`).
  - `Web\AuthController`: `showLogin(): View`, `login(LoginRequest): RedirectResponse` (attemptLogin → `Auth::login` → `session()->regenerate()` → `redirect()->intended(route(role->homeRoute()))`), `showRegister(): View`, `register(RegisterRequest): RedirectResponse` (register → `Auth::login` → regenerate → `redirect()->route(homeRoute)` dengan flash `status` = `Registrasi berhasil. Selamat datang!`), `logout(Request): RedirectResponse` (`Auth::logout`, invalidate, regenerateToken, redirect `home` dengan flash `Anda telah keluar.`).
  - Komponen: `<x-form.input name label type="text" />` (label di atas, `old()` kecuali `type=password`, error via `<x-form.error :name />`), `<x-alert type="success|error" />`, `<x-button variant="primary|outline" />` (primary hijau `#2e7d32`).
  - Halaman login: judul "Masuk", email, kata sandi, tombol "Masuk", tautan "Belum punya akun? Daftar". Halaman registrasi: judul "Daftar Akun", nama, email, kata sandi, konfirmasi kata sandi, pilihan peran sebagai dua kartu radio — "Klien: saya mencari arsitek" / "Arsitek: saya ingin menampilkan karya", tombol "Daftar", tautan "Sudah punya akun? Masuk". Lebar form `max-width: 420px; width: 100%`, rapi di 360 px.
  - `auth-nav`: `@guest` → "Masuk" (`route('login')`), "Daftar" (`route('register')`); `@auth` → nama + label peran, tautan "Dasbor" untuk admin/arsitek (`route(role->homeRoute())`), form POST "Keluar" + `@csrf`.

- [ ] **Step 1: Write failing tests** (`WebAuthTest`)
```php
test_login_and_register_pages_render_in_indonesian                // get('/login')->assertOk()->assertSee('Masuk'); get('/register')->assertSee('Daftar Akun')->assertSee('Klien')->assertSee('Arsitek')->assertDontSee('Admin')
test_login_redirects_each_role_to_its_home                         // client→route('home'), architect→route('architect.dashboard'), admin→route('admin.dashboard'); assertAuthenticatedAs
test_login_respects_intended_url                                   // get('/admin/dashboard') as guest, lalu login admin → assertRedirect('/admin/dashboard')
test_failed_login_shows_generic_error_and_keeps_email              // assertSessionHasErrors(['email'=>'Email atau kata sandi tidak valid.']); assertSessionHasInput('email'); assertSessionMissing('_old_input.password')
test_inactive_account_cannot_log_in_on_web                         // error 'Akun Anda dinonaktifkan.', assertGuest
test_register_logs_in_and_redirects_by_role                        // architect → architect.dashboard; role admin → assertSessionHasErrors('role'), assertGuest
test_logout_ends_session                                           // actingAs → post('/logout') → assertRedirect(route('home')), assertGuest
test_authenticated_user_is_redirected_away_from_guest_pages        // actingAs(architect)->get('/login')->assertRedirect(route('architect.dashboard')); same '/register'
test_header_shows_guest_and_authenticated_navigation               // get(route('tentangkami')) as guest: assertSee('Masuk'), assertSee('Daftar'); as client: assertSee(nama), assertSee('Keluar'), assertDontSee(route('login').'"')
test_web_login_is_throttled                                        // 5x salah → ke-6 redirect back dengan error diawali 'Terlalu banyak percobaan masuk.'
```
- [ ] **Step 2: Run** `php artisan test --filter=WebAuthTest` → FAIL.
- [ ] **Step 3: Implement** sesuai Interfaces. `git diff resources/views/components/header.blade.php` hanya menunjukkan blok login lama diganti satu `@include`.
- [ ] **Step 4: Run** `php artisan test --filter=WebAuthTest` → PASS; `php artisan test` → semua PASS.
- [ ] **Step 5: Manual check** `php artisan serve`, buka `/login`, `/register` di lebar 360 px (DevTools) — tidak ada scroll horizontal, tombol hijau terbaca. (Jika memakai agen, gunakan skill `run`; laporkan hasil apa adanya.)
- [ ] **Step 6: Commit** `feat(auth): halaman masuk, daftar, keluar, dan navigasi header`

---

### Task 6: Seeder, migrate dev DB, verifikasi akhir, ringkasan Bab 3.4/3.5

**Files:**
- Modify: `database/seeders/AdminUserSeeder.php`, `database/seeders/DatabaseSeeder.php`
- Create: `docs/laporan/iterasi-1-ringkasan.md`
- Test: `tests/Feature/Auth/SeederTest.php`

**Interfaces:**
- Consumes: Task 1 factory states, Task 2 config `teman_arsitek.admin.*`.
- Produces:
  - `AdminUserSeeder::run()`: email dari config; sudah ada → `forceFill(['role'=>Admin,'status'=>Active])->save()` tanpa mengubah password; belum ada → buat dengan nama/password config. Tidak membuat token.
  - `DatabaseSeeder::run()`: panggil `AdminUserSeeder`; `test@example.com` (klien); 5 klien, 5 arsitek, 1 klien nonaktif, 1 arsitek nonaktif dengan email tetap (`klien1@temanarsitek.test`…`klien5@`, `arsitek1@`…`arsitek5@`, `klien.nonaktif@`, `arsitek.nonaktif@`), kata sandi `password`; idempoten (`firstOrCreate` per email). Hapus `use WithoutModelEvents` hanya jika mengganggu (tidak wajib).

- [ ] **Step 1: Write failing tests** (`SeederTest`)
```php
test_seeder_is_idempotent_and_creates_expected_counts            // seed 2x: admin 1, architect 6, client 7 (5 + test + nonaktif), inactive 2
test_admin_seeder_promotes_existing_account_without_changing_password // buat client dengan email admin config & password 'lama12345' → seed → role admin, Hash::check('lama12345')
```
- [ ] **Step 2: Run** `php artisan test --filter=SeederTest` → FAIL.
- [ ] **Step 3: Implement** seeder.
- [ ] **Step 4: Run** `php artisan test --filter=SeederTest` → PASS.
- [ ] **Step 5: Minta konfirmasi Samuel**, lalu `php artisan migrate` (MySQL lokal; menjalankan migration lama, `personal_access_tokens`, dan migration baru) dan `php artisan db:seed`. Verifikasi: `php artisan tinker --execute="echo App\Models\User::query()->selectRaw('role, status, count(*) c')->groupBy('role','status')->get()->toJson();"` → 7 baris lama ada sebagai `client/active`, admin config `admin/active`.
- [ ] **Step 6: Final checks**: `./vendor/bin/pint --dirty` lalu `./vendor/bin/pint --dirty --test` → pass. **Jangan** jalankan Pint ke seluruh proyek: ia akan memformat `resources/views/layout/*.php` milik Sandro; `php artisan test` → semua PASS (tampilkan output); `php artisan route:list --except-vendor` diperiksa: tidak ada `GET logout`, `api/*` 5 route.
- [ ] **Step 7: Tulis `docs/laporan/iterasi-1-ringkasan.md`**: (a) Bab 3.4 — struktur lapisan (Request → Controller → Service → Model/Enum → Resource/View) dengan daftar berkas & perannya, alur login web & API, migration normalisasi, cuplikan kode kunci yang disebut nama (bukan disalin panjang); (b) Bab 3.5 — tabel skenario black box (ID `BB-AUTH-xx`, skenario, langkah, data uji, hasil diharapkan) mencakup semua test Task 3–5 untuk FR-01–FR-04, NFR-01, NFR-02; (c) laporan untuk kelompok = salinan spec §9.
- [ ] **Step 8: Commit** `chore(auth): seeder data uji dan ringkasan iterasi 1`.
