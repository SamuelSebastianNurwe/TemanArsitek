<?php

namespace Tests\Feature\Auth;

use App\Modules\Auth\Models\User;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_converts_legacy_roles_and_adds_active_status(): void
    {
        $migration = require base_path('app/Modules/Auth/database/migrations/2026_11_24_000001_normalize_user_roles_and_add_status.php');
        $migration->down();
        DB::table('users')->insert([
            ['name' => 'A', 'email' => 'a@x.test', 'password' => 'x', 'role' => 'pelanggan'],
            ['name' => 'B', 'email' => 'b@x.test', 'password' => 'x', 'role' => 'arsitek'],
            ['name' => 'C', 'email' => 'c@x.test', 'password' => 'x', 'role' => 'admin'],
        ]);
        $migration->up();

        $this->assertSame(['client', 'architect', 'admin'],
            DB::table('users')->orderBy('email')->pluck('role')->all());
        $this->assertSame(3, DB::table('users')->where('status', 'active')->count());
    }

    public function test_user_casts_and_hides_sensitive_fields(): void
    {
        $user = User::factory()->architect()->create();

        $this->assertSame(UserRole::Architect, $user->role);
        $this->assertTrue($user->isActive());
        $this->assertTrue($user->hasRole(UserRole::Architect, UserRole::Admin));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('api_token', $user->toArray());
    }
}
