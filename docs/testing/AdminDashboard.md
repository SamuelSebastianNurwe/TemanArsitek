# Uji Black Box: Modul AdminDashboard

Dipakai untuk Bab 3.5/IV laporan. Hasil aktual diisi dari feature test otomatis (`tests/Feature/AdminDashboard/PortfolioReviewWebTest.php`, `PortfolioReviewApiTest.php`). Baris FR-07–FR-09 belum di-backfill (lihat keputusan P-17).

| ID | FR | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| AD-01 | FR-14 | Antrean portofolio menunggu | Masuk sebagai admin, buka Moderasi Portofolio | 1 menunggu, 1 disetujui, 1 ditolak | Tab Menunggu aktif dan hanya memuat portofolio menunggu, jumlah per tab benar | Sesuai (otomatis: `PortfolioReviewWebTest::test_index_defaults_to_pending_with_counts`) | Lulus |
| AD-02 | FR-14 | Cari portofolio | Pilih tab Semua, cari "Kenanga" | Judul "Villa Kenanga" dan "Rumah Melati" | Hanya portofolio yang cocok tampil; kata kunci tak cocok menampilkan pesan kosong | Sesuai (otomatis: `PortfolioReviewWebTest::test_all_tab_and_search`) | Lulus |
| AD-03 | FR-14 | Setujui portofolio | Buka Tinjau, tekan Setujui | Portofolio menunggu | Status Disetujui, pesan "Portofolio \"...\" disetujui dan tampil ke publik jika arsiteknya terverifikasi.", event PortfolioApproved 1 kali | Sesuai (otomatis: `PortfolioReviewWebTest::test_approve_from_web`) | Lulus |
| AD-04 | FR-14 | Tolak portofolio dengan alasan | Tekan Tolak, isi alasan, kirim | Alasan "Foto buram" | Status Ditolak, alasan tersimpan, pesan "Portofolio \"...\" ditolak. Alasan dikirim ke arsitek." | Sesuai (otomatis: `PortfolioReviewWebTest::test_reject_from_web_stores_reason`) | Lulus |
| AD-05 | FR-14 | Tolak tanpa alasan | Kirim form tolak dengan alasan kosong | Alasan kosong | Galat "Alasan penolakan wajib diisi.", modal tolak terbuka kembali, status tetap Menunggu | Sesuai (otomatis: `PortfolioReviewWebTest::test_reject_without_reason_reopens_modal`) | Lulus |
| AD-06 | FR-14 | Putuskan portofolio yang bukan Menunggu | Setujui portofolio yang sudah disetujui | Portofolio Disetujui | Galat "Hanya portofolio yang menunggu tinjauan yang bisa diputuskan." tampil sebagai alert | Sesuai (otomatis: `PortfolioReviewWebTest::test_deciding_non_pending_shows_error`) | Lulus |
| AD-07 | FR-14 | Tamu membuka moderasi | Buka /admin/portofolio tanpa masuk | Tanpa sesi | Diarahkan ke halaman masuk | Sesuai (otomatis: `PortfolioReviewWebTest::test_guest_redirected_to_login`) | Lulus |
| AD-08 | FR-14 | Klien/arsitek membuka moderasi | Masuk sebagai klien atau arsitek, buka daftar, detail, setujui, tolak | Akun klien dan arsitek | HTTP 403 pada semua rute | Sesuai (otomatis: `PortfolioReviewWebTest::test_client_and_architect_get_403`, `PortfolioReviewApiTest::test_403_for_client_and_architect`) | Lulus |
| AD-09 | FR-14 | API tanpa token | GET/POST /api/v1/admin-dashboard/portfolios... tanpa token | Tanpa token | HTTP 401 | Sesuai (otomatis: `PortfolioReviewApiTest::test_401_without_token`) | Lulus |
| AD-10 | FR-14 | Tampilan moderasi di lebar 360 px | Buka daftar dan halaman Tinjau di peramban lebar 360 px | Data demo | Tabel menjadi kartu, galeri satu kolom, tombol keputusan terjangkau | Belum dicek | Menunggu cek manual |
