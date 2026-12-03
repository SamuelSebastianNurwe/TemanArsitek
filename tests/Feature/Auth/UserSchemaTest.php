<?php

namespace Tests\Feature\Auth;

use App\Modules\Auth\Models\User;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserSchemaTest extends TestCase
{
    use RefreshDatabase;

    private const LEGACY_COLUMNS = [
        'phone', 'address', 'skills', 'portfolio', 'hourly_rate',
        'experience_years', 'certifications', 'bio',
    ];

    private const DROP_LEGACY_MIGRATION = 'app/Modules/Auth/database/migrations/2026_12_03_100000_drop_legacy_profile_columns_from_users.php';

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

    public function test_legacy_profile_columns_are_dropped(): void
    {
        foreach (self::LEGACY_COLUMNS as $column) {
            $this->assertFalse(Schema::hasColumn('users', $column), $column);
        }
        $this->assertTrue(Schema::hasColumns('users', ['role', 'status', 'api_token']));
    }

    public function test_drop_legacy_columns_migration_is_reversible(): void
    {
        $migration = require base_path(self::DROP_LEGACY_MIGRATION);

        $migration->down();
        $this->assertTrue(Schema::hasColumns('users', self::LEGACY_COLUMNS));

        $migration->up();
        foreach (self::LEGACY_COLUMNS as $column) {
            $this->assertFalse(Schema::hasColumn('users', $column), $column);
        }
    }
}
