# Uji Black Box: Modul Portfolio

Dipakai untuk Bab 3.5/IV laporan. Hasil aktual diisi dari feature test otomatis (`tests/Feature/Portfolio/PortfolioWebTest.php`).

| ID | FR | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| PF-01 | FR-10 | Tambah portofolio berhasil | Masuk sebagai arsitek, buka Tambah Portofolio, isi form, pilih 2 foto, simpan | Judul, jenis, tahun, lokasi valid; 2 foto JPG | Diarahkan ke Portofolio Saya, pesan "Portofolio disimpan dan menunggu tinjauan admin.", status Menunggu, 2 foto tersimpan | Sesuai (otomatis: `PortfolioWebTest::test_store_creates_pending_portfolio`) | Lulus |
| PF-02 | FR-10 | Kolom wajib kosong | Kirim form tanpa jenis, tahun, lokasi | Hanya judul "Rumah Uji" | Pesan galat per kolom, isian judul tetap, tidak ada data tersimpan | Sesuai (otomatis: `PortfolioWebTest::test_store_validation_errors_keep_old_input`) | Lulus |
| PF-03 | FR-10 | Format foto bukan JPG/PNG | Pilih berkas PDF sebagai foto | `denah.pdf` | Galat "Format harus JPG atau PNG." | Sesuai (otomatis: `PortfolioWebTest::test_store_validation_errors_keep_old_input`) | Lulus |
| PF-04 | FR-10 | Ukuran foto lebih dari 5 MB | Pilih foto 5121 KB | `besar.jpg` 5121 KB | Galat "Ukuran foto maksimal 5 MB." | Sesuai (otomatis: `PortfolioWebTest::test_store_rejects_image_over_5mb`) | Lulus |
| PF-05 | FR-13 | Daftar portofolio dengan status dan alasan | Buka Portofolio Saya, saring tab Ditolak | 1 menunggu, 1 disetujui, 1 ditolak (alasan "Foto kurang jelas") | Hanya milik sendiri tampil, alasan penolakan tampil, tab menyaring | Sesuai (otomatis: `PortfolioWebTest::test_index_lists_own_portfolios_with_status_and_counts`) | Lulus |
| PF-06 | FR-11 | Ubah portofolio kembali ke Menunggu | Buka Ubah pada portofolio disetujui, ganti judul, simpan | Judul baru | Pesan "Portofolio diperbarui dan dikirim untuk ditinjau ulang.", status Menunggu | Sesuai (otomatis: `PortfolioWebTest::test_edit_and_update_reset_to_pending`) | Lulus |
| PF-07 | FR-12 | Hapus portofolio beserta berkas | Klik Hapus, konfirmasi | Portofolio dengan 2 foto | Pesan "Portofolio dihapus.", data dan berkas fisik hilang | Sesuai (otomatis: `PortfolioWebTest::test_destroy_deletes_portfolio_and_files`) | Lulus |
| PF-08 | FR-10 s.d. FR-13 | Tamu diarahkan ke login | Akses halaman portofolio tanpa masuk | Tanpa sesi | Diarahkan ke halaman masuk | Sesuai (otomatis: `PortfolioWebTest::test_guest_is_redirected_to_login`) | Lulus |
| PF-09 | FR-13 | Klien/admin ditolak | Klien dan admin membuka `/arsitek/portofolio` | Akun klien, akun admin | 403 | Sesuai (otomatis: `PortfolioWebTest::test_non_architect_gets_403`) | Lulus |
| PF-10 | FR-11, FR-12 | Arsitek lain ditolak | Arsitek B membuka ubah, mengirim ubah, dan hapus milik arsitek A | Portofolio milik A | 403, data dan berkas A utuh | Sesuai (otomatis: `PortfolioWebTest::test_other_architect_gets_403_on_edit_update_destroy`) | Lulus |
| PF-11 | FR-10 | Tampilan Portofolio Saya & form pada lebar 360 px | Buka kedua halaman di peramban lebar 360 px | - | Kartu satu kolom, form tidak meluber | - | Menunggu cek manual |
