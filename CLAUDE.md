# CLAUDE.md — Teman Arsitek (Proyek Inovasi II, D4 SI Kota Cerdas, Telkom University)

File ini adalah aturan tetap proyek. Baca seluruhnya sebelum mengubah kode apa pun.
Bahasa komunikasi dengan tim: **Bahasa Indonesia**. Bahasa kode (nama kelas, method, variabel, tabel): **Inggris**.
Teks antarmuka pengguna: **Bahasa Indonesia**.

---

## 1. Tim dan kepemilikan modul

Satu platform, tiga Tugas Akhir. Setiap orang **bertanggung jawab penuh** atas modulnya sendiri.

| Pemilik | NIM | Dokumen TA | Modul yang dimiliki |
|---|---|---|---|
| Samuel Sebastian Nurwe | 707012400131 | `docs/ta/TA_Samuel_Akun-Arsitek-Portofolio-Admin.pdf` | `Auth`, `Architect`, `Portfolio`, `AdminDashboard` |
| Sandro Dellino | 707012400005 | `docs/ta/TA_Sandro_Pencarian-Katalog-Konsultasi.pdf` | `Catalog`, `Search`, `Consultation`, `Engagement` |
| Muhammad Azra Pratama | 707012400045 | `docs/ta/TA_Azra_Pemesanan-Pembayaran.pdf` | `Booking`, `Payment`, `ProjectProgress` |
| Bersama (perlu persetujuan ketiganya) | – | – | `Shared` |

### 1.1 Peta kebutuhan fungsional → modul

**Samuel** (FR dari TA Samuel)
| FR | Ringkas | Modul |
|---|---|---|
| FR-01–FR-04 | Registrasi (klien/arsitek), login token, logout, pembatasan akses per peran (401/403) | `Auth` |
| FR-05, FR-06 | Arsitek melengkapi profil, mengajukan verifikasi | `Architect` |
| FR-10–FR-13 | CRUD portofolio + gambar, daftar portofolio milik arsitek + status tinjauan | `Portfolio` |
| FR-15 | Profil publik arsitek terverifikasi + portofolio disetujui | `Architect` (halaman) + `Portfolio` (data) |
| FR-07, FR-08, FR-09, FR-14, FR-16 | Admin: daftar & verifikasi arsitek (+ log + alasan tolak), aktif/nonaktif akun, tinjau portofolio, dashboard statistik + antrean | `AdminDashboard` |

**Sandro** (FR dari TA Sandro)
| FR | Ringkas | Modul |
|---|---|---|
| FR-02–FR-06 | Pencarian kata kunci, filter lokasi (kota/kabupaten), kategori, rentang harga, urutan (termurah/termahal/terbaru) | `Search` |
| FR-07 | Detail desain + galeri + rentang harga | `Catalog` |
| FR-08 (bagian layanan & harga) | Layanan dan rentang harga arsitek pada profil | `Catalog` (menyuplai data ke halaman profil milik `Architect`) |
| FR-12 (bagian desain, layanan, harga) | Arsitek mengelola desain, layanan, dan rentang harga | `Catalog` |
| FR-10, FR-13 | Klien mengajukan konsultasi, arsitek menanggapi + ubah status, percakapan (bubble chat) | `Consultation` |
| FR-09, FR-11 | Favorit, ulasan & peringkat | `Engagement` |
| FR-14 (bagian kategori, lokasi, moderasi ulasan) | Admin kelola kategori & lokasi, moderasi konten & ulasan | `Catalog` (kategori/lokasi) + `Engagement` (ulasan) |

Catatan: FR-01 Sandro (auth) dan FR-14 Sandro (verifikasi arsitek) **dipenuhi oleh modul Samuel** (`Auth`, `AdminDashboard`). Sandro tidak membuat ulang fitur ini; ia memakainya.

**Azra** (FR dari TA Azra)
| FR | Ringkas | Modul |
|---|---|---|
| FR-01–FR-04 | Klien mengirim pesanan, status pesanan, arsitek terima/tolak + alasan | `Booking` |
| FR-05, FR-06, FR-08, FR-09 | Pencatatan pembayaran DP 50% dan pelunasan 50% (unggah bukti), verifikasi admin, penyaluran dana ke arsitek | `Payment` |
| FR-07 | Arsitek memperbarui progres proyek, klien memantau | `ProjectProgress` |
| FR-10 | Informasi status pesanan, DP, progres, pelunasan untuk aktor berwenang | `Booking` (halaman ringkasan) |

---

## 2. Struktur kode (modular per domain)

Laravel biasa, tanpa paket modul pihak ketiga. Setiap modul punya folder sendiri sehingga **pemilik cukup membuka satu folder untuk menemukan seluruh kodenya**.

```
app/Modules/
├── Shared/                     # BERSAMA — enum peran, base class, komponen layout, helper
├── Auth/                       # Samuel
├── Architect/                  # Samuel
├── Portfolio/                  # Samuel
├── AdminDashboard/             # Samuel
├── Catalog/                    # Sandro
├── Search/                     # Sandro
├── Consultation/               # Sandro
├── Engagement/                 # Sandro
├── Booking/                    # Azra
├── Payment/                    # Azra
└── ProjectProgress/            # Azra
```

Isi setiap modul (buat hanya yang dibutuhkan):

```
app/Modules/<Modul>/
├── README.md                   # WAJIB: pemilik, FR, rute, tabel, event, status FR
├── <Modul>ServiceProvider.php  # memuat rute, view, migrasi modul ini
├── Http/
│   ├── Controllers/Web/        # controller Blade
│   ├── Controllers/Api/        # controller REST API (JSON)
│   ├── Requests/               # FormRequest (validasi)
│   └── Resources/              # API Resource
├── Models/
├── Enums/                      # status, tipe (backed enum PHP)
├── Services/                   # logika bisnis (satu-satunya tempat aturan bisnis)
├── Policies/                   # otorisasi kepemilikan
├── Events/ dan Listeners/
├── Contracts/                  # antarmuka publik untuk dipakai modul lain
├── routes/web.php
├── routes/api.php
├── resources/views/            # dipanggil dengan namespace, mis. view('booking::index')
└── database/
    ├── migrations/
    ├── factories/
    └── seeders/
tests/Feature/<Modul>/          # uji fitur per modul
tests/Unit/<Modul>/
docs/testing/<Modul>.md         # tabel uji black box untuk laporan (Bab 3.5/IV)
```

Aturan penamaan:
- Namespace: `App\Modules\<Modul>\...`
- Nama rute diawali nama modul: `booking.store`, `admin-dashboard.architects.index`.
- Prefix URL API: `/api/v1/<modul-kebab-case>/...`
- Nama tabel milik modul tercatat di `README.md` modul. Satu tabel hanya dimiliki satu modul.
- Pesan commit dan judul PR diawali tag modul: `[Booking] tambah alasan penolakan pesanan`.

---

## 3. Batas antarmodul (aturan paling penting)

1. **Menulis data hanya lewat modul pemiliknya.** Modul lain tidak boleh `create/update/delete` pada model atau tabel modul lain. Kalau butuh, panggil `Service` publik modul pemilik atau dengarkan `Event`-nya.
2. **Membaca data lintas modul** boleh lewat relasi Eloquent atau kelas di `Contracts/` modul pemilik. Jangan menulis query mentah ke tabel modul lain.
3. **Foreign key lintas modul boleh** (mis. `bookings.architect_profile_id → architect_profiles.id`). Migrasinya berada di modul yang memiliki kolom FK tersebut.
4. **Jangan mengubah file di modul milik orang lain.** Jika perlu perubahan (kolom baru, method baru), tulis usulan di `docs/requests/<tanggal>-<modul-tujuan>.md` atau buka issue, lalu biarkan pemiliknya yang mengerjakan atau menyetujui.
5. **`Shared` diubah hanya dengan persetujuan ketiga pemilik** (review PR dari ketiganya).
6. **Status lintas modul memakai event**, bukan saling memanggil secara bebas:
   - `Architect`: `ArchitectVerified`, `ArchitectRejected`
   - `Portfolio`: `PortfolioApproved`, `PortfolioRejected`
   - `Booking`: `BookingCreated`, `BookingAccepted`, `BookingRejected`, `BookingCompleted`
   - `Payment`: `PaymentSubmitted`, `PaymentVerified`, `PaymentRejected`, `PayoutReleased`
   - `Consultation`: `ConsultationRequested`, `ConsultationAnswered`
7. **Satu sumber kebenaran untuk peran dan status akun**: `App\Modules\Shared\Enums\UserRole` (`client`, `architect`, `admin`) dan `users.status` (`active`, `inactive`) milik `Auth`.
8. **Arsitek hanya tampil di publik/pencarian/pemesanan jika `verification_status = verified` dan akunnya `active`.** Gunakan scope publik milik `Architect` (mis. `ArchitectProfile::publiclyVisible()`), jangan menulis ulang kondisinya.

---

## 3a. Database bersama

Ketiga modul memakai **satu database MySQL yang sama** (satu skema untuk seluruh platform). Skema itu didefinisikan oleh migrasi di repo GitHub, dan setiap anggota menjalankannya di MySQL lokal masing-masing setelah menarik `main`. Akibatnya, migrasi yang salah dari satu orang bisa merusak database dua orang lainnya. Aturan berikut wajib:

**Kepemilikan tabel**
| Pemilik | Tabel |
|---|---|
| Samuel | `users`, `personal_access_tokens`/token sesi, `architect_profiles`, `verification_logs`, `portfolios`, `portfolio_images` |
| Sandro | `locations`, `categories`, `designs`, `design_images`, `services`, `consultations`, `consultation_messages`, `favorites`, `reviews` |
| Azra | `bookings`, `payments`, `payouts`, `project_progress` |
| Bawaan Laravel (bersama) | `migrations`, `cache`, `jobs`, `sessions`, `password_reset_tokens`, `failed_jobs` |

Nama tabel final mengikuti ERD di TA masing-masing; jika berbeda dari daftar di atas, perbarui tabel ini lewat PR yang disetujui ketiganya. Tabel baru wajib didaftarkan di sini dan di `README.md` modul pemiliknya.

**Migrasi**
1. Setiap migrasi berada di folder modul pemilik tabelnya (`app/Modules/<Modul>/database/migrations/`).
2. **Migrasi yang sudah masuk `main` tidak boleh diedit.** Perubahan kolom selalu lewat migrasi baru.
3. Migrasi yang membuat FK ke tabel modul lain harus berjalan **setelah** migrasi tabel tujuan (cek urutan timestamp). Tabel dasar milik Samuel (`users`, `architect_profiles`) dan Sandro (`locations`, `categories`) dibuat paling awal.
4. Setiap migrasi wajib punya `down()` yang benar.
5. Sebelum push, jalankan `php artisan migrate:fresh --seed` di **database lokal** untuk memastikan semua migrasi ketiga modul berjalan berurutan tanpa error.

**Server database bersama (jika tim memakai satu server DB yang diakses bertiga)**
1. **DILARANG** menjalankan `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, atau `db:seed` di database bersama. Perintah ini menghapus atau mengubah data milik semua anggota.
2. Di database bersama hanya boleh `php artisan migrate` (maju saja), dan hanya dari branch `main` yang sudah lulus test.
3. Setiap orang mengembangkan dengan **database lokal** sendiri (`teman_arsitek_local`). Database bersama hanya untuk integrasi dan demo.
4. Claude Code: sebelum menjalankan perintah artisan yang menyentuh database, cek `DB_HOST` dan `DB_DATABASE` di `.env`. Jika bukan database lokal, berhenti dan minta konfirmasi.

**Database untuk test**
- Test **tidak pernah** memakai database pengembangan atau database bersama. Buat `.env.testing` dengan database terpisah (`teman_arsitek_test` di MySQL lokal, atau SQLite `:memory:` jika semua migrasi kompatibel), dan pakai trait `RefreshDatabase`.

**Seeder**
- Setiap modul punya seeder sendiri di folder modulnya. `DatabaseSeeder` hanya memanggil seeder modul dengan urutan: Auth → Architect → Catalog → Portfolio → Consultation → Engagement → Booking → Payment → ProjectProgress.
- Data demo memakai akun tetap yang sama untuk semua modul (didefinisikan di seeder `Auth`): `admin@temanarsitek.test`, `arsitek@temanarsitek.test`, `klien@temanarsitek.test`, kata sandi `password123`. Modul lain mengambil akun ini, tidak membuat akun demo sendiri.

---

## 4. Aturan clean code

- **Controller tipis**: terima request → panggil Service → kembalikan view/Resource. Tidak ada aturan bisnis di controller.
- **Validasi di FormRequest**, otorisasi di **Policy** + middleware peran. Jangan memvalidasi di controller.
- **Status dan tipe memakai Enum**, bukan string ajaib (`BookingStatus::Accepted`, bukan `'accepted'`).
- **Transaksi database** (`DB::transaction`) untuk operasi yang menulis lebih dari satu tabel (mis. verifikasi + log, pembayaran + perubahan status pesanan).
- Method pendek (sekitar ≤ 20 baris), satu tanggung jawab, nama deskriptif. Tidak ada kode mati atau kode yang dikomentari.
- Tidak ada angka/teks ajaib: konstanta atau config (`config/teman_arsitek.php`), mis. persentase DP 50%, batas unggah 5 MB.
- Unggah berkas lewat `Storage` disk `public`; validasi `mimes:jpg,jpeg,png|max:5120`; hapus berkas fisik ketika datanya dihapus.
- Kata sandi selalu di-hash (`Hash::make`), minimal 8 karakter. Peran `admin` tidak bisa dipilih saat registrasi publik.
- Hindari N+1: pakai `with()` dan paginasi pada daftar.
- Format: **Laravel Pint** (PSR-12). Analisis statis: **Larastan** jika terpasang.
- Jangan menambah dependensi baru tanpa alasan tertulis di PR.

---

## 5. Pengujian dan Definition of Done

Sebuah FR dianggap **selesai** jika:
1. Ada **feature test** di `tests/Feature/<Modul>/` yang mencakup: alur berhasil, validasi gagal, **401** tanpa login, **403** untuk peran/pemilik yang salah.
2. `php artisan test` hijau dan `./vendor/bin/pint --test` bersih.
3. Dicek manual di peramban (desktop dan lebar 360 px) untuk halaman yang terlibat.
4. Tabel status di `README.md` modul diperbarui (FR → Selesai, nama file test).
5. Baris uji black box ditambahkan di `docs/testing/<Modul>.md` (format: ID, FR, skenario, langkah, data uji, hasil yang diharapkan, hasil aktual, status). Tabel ini dipakai untuk Bab 3.5/IV laporan pemiliknya.

Jangan pernah menyatakan sesuatu "selesai" atau "berhasil" tanpa menjalankan perintah verifikasi dan melihat hasilnya.

---

## 6. Alur Git

Repo: GitHub milik Samuel (`SamuelSebastianNurwe`). Azra dan Sandro ditambahkan sebagai collaborator.

Hanya ada **empat branch**:

| Branch | Pemilik | Isi |
|---|---|---|
| `main` | bersama | Kode gabungan yang stabil dan lulus test. Dipakai untuk demo. Tidak boleh di-push langsung. |
| `samuel` | Samuel | Pekerjaan modul `Auth`, `Architect`, `Portfolio`, `AdminDashboard` |
| `azra` | Azra | Pekerjaan modul `Booking`, `Payment`, `ProjectProgress` |
| `sandro` | Sandro | Pekerjaan modul `Catalog`, `Search`, `Consultation`, `Engagement` |

Aturan:
1. **Jangan membuat branch lain** (termasuk dari skill git worktree). Kerjakan langsung di branch milik sendiri.
2. **Setiap mulai bekerja**, ambil pekerjaan terbaru anggota lain dari `main`:
   ```bash
   git checkout <nama-sendiri>
   git pull origin <nama-sendiri>
   git fetch origin
   git merge origin/main
   ```
   Selesaikan konflik di file modul sendiri. Jika konflik ada di modul orang lain atau `Shared`, ambil versi `main` dan hubungi pemiliknya.
3. **Commit kecil dan sering**, dengan tag modul: `[Payment] verifikasi bukti DP oleh admin`. Push ke branch sendiri: `git push origin <nama-sendiri>`.
4. **Masuk ke `main` hanya lewat Pull Request** `<nama-sendiri> → main`, setelah `php artisan test` hijau dan `pint --test` bersih. PR di-review oleh pemilik modul yang berubah sesuai `.github/CODEOWNERS`.
5. Setelah PR seseorang di-merge ke `main`, dua anggota lain menjalankan langkah 2 agar branch mereka tidak tertinggal jauh.
6. Jangan `push --force` ke `main`. Ke branch sendiri hanya jika benar-benar perlu dan tidak ada orang lain yang memakainya.
7. Jangan commit `.env`, kredensial, atau berkas unggahan uji.

Pengaturan GitHub (sekali, oleh Samuel): Settings → Collaborators (undang Azra dan Sandro); Settings → Branches → aturan untuk `main`: *Require a pull request before merging*, *Require review from Code Owners*.

---

## 7. Keputusan terbuka (selesaikan sebelum mengerjakan bagian terkait)

Dokumen ketiga TA belum sepenuhnya selaras. Jangan menebak; tanyakan kepada pemilik dan catat jawabannya di `docs/decisions.md`.

1. **Konsultasi**: TA Sandro memuat pengajuan konsultasi + bubble chat; TA Azra (Bab IV) memuat "Tanya Singkat" dan konsultasi berbayar. Usulan pembagian: alur konsultasi dan chat milik Sandro (`Consultation`); pembayaran konsultasi berbayar (jika jadi) milik Azra (`Payment`).
2. **Skema pembayaran**: Batasan masalah Azra menetapkan DP 50% + pelunasan 50% dengan bukti transfer diverifikasi admin, tanpa payment gateway. Bab IV Azra menyebut pembayaran per jenis layanan. Pakai DP/pelunasan kecuali Azra memutuskan lain.
3. **Lokasi arsitek**: `architect_profiles.city` (teks, milik Samuel) vs filter lokasi kota/kabupaten (tabel `locations`, milik Sandro). Usulan: Samuel menambah `location_id` (FK ke `locations`) melalui migrasi baru di modul `Architect`; `city` dipertahankan sementara untuk kompatibilitas.
4. **Desain vs portofolio**: Portofolio (Samuel) = karya yang sudah dikerjakan dan ditinjau admin. Desain (Sandro) = katalog desain rumah dengan kategori dan rentang harga untuk dicari klien. Pastikan keduanya memang dua entitas berbeda; jika ternyata sama, `Catalog` cukup menambah kolom kategori/harga lewat permintaan ke Samuel.
5. **Harga pesanan**: Nilai yang menjadi dasar DP 50% diambil dari layanan/harga di `Catalog` atau dari penawaran arsitek di `Booking`?
