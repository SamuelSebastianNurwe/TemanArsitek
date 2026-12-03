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
        'quick_answers' => [],
    ],

    'engagement' => [
        'review_min_length' => 10,
        'review_max_length' => 1000,
        'profile_reviews_limit' => 3,
        'favorites_per_page' => 12,
    ],
];
