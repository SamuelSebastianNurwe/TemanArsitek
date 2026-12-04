# Keputusan Proyek Teman Arsitek

Catatan jawaban final atas keputusan terbuka (CLAUDE.md §7) dan temuan audit (`docs/audit.md` §D).
Perubahan berkas ini perlu review ketiga pemilik (`CODEOWNERS`).

Status: **Final** = disetujui semua pemilik yang terdampak · **Menunggu** = sudah diputuskan Samuel, menunggu persetujuan pemilik lain.

---

## K-01 · Konsultasi (CLAUDE.md §7.1, audit D1)

- **Tanggal:** 2026-12-03
- **Status:** Menunggu persetujuan Sandro (`Consultation`) dan Azra (`Payment`)
- **Diputuskan oleh:** Samuel

**Keputusan:** Ada dua jenis konsultasi.

| Jenis | Penjawab | Batas | Bayar |
|---|---|---|---|
| **Konsultasi gratis** ("Tanya Singkat") | **Sistem**, dengan jawaban dari template | Ada batas pemakaian | Tidak |
| **Konsultasi berbayar** | **Arsitek yang dipilih**, langsung lewat bubble chat | — | Ya |

Tampilan dan alur mengikuti wireframe Figma Samuel: *Teman Arsitek — Wireframe & Prototype (Samuel)*, file `ryAijbDbok5xpltpCUtcTo`.

**Alasan:** Menyatukan TA Sandro (pengajuan konsultasi + bubble chat, FR-10/FR-13) dengan Bab IV TA Azra (Tanya Singkat + konsultasi berbayar).

**Pembagian modul (usulan, mengikuti CLAUDE.md §7.1):**
- `Consultation` (Sandro): Tanya Singkat (template, batas pemakaian), pengajuan konsultasi berbayar, bubble chat arsitek–klien, status konsultasi.
- `Payment` (Azra): pembayaran konsultasi berbayar. Konsultasi baru dibuka setelah pembayaran terverifikasi, lewat event `PaymentVerified`.

**Belum ditentukan** (dijawab pemilik modul, dicatat di sini sebelum dikerjakan):
1. ~~Batas konsultasi gratis: berapa pertanyaan, per klien atau per arsitek, dan apakah di-reset per periode.~~ → K-15 P-03: 5 pertanyaan per klien per 30 hari bergulir.
2. ~~Sumber template jawaban: dikelola admin, diisi arsitek, atau daftar tetap dari sistem.~~ → K-15 P-02: daftar tetap di `config/teman_arsitek.php` (pengelolaan admin ditunda).
3. ~~Harga konsultasi berbayar~~ → K-05: harga tetap yang diisi arsitek pada paket konsultasinya di `Catalog`.
4. ~~Skema bayar konsultasi~~ → diputuskan di K-02: DP 50% + pelunasan 50%.
5. Detail layar: belum terbaca karena akun Figma yang tersambung ke Claude Code tidak punya akses ke file tersebut.

**Dampak dokumen:** Bab IV TA Azra dan FR TA Sandro perlu diselaraskan oleh masing-masing pemilik.

---

## K-02 · Skema pembayaran (CLAUDE.md §7.2, audit D2) — direvisi

- **Tanggal:** 2026-12-03
- **Status:** Menunggu persetujuan Azra (`Payment`, `Booking`) dan Sandro (`Consultation`)
- **Diputuskan oleh:** Samuel

**Keputusan:** Semua layanan berbayar (**paket proyek** dan **konsultasi berbayar**) memakai **DP 50% + pelunasan 50%**, dengan bukti transfer (JPG/PNG ≤ 5 MB) yang diverifikasi admin, tanpa payment gateway.

| Tahap | Proyek | Konsultasi berbayar | Dana |
|---|---|---|---|
| DP 50% | Setelah klien menyetujui penawaran | Saat memesan sesi | Setelah admin memverifikasi, **langsung disalurkan ke arsitek**; proyek dimulai / chat dibuka |
| Pelunasan 50% | Setelah arsitek menandai selesai **dan klien mengonfirmasi** | Saat konsultasi ditutup | **Ditahan admin** sampai klien mengonfirmasi selesai, lalu disalurkan ke arsitek |

Alur proyek: penawaran disetujui → DP → verifikasi → DP disalurkan → proyek aktif → progres (FR-07) → arsitek menandai selesai → klien mengonfirmasi → pelunasan → verifikasi → pelunasan disalurkan → selesai.

**Perlindungan klien:** Pelunasan tidak dibayar sebelum klien mengonfirmasi selesai. Jika arsitek menghentikan pekerjaan, klien melapor dan pesanan berstatus **sengketa**. Admin memutuskan dan dapat menonaktifkan akun arsitek (FR-09 Samuel).

**Alasan:**
- Menahan seluruh dana sampai proyek selesai membuat arsitek tidak percaya pada platform dan berisiko meninggalkan proyek. DP yang langsung disalurkan memberi kepastian ke arsitek.
- Pelunasan yang ditahan melindungi klien.

**Konsekuensi teknis (usulan untuk Azra):**
- Enum jenis layanan (`project`, `consultation`) dan tahap pembayaran (`down_payment`, `settlement`).
- Status sengketa pada pesanan.
- Persentase DP di config (`teman_arsitek.payment.down_payment_percent = 50`).
- Penyaluran dana dicatat di `payouts` per tahap.

**Perbedaan dengan TA Azra:** Bab III dan diagram urutan Azra menulis *DP ditahan admin sampai proyek selesai*. Keputusan ini mengubahnya: **DP disalurkan setelah verifikasi**, dan yang ditahan hanya pelunasan. Azra perlu merevisi TA-nya, termasuk Bab IV (yang tadinya skema berbeda per jenis layanan).

**Belum ditentukan:**
1. ~~Kapan konsultasi berbayar dianggap "ditutup" (oleh arsitek, klien, atau keduanya) dan apakah chat terkunci sampai pelunasan masuk. Dijawab Sandro + Azra.~~ → K-15 P-06: hanya klien yang menutup, chat tidak dikunci menunggu pelunasan (menunggu persetujuan Sandro + Azra).
2. Aturan sengketa: batas waktu klien mengonfirmasi selesai, dan apa yang terjadi jika klien tidak merespons. Dijawab Azra.

---

## K-03 · Lokasi arsitek (CLAUDE.md §7.3, audit D3)

- **Tanggal:** 2026-12-03
- **Status:** Menunggu persetujuan Sandro (`Catalog`, pemilik `locations`)
- **Status pekerjaan:** Dikerjakan iterasi 4 (K-14): `locations` dan `architect_profiles.location_id` ada, form profil memakai pilihan lokasi, `city` diisi otomatis dari label lokasi (P-09). Profil lama tidak di-backfill.
- **Diputuskan oleh:** Samuel

**Keputusan:** Lokasi tetap dipakai sebagai **filter kota/kabupaten**, dengan daftar yang seragam.
1. Sandro membuat tabel **`locations`** (kota/kabupaten, dikelola admin sesuai FR-14 Sandro), dengan data awal Kota Bandung dan sekitarnya.
2. Samuel menambah **`architect_profiles.location_id`** (nullable, FK ke `locations.id`) lewat **migrasi baru** di modul `Architect`. Timestamp migrasi ini harus **setelah** migrasi `locations`.
3. Di form profil arsitek, isian teks "Kota domisili" diganti menjadi pilihan dari `locations`. Lokasi tetap wajib sebelum mengajukan verifikasi.
4. Kolom `city` dipertahankan sementara untuk data lama. Setelah datanya dipetakan ke `location_id`, kolom itu dihapus lewat migrasi baru (bukan dengan mengedit migrasi lama).
5. Desain tidak punya kolom lokasi sendiri. Filter lokasi desain mengikuti lokasi arsitek pembuatnya.

**Alasan:** Walaupun konsultasi dan pembayaran online, proyek rumah tetap melibatkan survei lahan, aturan bangunan daerah (PBG, KDB/KLB), dan harga material setempat. FR-03 Sandro dan batasan wilayah Bandung dan sekitarnya mensyaratkannya, dan FR-05 Samuel memuat kota domisili. Teks bebas tidak bisa difilter dengan akurat.

**Urutan kerja:** Pertama, PR Sandro membuat `locations` + seeder lokasi. Kedua, PR Samuel menambah `location_id` dan mengganti form profil. Pencarian admin (FR-07) ikut memakai nama lokasi.

**Catatan filter pencarian (FR-02–FR-06 Sandro), untuk referensi:**
- Filter yang dipakai: kata kunci, lokasi, kategori, rentang harga min–maks, serta urutan termurah/termahal/terbaru.
- Harga minimum yang lebih besar dari maksimum menghasilkan pesan galat.
- Hanya arsitek `publiclyVisible()` yang muncul.
- Filter rating, keahlian, dan jarak/peta **tidak** dibuat sekarang.

---

## K-04 · Desain vs portofolio (CLAUDE.md §7.4, audit D4 + D11)

- **Tanggal:** 2026-12-03
- **Status:** Menunggu persetujuan Sandro (`Catalog`) dan Azra (`Booking`)
- **Diputuskan oleh:** Samuel

**Keputusan:** **Dua entitas terpisah.**

| Entitas | Pemilik | Isi | Ditinjau admin | Harga/kategori |
|---|---|---|---|---|
| `portfolios` + `portfolio_images` | Samuel (`Portfolio`) | Karya yang sudah dikerjakan: judul, deskripsi, jenis bangunan, tahun, lokasi, gambar | Ya (pending/approved/rejected, FR-14 Samuel) | Tidak |
| `designs` + `design_images` | Sandro (`Catalog`) | Katalog desain rumah yang bisa dicari dan dipesan klien: kategori, galeri, rentang harga | Tidak wajib (bisa ditambah Sandro sebagai moderasi konten FR-14) | Ya |

- Pesanan (`bookings`, Azra) merujuk ke **arsitek** (`architect_profiles.id`) dan **desain/layanan** dari `Catalog` (lihat K-05), **bukan** ke portofolio.
- Profil publik arsitek (FR-15 Samuel) menampilkan portofolio yang disetujui. Sandro menyuplai tab "Layanan dan Harga" serta "Desain" (FR-08 Sandro) ke halaman yang sama.

**Alasan:** Sesuai FR ketiga TA dan wireframe dasbor arsitek Sandro (menu "Portofolio" dan "Desain Rumah" terpisah). Pembagian tanggung jawab TA tetap bersih: bukti karya terverifikasi (Samuel), katalog dan harga (Sandro), pesanan (Azra).

**Dampak dokumen:**
- ERD Sandro dan Azra perlu direvisi: `M_PORTOFOLIO` dipecah menjadi portofolio (tanpa harga) dan desain (dengan kategori + harga), dan `M_ORDER.id_portofolio` diganti.
- Nama tabel mengikuti CLAUDE.md §3a (lihat K-11).

---

## K-05 · Paket arsitek dan dasar harga pesanan (CLAUDE.md §7.5, audit D5)

- **Tanggal:** 2026-12-03
- **Status:** Menunggu persetujuan Sandro (`Catalog`) dan Azra (`Booking`)
- **Diputuskan oleh:** Samuel

**Keputusan:** Setelah klien memilih arsitek, profil arsitek menampilkan **paket milik arsitek tersebut**, mengikuti wireframe Figma Samuel. Paket dikelola arsitek di `Catalog` (tabel `services`, FR-08/FR-12 Sandro).

| Jenis paket | Harga di paket | Dasar tagihan |
|---|---|---|
| Tanya Singkat (gratis) | — | — (dijawab sistem, ada batas, K-01) |
| Konsultasi berbayar | **Tetap** (diisi arsitek) | Harga paket → DP 50% + pelunasan 50% |
| Paket proyek (mis. denah 2D, desain 3D, gambar kerja) | **"Mulai dari" / rentang**, sebagai acuan | **Penawaran final arsitek** di `Booking` |

Alur paket proyek:
1. Klien memilih paket dan mengisi kebutuhan (lokasi lahan, luas, perkiraan anggaran, catatan).
2. Arsitek menerima dan mengirim **penawaran**: nominal, lingkup, jadwal. Arsitek juga bisa menolak dengan alasan (FR-03/FR-04 Azra).
3. Klien menyetujui penawaran.
4. DP 50% dihitung dari nominal penawaran (K-02).

**Alasan:** TA Sandro menyatakan rentang harga bersifat indikatif dan bukan penawaran resmi. Bab IV Azra menyatakan pembayaran proyek berdasarkan penawaran yang disepakati. Konsultasi cukup memakai harga tetap karena lingkupnya jelas.

**Pembagian modul:**
- `Catalog` (Sandro): data paket (jenis, nama, deskripsi, harga tetap atau "mulai dari").
- `Booking` (Azra): pesanan, kebutuhan klien, penawaran arsitek, persetujuan klien. Merujuk `architect_profiles.id` + `services.id`.
- `Payment` (Azra): tagihan DP/pelunasan.

**Ide opsional (belum diputuskan):** biaya konsultasi berbayar menjadi potongan harga paket proyek jika klien melanjutkan dengan arsitek yang sama.

**Belum ditentukan:** apakah penawaran boleh di luar rentang "mulai dari" paket. Usulan: boleh, rentang hanya acuan. Dijawab Sandro + Azra.

---

## K-06 · Akun demo (CLAUDE.md §3a, audit D6)

- **Tanggal:** 2026-12-03
- **Status:** Final (seeder `Auth` dan `Architect` milik Samuel; mengikuti aturan CLAUDE.md yang disepakati tim)
- **Diputuskan oleh:** Samuel

**Keputusan:** Tambahkan tiga akun standar CLAUDE.md dan seragamkan semua sandi demo menjadi **`password123`**.

| Akun | Peran | Kondisi |
|---|---|---|
| `admin@temanarsitek.test` | admin | aktif |
| `arsitek@temanarsitek.test` | architect | aktif, profil **lengkap + terverifikasi** (siap dipakai `Catalog`/`Booking`) |
| `klien@temanarsitek.test` | client | aktif |
| `klien1–5@`, `arsitek1–5@temanarsitek.test`, `klien.nonaktif@`, `arsitek.nonaktif@` | sesuai nama | tetap ada untuk menguji status (arsitek1 terverifikasi, arsitek2 menunggu, arsitek3 ditolak, arsitek4 draf sebagian, arsitek5 draf kosong, nonaktif) |

- `admin@example.com` dan `test@example.com` dihapus dari seeder. `ADMIN_EMAIL`/`ADMIN_PASSWORD` di `.env.example` disesuaikan.
- Modul lain memakai akun ini dan tidak membuat akun demo sendiri.
- Seeder tetap aman dijalankan ulang (tidak menimpa akun atau profil yang sudah ada).

**Alasan:** Mematuhi CLAUDE.md §3a tanpa kehilangan data uji status verifikasi yang dipakai laporan iterasi 2.

**Dikerjakan di:** Fase C, langkah penyusunan seeder per modul. Ikut diperbarui: `SeederTest`, `docs/PANDUAN-TIM.md`, `docs/laporan/iterasi-2-ringkasan.md` (bagian data uji), README.

---

## K-07 · Konvensi nama rute dan URL API (CLAUDE.md §2, audit D7)

- **Tanggal:** 2026-12-03
- **Status:** Final untuk rute milik Samuel. Rute baru Sandro/Azra wajib mengikuti CLAUDE.md §2.
- **Diputuskan oleh:** Samuel

**Keputusan:**
1. **Fase C (restrukturisasi):** nama rute dan URL yang sudah ada **tidak berubah**. File rute hanya dipindah ke `app/Modules/<Modul>/routes/`.
2. **Rute baru** semua modul langsung memakai konvensi: nama `<modul-kebab>.<sumber>.<aksi>`, API `/api/v1/<modul-kebab>/...`.
3. **Rute lama Samuel** dipindah ke konvensi baru pada iterasi portofolio. URL `/api/v1/...` ditambahkan, URL lama tetap berfungsi sementara sampai koleksi Postman, `PANDUAN-TIM.md`, dan slot menu tim diperbarui, lalu dihapus.

**Alasan:** Restrukturisasi harus bebas perubahan perilaku agar mudah di-review dan diverifikasi dengan jumlah test yang sama. Penggantian nama dipisah supaya penyebab kegagalan mudah dilacak.

**Catatan untuk tim:** Slot menu "Segera hadir" di `partials/admin-sidebar` dan `layouts/architect` untuk `admin.orders`, `admin.payments`, `admin.service-packages`, dan `admin.reports` masih memakai nama rute lama; saat Sandro/Azra membuat rute baru dengan konvensi, nama di slot itu diperbarui di PR yang sama (perubahan `Shared`, perlu review ketiganya). Iterasi 4 (K-14): `admin.service-packages` dihapus dari sidebar karena paket dikelola arsitek; slot katalog memakai `catalog.admin.*`. Slot `architect.portfolios` dan `architect.public-preview` sudah diganti oleh rute nyata `portfolio.index` dan `architect.public.preview` pada iterasi 3 (K-13).

---

## K-08 · Kode lama yang tidak dipakai (audit D8, C1, C2, C17)

- **Tanggal:** 2026-12-03
- **Status:** Final. Sandro dan Azra diberi tahu lewat deskripsi PR restrukturisasi (mockup mereka bisa diambil dari riwayat git).
- **Diputuskan oleh:** Samuel

**Keputusan:** Hapus semua view lama yang tidak dirutekan, dalam **satu commit terpisah** di Fase C:
- `resources/views/layout/` (8 berkas `.php` mentah + `index.blade.php`)
- `admin/manajemenuser`, `admin/manajemenArsitek`, `arsitek/dashboard`, `arsitek/arsitek`, `welcome`
- `admin/manajemenpemesanan`, `admin/manajemenpembayaran` (mockup Azra), `admin/paketjasa` (mockup Sandro), `admin/laporan`

Hash commit penghapusan dicatat di bawah ini setelah dibuat, supaya isinya bisa diambil kembali dengan `git show <hash>^:<path>`.

**Tidak dihapus:** halaman publik yang dirutekan (`user/*`, dipindah ke modul Sandro), aset di `public/`, migrasi apa pun.

**Alasan:**
- Menutup risiko keamanan (PHP mentah dengan `mysqli` yang bisa diakses lewat htdocs XAMPP).
- Membuat `pint --test` bersih untuk view.
- Memenuhi aturan "tidak ada kode mati" (CLAUDE.md §4).

**Commit penghapusan:** `04d9964` (`[Shared] hapus view lama yang tidak dipakai (K-08)`)

---

## K-09 · Kolom lama `users` dan Sanctum (audit D9, C12, C13)

- **Tanggal:** 2026-12-03
- **Status:** Final (tabel `users` milik Samuel). Migrasi: **Siap dijalankan (migrasi dibuat; dijalankan Samuel)**: `app/Modules/Auth/database/migrations/2026_12_03_100000_drop_legacy_profile_columns_from_users.php`
- **Diputuskan oleh:** Samuel

**Keputusan:**
1. Delapan kolom lama yang tidak dipakai (`phone`, `address`, `skills`, `portfolio`, `hourly_rate`, `experience_years`, `certifications`, `bio`) dihapus lewat **migrasi baru** di modul `Auth`, beserta `down()` yang mengembalikannya. Cast `skills` dan `hourly_rate` di model `User` ikut dihapus.
2. Waktunya: **awal iterasi portofolio Samuel**, setelah PR restrukturisasi di-merge dan **sebelum** Sandro/Azra menulis kode yang membaca `users`. Bukan di Fase C, karena itu perubahan skema.
3. Sebelum migrasi dijalankan di database bersama, periksa dulu bahwa kolom tersebut tidak berisi data penting.
4. Sanctum dan tabel `personal_access_tokens` **dibiarkan**. Login API tetap memakai `users.api_token` (SHA-256, satu token per akun).

**Alasan:** Data profil arsitek ada di `architect_profiles`, dan harga ada di `Catalog`. Kolom ganda di `users` berisiko diisi keliru oleh anggota tim. Menghapus Sanctum tidak memberi manfaat yang sebanding dengan risikonya.

**Catatan untuk tim (sampai migrasi dijalankan):** jangan membaca atau menulis kedelapan kolom tersebut.

---

## K-10 · Persiapan repo (audit D10)

- **Tanggal:** 2026-12-03
- **Status:** Final
- **Diputuskan oleh:** Samuel

**Keputusan:**
1. Satu commit persiapan langsung ke `main` (sebelum proteksi branch aktif): `CLAUDE.md`, `.github/CODEOWNERS`, ketiga PDF TA di `docs/ta/` dengan nama sesuai CLAUDE.md §1.
2. Branch `samuel`, `azra`, `sandro` dibuat dari commit itu dan di-push.
3. `docs/audit.md` dan `docs/decisions.md` masuk lewat PR `samuel → main`.
4. `PROMPT-LANJUTAN_1.md` tidak di-commit (catatan pribadi Samuel; dimasukkan ke `.git/info/exclude`).

**Belum lengkap:** username GitHub Azra dan Sandro belum diisi di `.github/CODEOWNERS` (masih `@USERNAME_AZRA`, `@USERNAME_SANDRO`). Selama placeholder ada, GitHub mengabaikan baris tersebut, sehingga review Code Owners untuk modul mereka belum berlaku. **Samuel mengisinya** sebelum mengaktifkan proteksi `main`.

---

## K-11 · Nama tabel: ERD TA vs CLAUDE.md §3a (audit D11)

- **Tanggal:** 2026-12-03
- **Status:** Menunggu persetujuan Sandro dan Azra (rekomendasi diterapkan atas permintaan Samuel untuk melanjutkan)
- **Diputuskan oleh:** Samuel

**Keputusan:** Nama tabel di kode mengikuti **CLAUDE.md §3a** (bahasa Inggris, jamak, snake_case), bukan ERD lama (`M_USER`, `M_ARSITEK`, `M_PORTOFOLIO`, `M_ORDER`, `M_PEMBAYARAN`, `M_CHAT`, `M_PESAN`, `M_PENCARIAN`, `T_HASIL_PENCARIAN`, `T_MELIHAT`). Sandro dan Azra memperbarui ERD di TA masing-masing agar sesuai dengan K-01 sampai K-05:

| ERD lama | Tabel kode | Pemilik |
|---|---|---|
| `M_USER` | `users` | Samuel |
| `M_ARSITEK` | `architect_profiles` | Samuel |
| `M_PORTOFOLIO` | `portfolios` + `portfolio_images` (Samuel) **dan** `designs` + `design_images` (Sandro), lihat K-04 | Samuel / Sandro |
| (kolom kategori, kota) | `categories`, `locations` (K-03) | Sandro |
| (paket di wireframe) | `services` (K-05) | Sandro |
| `M_CHAT`, `M_PESAN` | `consultations`, `consultation_messages` (K-01) | Sandro |
| (ulasan, favorit) | `reviews`, `favorites` | Sandro |
| `M_ORDER` | `bookings` (+ penawaran, K-05) | Azra |
| `M_PEMBAYARAN` | `payments` (jenis layanan + tahap, K-02), `payouts` | Azra |
| (progres) | `project_progress` | Azra |
| `M_PENCARIAN`, `T_HASIL_PENCARIAN` | tidak dibuat; riwayat pencarian di luar FR | — |
| `T_MELIHAT` | tidak dibuat sekarang; jika Sandro butuh statistik "jumlah tampilan" dasbor arsitek, didaftarkan dulu di CLAUDE.md §3a | Sandro |

**Alasan:** Satu konvensi untuk satu database bersama. ERD lama berasal dari kode lain dan bertentangan dengan K-01 sampai K-05 (portofolio berharga, pembayaran tanpa tahap, tanpa lokasi/kategori).

---

## K-12 · Pengerjaan modul Sandro dan Azra oleh Samuel (CLAUDE.md §1, §3.4)

- **Tanggal:** 2026-12-03
- **Status:** Disetujui
- **Diputuskan oleh:** Samuel, dengan izin Sandro dan Azra (menurut Samuel)

**Keputusan:** Untuk menyelesaikan platform sampai semua fitur dapat dijalankan, Samuel (dibantu Claude Code) mengerjakan juga modul milik Sandro (`Catalog`, `Search`, `Consultation`, `Engagement`) dan Azra (`Booking`, `Payment`, `ProjectProgress`). Kepemilikan modul **tidak berubah**: Sandro dan Azra tetap pemilik dan penanggung jawab modulnya untuk TA, me-review PR yang menyentuh modulnya (CODEOWNERS), dan boleh mengubah apa pun di dalamnya.

**Aturan pelaksanaan:**
1. Setiap modul dikerjakan dalam iterasi tersendiri dengan rencana di `docs/plans/`, commit bertag modul (`[Booking] ...`), dan README modul + `docs/testing/<Modul>.md` diisi agar pemilik bisa memakainya untuk laporan.
2. Batas antarmodul (§3) tetap berlaku: tulis lewat Service pemilik, status lintas modul lewat event.
3. Pekerjaan masuk `main` hanya lewat PR yang di-review pemilik modul.

---

## K-13 · Iterasi 3: portofolio, profil publik arsitek, dan dashboard admin

- **Tanggal:** 2026-12-03
- **Status:** Final (modul milik Samuel: `Portfolio`, `Architect`, `AdminDashboard`). Perubahan `Shared` (layout publik, menu arsitek, `DemoPng`, sidebar admin) menunggu review Sandro dan Azra di PR `samuel` ke `main`.
- **Diputuskan oleh:** Samuel (rencana `docs/plans/2026-12-03-iterasi3-portofolio-profil-publik-admin.md`)

**Keputusan perencana:**

| # | Keputusan | Alasan |
|---|---|---|
| P-01 | Arsitek berperan `architect` dan akun aktif boleh menambah portofolio, apa pun status verifikasinya. Portofolio tampil publik jika `approved` **dan** arsiteknya `publiclyVisible()`. | UC-07 hanya mensyaratkan login sebagai arsitek; pratinjau menampilkan arsitek Draft yang sudah punya portofolio; admin meninjau profil dan portofolio sebelum verifikasi. |
| P-02 | Portofolio bisa diubah atau dihapus pada status apa pun. Setiap perubahan (data atau gambar) mengembalikan status ke `pending`, mengosongkan `rejection_reason`, `reviewed_at`, `reviewed_by`, dan mengisi ulang `submitted_at`. | Sama dengan aturan profil. Konten publik selalu konten yang sudah ditinjau. |
| P-03 | Alasan penolakan disimpan di `portfolios.rejection_reason` (+ `reviewed_at`, `reviewed_by`, `submitted_at`), bukan tabel log. | ERD TA (Tabel 3.13) tidak punya log portofolio; hanya alasan terakhir yang ditampilkan. |
| P-04 | Nama kolom mengikuti ERD TA: `portfolios.architect_id` (FK `architect_profiles.id`), `portfolio_images.image_url` (path relatif disk `public`), `caption`, `sort_order`. | Konsisten dengan TA dan tabel Samuel yang sudah ada. |
| P-05 | `building_type` memakai enum PHP `BuildingType` (6 nilai) yang disimpan sebagai `string(80)`, bukan enum DB. Deskripsi opsional. | Nilai baru tidak butuh migrasi. |
| P-06 | Gambar minimal 1, maksimal `portfolio.max_images` (10). Gambar dengan `sort_order` terkecil menjadi sampul. Ubah = pertahankan gambar lama, hapus yang dicentang (`remove_image_ids[]`), tambah gambar baru di akhir. Tanpa pengurutan ulang. | YAGNI. |
| P-07 | Hanya portofolio `pending` yang bisa diputuskan admin, dengan `lockForUpdate` seperti `VerificationService`. Admin boleh menyetujui portofolio arsitek yang belum terverifikasi. | Mencegah keputusan ganda; publikasi tetap dijaga P-01. |
| P-08 | Moderasi admin: daftar (tab + cari), halaman tinjau, Setujui atau Tolak (modal alasan). Tanpa tombol setujui langsung di daftar. | Admin melihat semua gambar sebelum memutuskan. |
| P-09 | Rute baru bernama `<modul-kebab>.<sumber>.<aksi>`; API `/api/v1/<modul-kebab>/...` tanpa nama rute. `admin.dashboard` tetap; placeholder `admin.portfolios` diganti `admin-dashboard.portfolios.index` (URI `/admin/portofolio`). | K-07.1-2. |
| P-10 | Penggantian nama rute lama Samuel (K-07.3) ditunda ke iterasi terpisah. | Memisahkan penyebab kegagalan. |
| P-11 | Profil publik: daftar `/arsitek`, profil `/arsitek/{id}`, detail portofolio `/portofolio/{id}`, pratinjau milik sendiri `/arsitek/halaman-publik`. Tanpa cari/filter/urut (milik Sandro). Urutan daftar: portofolio disetujui terbanyak, lalu nama. | `docs/ui-profil-arsitek.md`. |
| P-12 | Galeri publik memakai CSS `scroll-snap`, tanpa JavaScript carousel. | Tanpa dependensi baru. |
| P-13 | Titik perluasan profil publik = kontrak `Architect\Contracts\PublicProfileSlots` (slot `layanan-harga`, `ulasan`, `profil-aksi`, `kartu-harga`), bukan `@stack`. `profil-aksi` kosong = tombol nonaktif "Segera hadir"; slot lain kosong = bagian disembunyikan. | `@stack` tidak bisa diisi modul lain yang tidak ikut dirender; Catalog cukup mendaftar view di provider-nya. |
| P-14 | Telepon arsitek tampil di profil publik web hanya untuk pengguna yang sudah masuk; API publik tidak pernah mengirim `phone`. | Privasi. |
| P-15 | Dashboard: kartu ringkasan, grafik batang CSS pendaftaran 6 bulan (`admin_dashboard.registration_months`), arsitek per status, antrean gabungan (arsitek dan portofolio menunggu, terlama dulu, maks `admin_dashboard.queue_limit` = 6). Tanpa library grafik. | Gambar 3.18; tanpa dependensi baru. |
| P-16 | Generator PNG demo dipindah ke `Shared\Support\DemoPng`; layout publik baru `shared::layouts.public`. Keduanya perubahan `Shared`. | DRY; halaman publik butuh token panel tanpa bentrok dengan `style/style.css` lama. |
| P-17 | `docs/testing/<Modul>.md` dibuat untuk `Portfolio`, `AdminDashboard`, `Architect` (baris FR iterasi ini saja); FR-01 sampai FR-09 tidak di-backfill. | DoD berlaku per FR yang dikerjakan. |

**Keputusan pengendali saat implementasi (mengubah perilaku dari rencana):**
1. **Unggahan melebihi `post_max_size`:** ditolak `ValidatePostSize` (413) sebelum sesi dimulai, sehingga pesan galat yang di-flash tidak akan tersimpan. Web menampilkan halaman 413 berbahasa Indonesia dengan tautan kembali; API menjawab JSON 413.
2. **Menu mobile halaman publik:** nav berbasis CSS saja (melipat ke bawah) di `public.css`, tanpa mengubah `panel.js` (terikat ke shell admin). Tidak ada tombol hamburger di halaman publik.

**Catatan untuk tim:** Sandro mengisi profil publik lewat `PublicProfileSlots`; Azra memakai event `ArchitectVerified` dan `PortfolioApproved` serta `ArchitectProfile::publiclyVisible()`. Detail di `docs/PANDUAN-TIM.md`.

---

## K-14 · Iterasi 4: katalog, pencarian, dan beranda

- **Tanggal:** 2026-12-04
- **Status:** Menunggu persetujuan Sandro (`Catalog`, `Search`); dikerjakan Samuel atas dasar K-12. Perubahan `Shared` (menu arsitek, menu publik, sidebar admin) menunggu review Samuel, Sandro, dan Azra; perubahan `Architect` (K-03, kontrak slot) di-review Samuel.
- **Diputuskan oleh:** Samuel (rencana `docs/plans/2026-12-03-iterasi4-katalog-pencarian.md`)

**Keputusan perencana:**

| # | Keputusan | Alasan |
|---|---|---|
| P-01 | Desain **tidak** melalui persetujuan admin sebelum tampil. Arsitek memilih status `draft` atau `published`; admin bisa **menyembunyikan** desain terbit dengan alasan (`hidden`) dan memulihkannya. Desain tampil publik jika `published` **dan** arsiteknya `publiclyVisible()`. | K-04 ("tidak wajib"); FR-14 TA "memoderasi konten" dipenuhi dengan takedown; arsitek sudah diverifikasi sebelum tampil. |
| P-02 | Arsitek berperan `architect` dan akun aktif boleh mengelola desain dan paket apa pun status verifikasinya (sama P-01 iterasi 3); visibilitas publik tetap dijaga scope. | Konsisten dengan portofolio; arsitek bisa menyiapkan katalog sebelum diverifikasi. |
| P-03 | Rentang harga desain (`price_min`, `price_max`, wajib, rupiah bulat) = **perkiraan biaya jasa desain** untuk desain itu, bukan biaya bangun; ditampilkan "Mulai dari Rp X" di kartu dan rentang penuh di detail + catatan "Harga bersifat indikatif dan bukan penawaran resmi." | TA batasan masalah (harga indikatif); K-05 (penawaran final di `Booking`). Label bisa diganti Sandro tanpa ubah skema. |
| P-04 | Spesifikasi desain opsional: `building_area`, `land_area` (m²), `floors`, `bedrooms`, `bathrooms`. Desain **tidak** punya kolom lokasi; filter lokasi desain = lokasi arsitek (K-03.5). | UC-08 (judul, kategori, lokasi, harga, deskripsi, foto); ERD TA tidak terbaca di teks. |
| P-05 | Tabel `services` dipakai apa adanya (K-11), model bernama `ServicePackage` (`$table = 'services'`) agar tidak rancu dengan folder `Services/`. Kolom: `type` (`consultation`/`project`), `name`, `description`, `price_min`, `price_max` (nullable), `is_active`. Konsultasi = harga tetap (`price_max` wajib kosong); proyek = "Mulai dari" (`price_max` kosong) atau rentang. Maks `catalog.max_packages_per_architect` (10) paket per arsitek. | K-05. |
| P-06 | `locations`: `name` tanpa awalan ("Bandung") + `type` (`kota`/`kabupaten`) + `province`; label tampilan "Kota Bandung". Unik (`type`, `name`). `categories`: `name` unik + `slug` unik (diperbarui saat nama diubah) + `description`. | Kota & Kabupaten Bandung/Bogor/Bekasi dst. bernama sama; slug dipakai di query string pencarian. |
| P-07 | Data acuan lokasi & kategori dimasukkan oleh **migrasi data** yang memanggil `LocationSeeder` + `CategorySeeder` (idempoten). Seeder yang sama juga dipanggil `DatabaseSeeder`. Konsekuensi: setiap DB test sudah berisi data acuan — test tidak boleh mengasumsikan tabel kosong. | `db:seed` dilarang di DB bersama (CLAUDE.md §3a); tanpa data acuan form profil/desain tidak bisa dipakai di sana. Sekaligus menjawab urutan seeder: lokasi sudah ada sebelum `ArchitectProfileSeeder`, jadi urutan §3a (Auth → Architect → Catalog → Portfolio) tetap. |
| P-08 | Timestamp migrasi iterasi ini `2026_12_03_3000xx` (sesudah migrasi iterasi 3). `locations`/`categories` tidak dibuat "paling awal" secara harfiah karena belum ada tabel lama yang merujuknya; migrasi Architect `location_id` diberi timestamp sesudah `locations`. | CLAUDE.md §3a.3 (urutan FK) terpenuhi; migrasi lama tidak diedit. |
| P-09 | K-03: form profil mengganti input teks "Kota domisili" dengan pilihan `location_id` (wajib sebelum mengajukan). `ArchitectProfileService` menyalin label lokasi ke `city` saat disimpan (denormalisasi sementara) sehingga tampilan/pencarian admin yang memakai `city` tidak berubah. Profil lama tanpa `location_id` tidak di-backfill otomatis (seeder demo saja); ganti nama lokasi oleh admin tidak menyalin ke `city`. | K-03.3–4; migrasi tidak boleh membaca tabel modul lain dengan query mentah (§3.2). |
| P-10 | Kontrak `PublicProfileSlots` ditambah `eagerLoad(string $relation)` / `eagerLoads()`; `PublicArchitectService` menerapkannya di daftar, profil, dan `cardQuery()` (query kartu yang dipakai ulang `Search`). Catalog mendaftarkan `activeServices`. Bagian desain di profil memakai view composer Catalog (satu query per halaman profil). | Slot `kartu-harga` dirender per kartu; tanpa eager load terjadi N+1 dan test `preventLazyLoading` iterasi 3 gagal. |
| P-11 | Relasi lintas modul ditambahkan langsung di `ArchitectProfile` (`location`, `designs`, `publishedDesigns`, `servicePackages`, `activeServices`), sama seperti relasi `portfolios` iterasi 3. | Membaca lewat relasi Eloquent diizinkan (§3.2); Samuel pemilik `Architect`. |
| P-12 | Pencarian publik (tamu boleh) di `/cari`, dengan tab **Desain** (default) dan **Arsitek**. Desain: kata kunci pada judul, deskripsi, nama arsitek. Arsitek: kata kunci pada nama & keahlian; kategori = punya desain terbit di kategori itu; harga = punya paket aktif di rentang. Semua filter AND. | FR-02 "desain dan arsitek"; §2.2.3; BPMN to-be menampilkan hasil sebelum login. UC-02 menyebut klien login, tetapi pembatasan itu tidak menambah nilai untuk pencarian katalog publik. |
| P-13 | Filter harga = **irisan rentang**: desain cocok jika `price_max >= harga_min` dan `price_min <= harga_max`; paket memakai `[price_min, COALESCE(price_max, price_min)]`. Urutan: `newest` (`published_at` desc), `price_asc` (`price_min` asc), `price_desc` (`price_max` desc); arsitek diurutkan dengan harga mulai terendah paket aktif (tanpa paket di akhir), `newest` = profil terbaru. Pemecah seri `id` desc. | Rentang indikatif; hasil deterministik untuk test. |
| P-14 | Parameter query pencarian berbahasa Inggris: `q`, `location` (id), `category` (slug), `min_price`, `max_price`, `sort` (`newest`/`price_asc`/`price_desc`), `type` (`designs`/`architects`). Input harga menerima "Rp 150.000.000" (karakter non-digit dibuang sebelum validasi). Galat validasi web → kembali ke `/cari` tanpa parameter dengan pesan + isian lama (tanpa loop redirect). | Konsisten dengan API; UC-02 A1. |
| P-15 | `/gallery` (rute `gallery`) dialihkan permanen ke `/cari`; beranda `/` ditulis ulang dengan `shared::layouts.public` (hero + form cari, kategori, desain terbaru, ajakan ke daftar arsitek). `rumah`, `denah`, `desaininterior`, `tentangkami` **tidak diubah** (masih layout lama; ditinjau Sandro). Menu publik "Galeri Desain" diganti "Cari Desain" → `search.index`. | K-07.1 (URL & nama rute lama tetap); ruang lingkup. |
| P-16 | Admin mengelola kategori, lokasi, dan moderasi desain dari rute milik `Catalog` (`catalog.admin.*`, URI `/admin/kategori`, `/admin/lokasi`, `/admin/desain`) dengan `shared::layouts.admin`. Hapus kategori/lokasi yang masih dipakai ditolak dengan pesan (FK `restrictOnDelete` sebagai pengaman). Slot sidebar "Paket Jasa" (`admin.service-packages`) dihapus karena paket dikelola arsitek (K-05). | CLAUDE.md §1.1 (FR-14 Sandro → `Catalog`); §3.1. |
| P-17 | Penyimpanan gambar desain memakai kelas Catalog sendiri (`DesignImageStorage`), bukan `PortfolioImageStorage`. Format rupiah di `Catalog\Support\Rupiah` (calon dipindah ke `Shared` bila Azra butuh). | Batas modul (§3.4); perubahan `Shared` minimal. |
| P-18 | Paket boleh dihapus permanen pada iterasi ini (belum ada `bookings`). Saat `Booking` merujuk `services.id`, Azra/Sandro mengganti hapus menjadi nonaktif. | YAGNI; dicatat di README dan PANDUAN. |

**Keputusan pengendali saat implementasi:**
1. **C9:** urutan `DatabaseSeeder` = Auth, Architect, Location, Category, CatalogDemo, Portfolio. Lokasi dan kategori sudah terisi migrasi data acuan, sehingga `LocationSeeder` dan `CategorySeeder` di `DatabaseSeeder` hanya menjamin keberadaan.
2. **C10:** `location_id` profil arsitek lama tidak di-backfill. Profil `verified` lama tanpa `location_id` tidak muncul pada filter lokasi sampai arsiteknya mengubah profil dan memilih lokasi.
3. **C7:** `Search` memakai `Catalog\Support\NormalizesRupiah` (baca lintas modul, §3.2); dicatat di README Catalog sebagai helper publik.

**Catatan untuk Sandro:** P-01, P-03, P-12, dan P-15 paling perlu dikonfirmasi untuk TA. Untuk Azra: paket ada di tabel `services` (model `ServicePackage`); pesanan merujuk `architect_profiles.id` + `services.id`, dan penghapusan paket harus diganti nonaktif saat `bookings` dibuat (P-18).

**Addendum review akhir iterasi 4:**
- **Berkas `Shared` yang diubah (perlu review ketiga pemilik):** `layouts/architect.blade.php` (menu arsitek), `layouts/public.blade.php` (menu publik Cari Desain), `partials/admin-sidebar.blade.php` (slot katalog admin), dan `components/icon.blade.php` (ikon `tag` dan `map-pin`). Pola rute id di bawah tidak menyentuh `Shared`.
- **Id rute besar:** semua parameter id numerik (`design`, `package`, `category`, `location`, `architectProfile`, `portfolio`, `user`) memakai `->where('<param>', '[0-9]{1,18}')` menggantikan `whereNumber`, sehingga id seperti `99999999999999999999` menghasilkan 404, bukan `TypeError` 500 saat dicocokkan ke bigint. Dipilih per rute (ganti mekanis di rute `Auth`-bebas milik `Catalog`, `Architect`, `Portfolio`, `AdminDashboard`) karena tanpa `Route::pattern` global yang bisa bentrok dengan modul lain; modul baru wajib memakai pola yang sama.
- **Filter daftar tidak valid:** `DesignIndexRequest`, `AdminDesignIndexRequest`, dan `AdminReferenceIndexRequest` mengalihkan ke halaman yang sama tanpa query string (sama seperti P-14), mencegah loop redirect.
- **Lain-lain:** nama kategori wajib memuat huruf atau angka (slug tidak boleh kosong); urutan `Location::ordered()` menaruh Kota sebelum Kabupaten secara portabel; ukuran halaman admin kategori/lokasi memakai `teman_arsitek.pagination.per_page`; keterangan foto desain disejajarkan dengan kunci gambar yang diunggah.

---

## K-15 · Iterasi 5: konsultasi, favorit, dan ulasan

- **Tanggal:** 2026-12-04
- **Status:** Menunggu persetujuan Sandro (`Consultation`, `Engagement`, perubahan kecil `Catalog` P-12); dikerjakan Samuel atas dasar K-12. P-05, P-06, dan kontrak `ConsultationBilling` juga menunggu Azra (`Payment`). Perubahan `Shared` menunggu review ketiga pemilik; perubahan `Architect` (kontrak slot, relasi `reviews`, resource) di-review Samuel.
- **Diputuskan oleh:** Samuel (rencana `docs/plans/2026-12-04-iterasi5-konsultasi-ulasan.md`)
- **Menjawab:** K-01 "Belum ditentukan" 1–2 (P-02, P-03) dan K-02 "Belum ditentukan" 1 (P-06).

**Keputusan perencana:**

| # | Keputusan | Alasan |
|---|---|---|
| P-01 | **Tanya Singkat** = klien memilih **topik** (`QuickTopic`, 6 nilai) + menulis pertanyaan; sistem langsung menjawab dengan template topik itu (tanpa pencocokan kata kunci). Disimpan sebagai `consultations.type = quick`, status `answered`, berisi 2 pesan (pertanyaan klien + jawaban `system`). Arsitek opsional (`architect_id` nullable, diisi bila dibuka dari profil); bila arsitek punya paket konsultasi aktif, jawaban ditambah ajakan konsultasi berbayar dengan harganya. Tanya Singkat **tidak** masuk kotak masuk arsitek dan tidak bisa dibalas. | K-01 (dijawab sistem); jawaban deterministik dan bisa diuji; satu tabel untuk riwayat "Konsultasi Saya". |
| P-02 | Template jawaban disimpan di `config/teman_arsitek.php` (`consultation.quick_answers`), bukan tabel. Pengelolaan template oleh admin **ditunda** (butuh tabel baru yang harus didaftarkan di CLAUDE.md §3a lewat PR tiga pemilik). | K-01.2; YAGNI; tidak menambah tabel. |
| P-03 | Batas Tanya Singkat: **5 pertanyaan per klien per 30 hari bergulir** (`consultation.quick_limit`, `consultation.quick_period_days`), dihitung dari `consultations` jenis `quick` milik klien. Sisa kuota selalu ditampilkan. | K-01.1; per klien (bukan per arsitek) karena penjawabnya sistem. |
| P-04 | Konsultasi berbayar memakai paket `services` bertipe `consultation` yang aktif milik arsitek `publiclyVisible()` (K-05). Nama paket dan harga **disalin** ke `consultations.package_name`/`price` saat diajukan (`service_id` `nullOnDelete`), karena paket boleh diubah/dihapus (K-14 P-18). Satu klien hanya boleh punya **satu konsultasi terbuka** (`requested`/`awaiting_payment`/`active`) per arsitek. | Dasar tagihan DP tidak berubah setelah diajukan; mencegah pengajuan ganda. |
| P-05 | Alur status berbayar: `requested` → (arsitek) `rejected` dengan alasan **atau** diterima → `awaiting_payment` (jika `consultation.require_payment = true`, bawaan) / langsung `active` (jika `false`) → `active` → `completed`. Klien boleh membatalkan saat `requested`/`awaiting_payment` → `cancelled`. Kaitan `Payment`: kontrak `Consultation\Contracts\ConsultationBilling` (`findAwaitingPayment`, `markPaid`); listener `PaymentVerified` milik Azra (atau listener di `Consultation` setelah event itu ada) memanggil `markPaid`. **Sementara** `Payment` belum ada, admin punya tombol "Tandai DP diterima (sementara)" di `/admin/konsultasi` yang memanggil `markPaid` yang sama; tombol dan rutenya dihapus saat `Payment` dirilis. | K-01 (chat dibuka setelah pembayaran), K-02 (DP saat memesan sesi); demo tetap bisa berjalan ujung ke ujung; test mencakup kedua nilai flag. |
| P-06 | Hanya **klien** yang menutup konsultasi aktif ("Selesaikan konsultasi") → `completed` + event baru `ConsultationCompleted` (pemicu pelunasan untuk `Payment`). Chat **tidak** dikunci menunggu pelunasan; setelah `completed` percakapan hanya-baca. Konsultasi `active` tidak bisa dibatalkan (sengketa = alur Azra nanti). Event baru diusulkan masuk CLAUDE.md §3.6 lewat PR tiga pemilik (CLAUDE.md tidak diubah di iterasi ini). | K-02 (pelunasan ditahan sampai klien mengonfirmasi); menjawab K-02 "Belum ditentukan" 1. |
| P-07 | Pesan hanya bisa dikirim saat `active`. Pesan pengajuan klien disimpan sebagai pesan pertama (dibaca arsitek sebelum menerima). Status lain = hanya-baca dengan keterangan. | UC-04/UC-06; percakapan berbayar baru dibuka setelah DP. |
| P-08 | Chat: kirim pesan = form POST biasa (berfungsi tanpa JS) lalu kembali ke `#pesan-terakhir`; pembaruan = **polling** JS vanilla `public/js/consultation-chat.js` setiap `consultation.poll_interval_seconds` (10) ke rute web JSON `consultation.messages.index?after={id}` (sesi web, bukan API). Halaman menampilkan `consultation.messages_page_size` (50) pesan terakhir; pesan lebih lama lewat tautan "Muat pesan sebelumnya" (`?before={id}`). Tanpa websocket/dependensi baru. | Ruang lingkup; NFR keamanan (isi pesan disisipkan sebagai `textContent`). |
| P-09 | Belum-dibaca: kolom `client_last_read_message_id` dan `architect_last_read_message_id` (bawaan 0). Membuka chat atau polling menandai terbaca s.d. pesan terbaru. Jumlah belum-dibaca = pesan pihak lain (termasuk `system`) dengan `id` lebih besar. | Lebih tepat daripada stempel waktu (beberapa pesan dalam satu detik). |
| P-10 | Halaman admin `/admin/konsultasi` hanya menampilkan **metadata** (klien, arsitek, paket, harga, status, waktu), tidak menampilkan isi pesan. | Privasi percakapan. |
| P-11 | Favorit (FR-09) untuk **desain** dan **arsitek** (Gambar 3.12 "Simpan ke Favorit" di profil). Tabel `favorites` memakai dua FK nullable (`design_id`, `architect_id`, tepat satu terisi) — bukan polymorphic — agar `cascadeOnDelete` membersihkan favorit. Tambah = POST, hapus = DELETE, keduanya idempoten. Hanya klien; hanya target yang publik. Tombol favorit ada di detail desain dan profil arsitek, **tidak** di kartu daftar (menghindari N+1). Favorit yang targetnya tidak lagi publik tidak ditampilkan; jumlahnya disebut di halaman. | TA FR-09 + wireframe; integritas FK. |
| P-12 | Tombol favorit di halaman detail desain (milik `Catalog`) ditambahkan langsung lewat `@include('engagement::partials.favorite-button', ...)` karena `Catalog` dan `Engagement` sama-sama milik Sandro. | Tanpa membuat kontrak slot desain baru (YAGNI). |
| P-13 | Ulasan (FR-11) ditujukan ke **arsitek**; satu ulasan per klien per arsitek (unik), boleh diubah, tidak bisa dihapus klien. Kelayakan: klien punya konsultasi berbayar `completed` dengan arsitek itu — lewat kontrak bertag `Engagement\Contracts\ReviewEligibilityCheck` yang diimplementasikan `Consultation`; `Booking` cukup mendaftarkan implementasinya sendiri nanti. Rating bilangan bulat 1–5 + komentar wajib 10–1000 karakter. Arsitek **tidak** bisa membalas (tidak ada di TA). | TA FR-11; perluasan tanpa mengubah `Engagement`. |
| P-14 | Moderasi (FR-14): admin menyembunyikan ulasan dengan alasan / memulihkannya. Ulasan tersembunyi tidak ikut daftar publik dan rata-rata; penulisnya melihat alasan. Mengubah ulasan tersembunyi tidak memulihkannya. | Pola moderasi desain (K-14 P-01). |
| P-15 | Nama pengulas di publik disingkat: kata pertama + inisial kata terakhir ("Budi S."); satu kata tetap utuh. | Privasi klien. |
| P-16 | Rata-rata rating di kartu arsitek (daftar `/arsitek` dan tab Arsitek di `/cari`) lewat perluasan kontrak `PublicProfileSlots::extendCardQuery()` (`withAvg`/`withCount` pada `cardQuery()`) + slot baru `kartu-rating`; di profil lewat view composer slot `ulasan` (satu query ringkasan). Kartu desain tidak menampilkan rating; filter/urut berdasarkan rating tidak dibuat (K-03). | Tanpa N+1 dan tanpa kolom denormalisasi di tabel milik Samuel. |
| P-17 | Klien tidak punya panel; halaman klien ("Konsultasi Saya", "Favorit Saya", form konsultasi/ulasan) memakai `shared::layouts.public`, dan topbar publik mendapat menu klien (perubahan `Shared`). Arsitek: menu "Permintaan Konsultasi" di `layouts/architect`. Admin: "Konsultasi" dan "Moderasi Ulasan" di grup "Fitur tim lain". | Wireframe Gambar 3.13 ("Permintaan Masuk"); konsisten dengan layout yang ada. |
| P-18 | Slot `profil-aksi`: `Consultation` mendaftarkan "Ajukan Konsultasi" (hanya jika arsitek punya paket konsultasi aktif) + "Tanya Singkat"; `Engagement` mendaftarkan tombol favorit. Tamu melihat tautan ke login; pengguna masuk yang bukan klien melihat teks "Fitur ini untuk akun klien."; pratinjau milik sendiri menampilkan tombol nonaktif. | Gambar 3.12; UC-04 A2. |
| P-19 | Timestamp migrasi `2026_12_04_1000xx` (sesudah `2026_12_03_3000xx` iterasi 4). Tidak ada tabel baru di luar daftar CLAUDE.md §3a. | §3a.3. |

**Keputusan pengendali saat implementasi (mengubah perilaku dari rencana):**
1. **C4:** API pengajuan konsultasi mengembalikan 422 pada `service_id` (paket hilang, nonaktif, bukan paket konsultasi, atau arsitek tidak publik); rute web tetap 404 untuk arsitek yang tidak publik.
2. **C5/C8:** tombol "Beri ulasan" pada chat selesai baru aktif setelah rute ulasan ada (T9); view slot mengenali pratinjau lewat `request()->routeIs('architect.public.preview')` dengan urutan pratinjau → tamu → klien → "Fitur ini untuk akun klien.".
3. **C6:** gaya chat dan ulasan berada di stylesheet milik modul (`public/style/consultation-chat.css`, `public/style/engagement.css`), bukan di `public.css`/`panel.css` milik `Shared`.
4. **C7:** `.badge--info` ditambahkan ke `public/style/panel.css` (`Shared`) karena status `answered` memakainya.
5. **C9:** test `PublicProfileWebTest::test_action_slot_shows_coming_soon_when_empty` (modul `Architect`) memakai registri slot baru, sebab `Consultation` kini selalu mengisi `profil-aksi`.
6. **C10:** tidak ada `firstOrCreate`/`updateOrCreate` untuk kolom non-fillable; semua relasi dan penanda diisi `forceFill` (favorit, ulasan, pesan, seeder demo).
7. **C11:** agregat rating di-cast `(float)`/`(int)` agar tipe API sama di MySQL dan SQLite.
8. **C14:** `price` konsultasi = `ServicePackage::price_min`, `package_name` = `name`.
9. **C15:** tidak ada `POST /api/v1/engagement/favorites` polos; favorit lewat `GET favorites` + `POST`/`DELETE` per target.
10. **C16/C17:** parameter id memakai `->where('<param>', '[0-9]{1,18}')`; panjang alasan moderasi memakai `teman_arsitek.engagement.review_max_length`.

**Berkas `Shared` yang diubah di iterasi 5 (perlu review ketiga pemilik):**
- `layouts/public.blade.php`: menu klien di topbar ("Konsultasi Saya", "Favorit Saya") + penyesuaian `.public .topbar__user` di `public/style/public.css`.
- `components/icon.blade.php`: ikon `chat`, `heart`, `star`.
- `public/style/panel.css`: kelas `.badge--info`.
- `layouts/architect.blade.php`: menu "Permintaan Konsultasi".
- `partials/admin-sidebar.blade.php`: item "Konsultasi" dan "Moderasi Ulasan" (grup "Fitur tim lain").

**Berkas modul lain yang diubah:** `Architect` (kontrak `PublicProfileSlots::extendCardQuery()`, slot `kartu-rating`, relasi `reviews`, `PublicArchitectResource`, kartu arsitek; Samuel) dan `Catalog` (tombol favorit di `design-show.blade.php`, P-12; Sandro). Penyesuaian khusus test pada `tests/Feature/Auth/SeederTest.php`, `tests/Feature/Architect/PublicProfileSlotsTest.php`, `tests/Feature/Architect/PublicProfileWebTest.php`, dan `tests/Feature/Shared/PublicLayoutTest.php`.

**Usulan untuk CLAUDE.md §3.6 (PR terpisah, persetujuan tiga pemilik):** tambahkan event `ConsultationCompleted` pada daftar `Consultation` (saat ini `ConsultationRequested`, `ConsultationAnswered`). CLAUDE.md tidak diubah di iterasi ini.

**Catatan untuk Sandro:** P-01–P-03 (Tanya Singkat), P-11 (favorit dua jenis), dan P-13 (kelayakan ulasan) paling perlu dikonfirmasi untuk TA. **Untuk Azra:** kontrak `ConsultationBilling` (`findAwaitingPayment`, `markPaid`, `price`, DP 50%), event `ConsultationCompleted` sebagai pemicu pelunasan, dan rute sementara `consultation.admin.mark-paid` yang dihapus saat `Payment` rilis (P-05); `Booking` mendaftarkan `ReviewEligibilityCheck` sendiri untuk pesanan selesai (P-13). Detail di `docs/PANDUAN-TIM.md`.
