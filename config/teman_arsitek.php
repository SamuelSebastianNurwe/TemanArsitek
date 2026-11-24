<?php

return [
    'auth' => [
        'login_max_attempts' => 5,
        'register_max_attempts' => 10,
    ],

    'admin' => [
        'name' => 'Admin',
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],
];
