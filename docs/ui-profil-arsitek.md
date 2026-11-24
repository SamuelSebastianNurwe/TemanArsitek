# Spesifikasi UI: Daftar & Profil Arsitek (Publik)

Milik: Samuel (FR-15 / UC-10). Dikerjakan pada **iterasi 3**.
Referensi visual: screenshot Fiverr di `docs/referensi-ui/` (01-daftar.png s/d 06-lainnya.png).
Referensi ini hanya untuk **alur dan tata letak**. Jangan meniru merek, logo, warna, teks, atau lencana Fiverr (Top Rated, Level, dsb.).

## Prinsip utama: pengunjung langsung paham

Pengguna (calon klien, banyak yang awam) harus bisa menjawab 3 pertanyaan dalam beberapa detik:
1. **Siapa arsitek ini & apakah bisa dipercaya?** (foto, nama, lencana Terverifikasi, keahlian, kota, pengalaman)
2. **Seperti apa karyanya?** (gambar portofolio besar dan jelas)
3. **Apa langkah berikutnya?** (satu tombol utama yang jelas)

Aturan:
- Semua teks Bahasa Indonesia sehari-hari, tanpa istilah teknis. Contoh: "Pengalaman 7 tahun", bukan "experience_years: 7".
- Satu aksi utama per layar (tombol hijau). Aksi lain tampil sebagai tombol sekunder (garis/outline).
- Label selalu di atas nilainya (Kota → Bandung). Jangan pakai ikon tanpa teks.
- Hierarki jelas: judul besar, sub-judul sedang, isi normal. Jarak antarbagian lega.
- Setiap bagian yang bisa kosong punya **empty state** ramah, mis. "Arsitek ini belum menambahkan portofolio."
- Gambar pakai `loading="lazy"`, rasio tetap (mis. 4:3) supaya halaman tidak "melompat".
- Responsif sampai 360 px; aksen hijau; status pakai badge berwarna.
- Aksesibilitas: alt text gambar (pakai judul/caption portofolio), kontras cukup, bisa dipakai dengan keyboard.

## Halaman 1: Daftar Arsitek (`/arsitek`)

Grid kartu arsitek terverifikasi (4 kolom desktop, 2 tablet, 1 ponsel), dengan pagination.

**Pembagian dengan Sandro:** pencarian, filter, dan urutkan adalah milik Sandro. Halaman ini hanya menampilkan daftar dasar.
Kartu dibuat sebagai **komponen Blade yang dipakai ulang** (`<x-architect-card :profile="$profile" />`) supaya Sandro bisa memakainya di hasil pencariannya.

Isi kartu (atas ke bawah):
1. Gambar sampul: gambar pertama dari portofolio `approved` terbaru (fallback: ilustrasi netral + teks "Belum ada portofolio")
2. Foto kecil + nama arsitek + badge hijau "Terverifikasi"
3. Keahlian (maks 2 baris, dipotong dengan "…")
4. Kota · Pengalaman X tahun
5. Jumlah portofolio ("12 karya")
6. Slot kosong untuk harga "Mulai dari Rp…" (diisi fitur Sandro; jangan dibuat sendiri)

Seluruh kartu bisa diklik → halaman profil.

## Halaman 2: Profil Arsitek (`/arsitek/{id}`)

Hanya arsitek `verified`; selain itu 404. Satu halaman panjang yang di-scroll, dua kolom di desktop:
kolom kiri (± 2/3) berisi konten, kolom kanan (± 1/3) berisi kartu ringkasan yang **sticky** saat di-scroll.
Di ponsel: satu kolom, kartu ringkasan pindah ke bawah header, dan tombol aksi utama menempel di bawah layar.

### Kolom kiri (urutan scroll)

1. **Breadcrumb**: Beranda / Arsitek / Nama Arsitek
2. **Header**: foto besar bulat, nama, badge "Terverifikasi", keahlian, kota
3. **Galeri sorotan**: carousel gambar besar dari portofolio `approved` + strip thumbnail di bawahnya (panah kiri/kanan, bisa digeser di ponsel)
4. **Tentang Arsitek**: bio. Jika panjang, tampilkan 4 baris + tombol "Baca selengkapnya"
5. **Info singkat** (grid 2–3 kolom, label di atas nilai):
   - Keahlian
   - Kota domisili
   - Pengalaman (tahun)
   - Jenis bangunan yang pernah dikerjakan (diambil otomatis dari `building_type` portofolio approved, tanpa duplikat)
   - Bergabung sejak (bulan & tahun)
6. **Portofolio** (judul bagian: "Portofolio (12 karya)"):
   - Kartu sorotan: gambar besar di kiri; di kanan tahun, judul, deskripsi singkat (3 baris), jenis bangunan, lokasi, jumlah foto
   - Di bawahnya strip thumbnail karya lain; klik thumbnail → kartu sorotan berganti
   - Tombol "Lihat detail" → halaman detail portofolio
7. **Slot untuk anggota lain** (sediakan `@stack`/`@yield` kosong, jangan diisi):
   - `layanan-harga` (Sandro)
   - `ulasan` (Sandro, opsional)

### Kolom kanan (kartu ringkasan, sticky)

- Foto kecil + nama + badge Terverifikasi
- Ringkasan: kota, pengalaman, jumlah karya
- Slot tombol aksi utama `profil-aksi` (diisi Sandro "Ajukan Konsultasi" / Azra "Pesan Jasa")
- Kontak (telepon) hanya tampil untuk pengguna yang sudah login; pengunjung melihat "Masuk untuk melihat kontak"

Sampai fitur teman siap, slot tombol menampilkan tombol nonaktif bertuliskan "Segera hadir", supaya tata letak tetap utuh.

## Halaman 3: Detail Portofolio (`/portofolio/{id}`)

Hanya `approved` dan pemiliknya `verified`; selain itu 404.
- Breadcrumb: Beranda / Arsitek / Nama Arsitek / Judul Karya
- Galeri besar + thumbnail (urut `sort_order`, caption di bawah gambar)
- Judul, tahun, jenis bangunan, lokasi, deskripsi lengkap
- Kartu kecil pemilik (foto, nama, badge) + tombol "Lihat profil arsitek"
- "Karya lain dari arsitek ini" (maks 4 kartu)

## Yang SENGAJA tidak dibuat (di luar scope Samuel)

Rating/ulasan, paket harga (Basic/Standard/Premium), favorit (ikon hati), chat/"Contact me", rekomendasi arsitek lain berbasis algoritma, FAQ, pencarian & filter.

## Teknis

- Controller publik tipis, query lewat service (mis. `PublicArchitectService`) dengan eager loading (`user`, `portfolios.images`) dan `withCount`.
- Query scope: `ArchitectProfile::verified()`, `Portfolio::approved()`.
- Komponen Blade: `architect-card`, `verified-badge`, `portfolio-gallery`, `info-item`, `empty-state`.
- Carousel cukup JavaScript ringan (vanilla/Alpine bila sudah ada), tanpa library berat.
- Feature test: arsitek non-verified → 404; portofolio pending/rejected tidak muncul; kontak tersembunyi untuk tamu; halaman dimuat ≤ 3 detik dengan data seeder.
- Saat mengerjakan tampilan, pakai skill `/ui-ux-pro-max:ui-ux-pro-max`.
