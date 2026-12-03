# Uji Black Box: Modul Catalog

Dipakai untuk Bab 3.5/IV laporan. Hasil aktual diisi dari feature test otomatis (`tests/Feature/Catalog/DesignWebTest.php`).

| ID | FR | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| CT-01 | FR-12 | Tambah desain terbit berhasil | Masuk sebagai arsitek, buka Tambah Desain, isi form, pilih 2 foto, pilih Terbitkan, simpan | Judul, kategori valid; 2 foto JPG; status terbit | Diarahkan ke Desain Saya, pesan "Desain disimpan.", desain berstatus Terbit, 2 foto tersimpan | Sesuai (otomatis: `DesignWebTest::test_store_creates_design_and_redirects`) | Lulus |
| CT-02 | FR-12 | Harga ditulis dengan titik | Isi harga minimum "Rp 5.000.000" dan maksimum "15.000.000" | `price_min` "Rp 5.000.000", `price_max` "15.000.000" | Tersimpan sebagai 5000000 dan 15000000 | Sesuai (otomatis: `DesignWebTest::test_store_creates_design_and_redirects`) | Lulus |
| CT-03 | FR-12 | Kolom wajib kosong | Kirim form tanpa kategori, harga, dan foto | Hanya judul "Rumah Uji" | Pesan galat per kolom, isian judul tetap, tidak ada data tersimpan | Sesuai (otomatis: `DesignWebTest::test_store_validation_errors_keep_old_input`) | Lulus |
| CT-04 | FR-12 | Harga maksimum lebih kecil dari minimum | Isi minimum 20.000.000 dan maksimum 10.000.000 | `price_min` 20.000.000, `price_max` 10.000.000 | Galat "Harga maksimum tidak boleh lebih kecil dari harga minimum." | Sesuai (otomatis: `DesignWebTest::test_price_max_below_min_is_rejected`) | Lulus |
| CT-05 | FR-12 | Ukuran foto lebih dari 5 MB | Pilih foto 5121 KB | `besar.jpg` 5121 KB | Galat "Ukuran foto maksimal 5 MB." | Sesuai (otomatis: `DesignWebTest::test_store_rejects_image_over_5mb`) | Lulus |
| CT-06 | FR-12 | Daftar desain dan alasan disembunyikan | Buka Desain Saya, saring tab Draf | 1 terbit, 1 draf, 1 disembunyikan (alasan "Memuat watermark"), 1 milik arsitek lain | Hanya milik sendiri tampil, alasan "Disembunyikan admin: Memuat watermark" tampil, tab menyaring | Sesuai (otomatis: `DesignWebTest::test_index_lists_own_designs_with_tabs_and_hidden_reason`) | Lulus |
| CT-07 | FR-12 | Arsitek lain ditolak | Arsitek B membuka ubah, mengirim ubah, dan hapus milik arsitek A | Desain milik A | 403, data A utuh | Sesuai (otomatis: `DesignWebTest::test_other_architect_gets_403`) | Lulus |
| CT-08 | FR-12 | Tamu, klien, admin ditolak | Tamu membuka `/arsitek/desain`; klien dan admin membukanya | Tanpa sesi; akun klien; akun admin | Tamu diarahkan ke masuk; klien dan admin 403 | Sesuai (otomatis: `DesignWebTest::test_guest_redirected_to_login`, `test_client_and_admin_get_403`) | Lulus |
| CT-09 | FR-12 | Tampilan Desain Saya dan form pada lebar 360 px | Buka Desain Saya dan form Tambah Desain di peramban lebar 360 px | Akun arsitek | Tata letak tidak terpotong, tombol terjangkau | - | Menunggu cek manual |
