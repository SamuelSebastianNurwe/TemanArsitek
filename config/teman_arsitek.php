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
];
