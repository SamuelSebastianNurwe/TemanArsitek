<?php

namespace App\Modules\Auth\Database\Seeders;

use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun demo standar (K-06): admin, arsitek, klien, ditambah akun bernomor dan nonaktif untuk uji status.
 * Idempoten per email; akun yang sudah ada tidak diubah.
 */
class AuthSeeder extends Seeder
{
    private const NUMBERED_ACCOUNT_COUNT = 5;

    public function run(): void
    {
        $this->call(AdminUserSeeder::class);

        $this->seedUser('Arsitek Demo', 'arsitek@temanarsitek.test', UserRole::Architect);
        $this->seedUser('Klien Demo', 'klien@temanarsitek.test', UserRole::Client);

        for ($i = 1; $i <= self::NUMBERED_ACCOUNT_COUNT; $i++) {
            $this->seedUser("Klien $i", "klien$i@temanarsitek.test", UserRole::Client);
            $this->seedUser("Arsitek $i", "arsitek$i@temanarsitek.test", UserRole::Architect);
        }

        $this->seedUser('Klien Nonaktif', 'klien.nonaktif@temanarsitek.test', UserRole::Client, UserStatus::Inactive);
        $this->seedUser('Arsitek Nonaktif', 'arsitek.nonaktif@temanarsitek.test', UserRole::Architect, UserStatus::Inactive);
    }

    private function seedUser(string $name, string $email, UserRole $role, UserStatus $status = UserStatus::Active): void
    {
        $user = User::firstOrNew(['email' => $email]);

        if ($user->exists) {
            return;
        }

        $user->forceFill([
            'name' => $name,
            'password' => Hash::make(config('teman_arsitek.demo.password')),
            'role' => $role,
            'status' => $status,
        ])->save();
    }
}
