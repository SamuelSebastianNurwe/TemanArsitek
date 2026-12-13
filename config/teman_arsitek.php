<?php

return [
    'auth' => [
        'login_max_attempts' => 5,
        'register_max_attempts' => 10,
    ],

    // Akun demo tetap yang sama untuk seluruh tim (CLAUDE.md §3a, K-06).
    'demo' => [
        'password' => 'password123',
    ],

    'admin' => [
        'name' => 'Admin',
        'email' => 'admin@temanarsitek.test',
    ],

    // Bahasa nama bulan/hari di tampilan (NFR-05).
    'date_locale' => 'id',

    'pagination' => [
        'per_page' => 10,
    ],

    'architect' => [
        'max_experience_years' => 60,
    ],

    'uploads' => [
        'max_image_kb' => 5120,
        'image_mimes' => 'jpg,jpeg,png',
        'architect_photo_dir' => 'architect-photos',
        'portfolio_image_dir' => 'portfolio-images',
        'design_image_dir' => 'design-images',
    ],

    'portfolio' => [
        'max_images' => 10,
        'min_year' => 1900,
    ],

    'public_profile' => [
        'per_page' => 12,
        'other_works_limit' => 4,
    ],

    'admin_dashboard' => [
        'queue_limit' => 6,
        'registration_months' => 6,
    ],

    'catalog' => [
        'primary_province' => 'Jawa Barat',
        'max_design_images' => 10,
        'max_price' => 100_000_000_000,
        'max_area_m2' => 100_000,
        'max_floors' => 10,
        'max_rooms' => 20,
        'max_packages_per_architect' => 10,
        'home_latest_designs' => 8,
        'other_designs_limit' => 4,
        'profile_designs_limit' => 6,
    ],

    'search' => [
        'per_page' => 12,
        'keyword_max_length' => 100,
    ],

    'consultation' => [
        'require_payment' => true,
        'quick_limit' => 5,
        'quick_period_days' => 30,
        'topic_max_length' => 150,
        'message_min_length' => 10,
        'message_max_length' => 2000,
        'reason_max_length' => 1000,
        'messages_page_size' => 50,
        'poll_interval_seconds' => 10,
        'chat_group_minutes' => 5,
        'widget_limit' => 5,
        'widget_open_poll_seconds' => 4,
        'display_timezone' => 'Asia/Jakarta',
        'display_timezone_label' => 'WIB',
        'attachment_disk' => 'local',
        'attachment_dir' => 'consultation-attachments',
        'attachment_image_mimes' => 'jpg,jpeg,png',
        'attachment_video_mimes' => 'mp4,webm,mov',
        'attachment_image_max_kb' => 5120,
        'attachment_video_max_kb' => 20480,
        'attachment_document_mimes' => 'pdf,doc,docx',
        'attachment_document_max_kb' => 10240,
        'quick_answers' => [
            'cost' => 'Biaya jasa desain umumnya dihitung per meter persegi luas bangunan atau per paket (denah 2D, desain 3D, gambar kerja). Kisaran harga tiap arsitek tampil di bagian Layanan dan Harga pada profilnya. Harga di katalog bersifat indikatif; nilai akhir disepakati lewat penawaran arsitek.',
            'duration' => 'Desain denah sederhana biasanya selesai dalam 1–2 minggu, desain 3D 2–4 minggu, dan gambar kerja lengkap 4–8 minggu, tergantung luas bangunan dan jumlah revisi. Jadwal pasti dicantumkan arsitek dalam penawarannya.',
            'permit' => 'Persetujuan Bangunan Gedung (PBG) diajukan lewat SIMBG pemerintah daerah dengan dokumen gambar arsitektur, struktur, dan utilitas. Aturan KDB/KLB berbeda di tiap kota/kabupaten, jadi pilih arsitek yang mengenal daerah lahan Anda.',
            'process' => 'Alurnya: pilih arsitek, berkonsultasi untuk menyamakan kebutuhan, ajukan paket proyek, terima penawaran, bayar DP :dp%, pantau progres, lunasi :settlement% saat arsitek mengajukan selesai, lalu konfirmasi pekerjaan selesai.',
            'payment' => 'Pembayaran memakai transfer bank: DP :dp% di awal dan pelunasan :settlement% saat arsitek mengajukan pekerjaan selesai. Unggah bukti transfer di Teman Arsitek, lalu admin memverifikasinya. Pelunasan ditahan admin sampai Anda mengonfirmasi pekerjaan selesai.',
            'other' => 'Terima kasih atas pertanyaan Anda. Pertanyaan ini memerlukan jawaban langsung dari arsitek. Gunakan konsultasi berbayar agar arsitek dapat menjawab sesuai kondisi Anda.',
        ],
    ],

    'engagement' => [
        'review_min_length' => 10,
        'review_max_length' => 1000,
        'profile_reviews_limit' => 3,
        'favorites_per_page' => 12,
    ],

    'booking' => [
        'requirements_min_length' => 20,
        'text_max_length' => 3000,
        'reason_max_length' => 1000,
        'max_duration_days' => 365,
        'code_prefix' => 'PSN',
    ],

    'payment' => [
        'down_payment_percent' => 50,
        'proof_disk' => 'local',
        'proof_dir' => 'payment-proofs',
        'proof_mimes' => 'jpg,jpeg,png',
        'consultation_code_prefix' => 'KSL',
        'reason_max_length' => 1000,
        'transfer_reference_max_length' => 100,
        'bank_accounts' => [
            ['bank' => 'Bank BCA', 'number' => '1234567890', 'holder' => 'Teman Arsitek (rekening contoh)'],
            ['bank' => 'Bank Mandiri', 'number' => '1300012345678', 'holder' => 'Teman Arsitek (rekening contoh)'],
        ],
    ],

    'project_progress' => [
        'max_attachments' => 3,
        'attachment_disk' => 'local',
        'attachment_dir' => 'project-progress',
        'attachment_mimes' => 'jpg,jpeg,png',
    ],
];
