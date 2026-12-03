<?php

namespace Database\Seeders;

use App\Modules\Architect\Database\Seeders\ArchitectProfileSeeder;
use App\Modules\Auth\Database\Seeders\AdminUserSeeder;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    private const DEFAULT_PASSWORD = 'password';

    private const DEMO_ACCOUNT_COUNT = 5;

    public function run(): void
    {
        $this->call(AdminUserSeeder::class);

        $this->seedUser('Test User', 'test@example.com', UserRole::Client);

        for ($i = 1; $i <= self::DEMO_ACCOUNT_COUNT; $i++) {
            $this->seedUser("Klien $i", "klien$i@temanarsitek.test", UserRole::Client);
            $this->seedUser("Arsitek $i", "arsitek$i@temanarsitek.test", UserRole::Architect);
        }

        $this->seedUser('Klien Nonaktif', 'klien.nonaktif@temanarsitek.test', UserRole::Client, UserStatus::Inactive);
        $this->seedUser('Arsitek Nonaktif', 'arsitek.nonaktif@temanarsitek.test', UserRole::Architect, UserStatus::Inactive);

        $this->call(ArchitectProfileSeeder::class);
    }

    private function seedUser(string $name, string $email, UserRole $role, UserStatus $status = UserStatus::Active): void
    {
        $user = User::firstOrNew(['email' => $email]);

        if ($user->exists) {
            return;
        }

        $user->forceFill([
            'name' => $name,
            'password' => Hash::make(self::DEFAULT_PASSWORD),
            'role' => $role,
            'status' => $status,
        ])->save();
    }
}
