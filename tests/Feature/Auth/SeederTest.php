<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent_and_creates_expected_counts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('role', UserRole::Admin)->count());
        $this->assertSame(6, User::where('role', UserRole::Architect)->count());
        $this->assertSame(7, User::where('role', UserRole::Client)->count());
        $this->assertSame(2, User::where('status', UserStatus::Inactive)->count());
        $this->assertTrue(Hash::check('password', User::where('email', 'klien1@temanarsitek.test')->value('password')));
    }

    public function test_admin_seeder_promotes_existing_account_without_changing_password(): void
    {
        User::factory()->create([
            'email' => config('teman_arsitek.admin.email'),
            'password' => Hash::make('lama12345'),
        ]);

        $this->seed(AdminUserSeeder::class);

        $admin = User::where('email', config('teman_arsitek.admin.email'))->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(UserStatus::Active, $admin->status);
        $this->assertTrue(Hash::check('lama12345', $admin->password));
        $this->assertSame(1, User::count());
    }
}
