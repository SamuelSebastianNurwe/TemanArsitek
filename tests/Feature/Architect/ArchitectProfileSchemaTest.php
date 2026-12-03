<?php

namespace Tests\Feature\Architect;

use App\Modules\Architect\Enums\VerificationDecision;
use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Models\VerificationLog;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArchitectProfileSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function registerData(string $role): array
    {
        return ['name' => 'Budi', 'email' => "budi.$role@x.test", 'password' => 'rahasia123', 'role' => $role];
    }

    public function test_registering_architect_creates_draft_profile(): void
    {
        $user = app(AuthService::class)->register($this->registerData('architect'));

        $this->assertNotNull($user->architectProfile);
        $this->assertSame(VerificationStatus::Draft, $user->architectProfile->verification_status);
    }

    public function test_registering_client_creates_no_profile(): void
    {
        $user = app(AuthService::class)->register($this->registerData('client'));

        $this->assertNull($user->architectProfile);
        $this->assertSame(0, ArchitectProfile::count());
    }

    public function test_api_register_architect_creates_profile(): void
    {
        $this->postJson('/api/register', $this->registerData('architect') + ['password_confirmation' => 'rahasia123'])
            ->assertCreated();

        $user = User::where('email', 'budi.architect@x.test')->firstOrFail();
        $this->assertDatabaseHas('architect_profiles', ['user_id' => $user->id, 'verification_status' => 'draft']);
    }

    public function test_architect_factory_always_has_profile(): void
    {
        $user = User::factory()->architect()->create();

        $this->assertSame(1, ArchitectProfile::where('user_id', $user->id)->count());
    }

    public function test_backfill_migration_creates_missing_profiles(): void
    {
        $withProfile = User::factory()->architect()->create();
        $orphanId = DB::table('users')->insertGetId([
            'name' => 'Lama', 'email' => 'lama@x.test', 'password' => 'x', 'role' => 'architect', 'status' => 'active',
        ]);
        $clientId = DB::table('users')->insertGetId([
            'name' => 'Klien', 'email' => 'klien@x.test', 'password' => 'x', 'role' => 'client', 'status' => 'active',
        ]);

        (require base_path('app/Modules/Architect/database/migrations/2026_12_03_000003_backfill_architect_profiles.php'))->up();

        $this->assertDatabaseHas('architect_profiles', ['user_id' => $orphanId, 'verification_status' => 'draft']);
        $this->assertSame(1, ArchitectProfile::where('user_id', $withProfile->id)->count());
        $this->assertDatabaseMissing('architect_profiles', ['user_id' => $clientId]);
    }

    public function test_profile_user_id_is_unique(): void
    {
        $user = User::factory()->architect()->create();

        $this->expectException(QueryException::class);
        DB::table('architect_profiles')->insert(['user_id' => $user->id, 'verification_status' => 'draft']);
    }

    public function test_deleting_profile_cascades_logs(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        VerificationLog::factory()->for($profile, 'architectProfile')->create(['decision' => VerificationDecision::Approved]);

        $profile->delete();

        $this->assertSame(0, VerificationLog::count());
    }

    public function test_verified_scope_and_relations(): void
    {
        $verified = ArchitectProfile::factory()->verified()->create();
        ArchitectProfile::factory()->pending()->create();

        $this->assertSame([$verified->id], ArchitectProfile::verified()->pluck('id')->all());
        $this->assertTrue($verified->user->is($verified->user->architectProfile->user));
    }
}
