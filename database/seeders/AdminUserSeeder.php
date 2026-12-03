<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Models\User;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('teman_arsitek.admin.email');
        $admin = User::where('email', $email)->first();

        if ($admin === null) {
            $admin = new User([
                'name' => config('teman_arsitek.admin.name'),
                'email' => $email,
                'password' => Hash::make(config('teman_arsitek.admin.password')),
            ]);
        }

        // Akun yang sudah ada dinaikkan menjadi admin; kata sandinya tidak diubah.
        $admin->forceFill([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ])->save();
    }
}
