# CLAUDE.md — Teman Arsitek

Panduan ini dibaca otomatis oleh Claude Code di setiap sesi. Ikuti aturan di sini kecuali saya minta lain.

## Konteks proyek

Teman Arsitek adalah platform web yang mempertemukan klien dengan arsitek. Proyek dikerjakan berkelompok; repo ini berisi bagian tugas akhir **Samuel Sebastian Nurwe** (D4 Sistem Informasi Kota Cerdas, Telkom University).
Dokumen acuan lengkap: `docs/TA_Modul_SamuelSebastianNurwe.pdf`. Kalau ada keraguan soal kebutuhan, baca dokumen itu dulu, jangan menebak.

### Ruang lingkup (HANYA 4 fitur ini)

1. Registrasi & login berbasis peran (klien, arsitek, admin)
2. Pengelolaan arsitek (profil oleh arsitek + verifikasi oleh admin)
3. Pengelolaan portofolio arsitek (tambah, ubah, hapus, tampil + moderasi admin)
4. Dashboard admin (ringkasan + antrean verifikasi)

**Di luar scope** (dikerjakan anggota kelompok lain, JANGAN dibuat): pencarian/filter arsitek untuk klien, konsultasi, pemesanan jasa, pembayaran, pengelolaan proyek. Jangan juga mengubah kode milik fitur anggota lain tanpa izin saya.

## Tech stack

- Laravel (PHP) dengan Blade untuk antarmuka web + REST API JSON (`routes/api.php`), dijalankan via XAMPP di Windows.
- Basis data relasional (cek `.env` untuk koneksi aktif — MySQL atau SQLite). Penyimpanan gambar pakai `Storage` disk `public`; DB hanya menyimpan path.
- Autentikasi API sudah ada lewat `app/Http/Middleware/AuthenticateWithApiToken.php`. Pelajari dan pakai mekanisme yang sudah ada; jangan ganti ke paket lain tanpa diskusi.
- Koleksi Postman ada di `docs/TemanArsitek.postman_collection.json`. Perbarui setiap kali endpoint berubah.
- Sebelum menulis kode, cek versi di `composer.json` dan ikuti konvensi versi tersebut.

## Kebutuhan fungsional (FR)

| Kode | Kebutuhan | Aktor |
|---|---|---|
| FR-01 | Registrasi: nama, email unik, kata sandi, pilih peran (klien/arsitek). Admin TIDAK bisa dipilih | Klien, Arsitek |
| FR-02 | Login email + kata sandi, terbitkan token sesi | Semua |
| FR-03 | Logout mengakhiri sesi/mencabut token | Semua |
| FR-04 | Batasi akses per peran; tolak tanpa autentikasi (401) / tanpa hak (403) | Semua |
| FR-05 | Arsitek kelola profil: nama, foto, bio, keahlian, kota, pengalaman, kontak | Arsitek |
| FR-06 | Arsitek ajukan verifikasi profil | Arsitek |
| FR-07 | Admin lihat daftar arsitek + cari + filter status verifikasi | Admin |
| FR-08 | Admin setujui/tolak verifikasi (tolak WAJIB alasan) + catat log | Admin |
| FR-09 | Admin aktifkan/nonaktifkan akun | Admin |
| FR-10 | Arsitek tambah portofolio: judul, deskripsi, jenis bangunan, tahun, lokasi, gambar | Arsitek |
| FR-11 | Arsitek ubah portofolio MILIKNYA | Arsitek |
| FR-12 | Arsitek hapus portofolio miliknya BESERTA gambar (DB + file) | Arsitek |
| FR-13 | Arsitek lihat daftar portofolionya + status tinjauan | Arsitek |
| FR-14 | Admin tinjau portofolio: setujui/tolak | Admin |
| FR-15 | Publik lihat profil arsitek `verified` + portofolio `approved` saja | Klien, Pengunjung |
| FR-16 | Dashboard: jumlah pengguna per peran, arsitek per status, portofolio per status, antrean verifikasi | Admin |

## Kebutuhan non-fungsional (NFR)

- NFR-01: kata sandi di-hash (`Hash::make`), minimal 8 karakter, tidak pernah disimpan/dilog sebagai teks asli.
- NFR-02: semua endpoint non-publik → 401 tanpa token valid, 403 jika peran salah. Pemeriksaan di SERVER, bukan hanya menyembunyikan tombol.
- NFR-03: operasi utama (login, daftar arsitek, daftar portofolio, dashboard) ≤ 3 detik. Hindari N+1 (pakai eager loading), pakai pagination, dan hitung angka dashboard dengan query agregat.
- NFR-04: gambar hanya JPG/PNG, maks 5 MB per berkas (`mimes:jpg,jpeg,png|max:5120`).
- NFR-05: seluruh teks antarmuka & pesan validasi dalam Bahasa Indonesia.
- NFR-06: responsif sampai lebar 360 px; Chrome, Firefox, Edge.
- NFR-07: validasi di server; hapus portofolio tidak meninggalkan data/berkas yatim.
- NFR-08: modular, lapisan antarmuka–logika–data terpisah, clean code.

## Model data

- `users`: id, name, email (unik), password, role ENUM(client, architect, admin), status ENUM(active, inactive), timestamps
- `architect_profiles`: id, user_id (FK unik), bio, specialization, city, experience_years, phone, photo_url, verification_status ENUM(draft, pending, verified, rejected)
- `portfolios`: id, architect_id (FK architect_profiles), title, description, building_type, year, location, status ENUM(pending, approved, rejected), timestamps
- `portfolio_images`: id, portfolio_id (FK, cascade on delete), image_url, caption, sort_order
- `verification_logs`: id, architect_id (FK), admin_id (FK users), decision ENUM(approved, rejected), reason (wajib jika rejected), decided_at

Aturan status:
- Profil arsitek: `draft` → (ajukan) `pending` → `verified` / `rejected`. Dari `rejected` boleh diperbaiki lalu ajukan ulang ke `pending`.
- Portofolio baru/diubah → `pending`. Hanya `approved` yang tampil ke publik.
- Akun `inactive` tidak bisa login (pesan: akun dinonaktifkan).
- Login gagal: pesan umum "email atau kata sandi tidak valid" tanpa menyebut bagian mana yang salah.

## Aturan clean code (wajib)

Struktur:
- **Controller tipis**: hanya terima request → panggil service → kembalikan response. Tidak ada query rumit atau logika bisnis di controller.
- **Validasi di Form Request** (`app/Http/Requests/...`), bukan di controller. Pesan error Bahasa Indonesia.
- **Logika bisnis di Service** (`app/Services/...`), mis. `AuthService`, `ArchitectProfileService`, `PortfolioService`, `VerificationService`, `AdminDashboardService`.
- **Kepemilikan data lewat Policy** (`app/Policies/...`) — arsitek hanya boleh ubah/hapus miliknya sendiri.
- **Peran lewat middleware** (mis. `role:admin`), dipasang di grup route, bukan dicek manual di setiap method.
- **Status & peran pakai PHP backed Enum** (`app/Enums/...`), bukan string literal tersebar.
- **Response API pakai API Resource** (`app/Http/Resources/...`) dengan format JSON yang konsisten dan kode status yang benar (200, 201, 401, 403, 404, 422).
- Operasi yang menyentuh lebih dari satu tabel atau tabel + file dibungkus `DB::transaction`.
- Gunakan route model binding, eager loading, dan pagination.

Gaya:
- Nama kelas/method/variabel dalam Bahasa Inggris dan deskriptif; teks yang dilihat pengguna dalam Bahasa Indonesia.
- Method pendek dengan satu tanggung jawab. Hindari duplikasi; tapi jangan bikin abstraksi yang belum dibutuhkan (YAGNI).
- Tidak ada angka/string ajaib: pakai Enum atau `config/`.
- Blade: pecah jadi komponen/partial yang dipakai ulang (`resources/views/components`). Warna aksen hijau, status ditampilkan dengan badge berwarna.
- Jalankan `./vendor/bin/pint` sebelum menyatakan pekerjaan selesai (jika Pint tersedia).

## Pengujian

- Tulis **Feature test** untuk setiap endpoint/alur: jalur sukses, validasi gagal (422), tanpa token (401), peran salah (403), bukan pemilik (403), file salah tipe/terlalu besar.
- Pakai factory + seeder untuk data dummy (admin, beberapa klien, arsitek dengan berbagai status, portofolio dengan berbagai status).
- Tes dashboard: angka yang ditampilkan harus sama dengan hitungan langsung dari DB.
- Jangan pernah klaim selesai sebelum `php artisan test` dijalankan dan lulus; tunjukkan outputnya.

## Cara kerja

- Kerjakan satu fitur per iterasi, sesuai urutan: (1) auth & RBAC → (2) profil & verifikasi arsitek → (3) portofolio & moderasi → (4) dashboard admin.
- Sebelum mengubah kode yang sudah ada, baca dulu dan jelaskan apa yang akan diubah dan kenapa.
- Jangan hapus file, jalankan `migrate:fresh`, atau mengubah `.env` tanpa izin saya.
- Commit kecil per langkah dengan pesan jelas (mis. `feat(portfolio): tambah endpoint hapus portofolio`).
- Di akhir tiap fitur, buat ringkasan yang bisa saya pakai untuk Bab 3.4 (implementasi) dan daftar skenario black box untuk Bab 3.5.

## Perintah penting

```
php artisan serve
php artisan migrate
php artisan db:seed
php artisan test
php artisan route:list
./vendor/bin/pint
```
