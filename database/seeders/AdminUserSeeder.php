<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = env('ADMIN_EMAIL', 'admin@example.com');
        if (User::where('email', $adminEmail)->exists()) {
            return;
        }

        $user = User::create([
            'name' => 'Admin',
            'email' => $adminEmail,
            'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
            'role' => 'admin',
        ]);

        // generate token so you can use it from Postman immediately
        $user->generateApiToken();
    }
}
