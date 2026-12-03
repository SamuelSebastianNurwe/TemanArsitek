<?php

namespace Tests\Feature\AdminDashboard;

use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Services\UserAccountService;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
    }

    private function asAdmin(): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($this->admin));
    }

    private function changeStatus(User $user, string $status)
    {
        return $this->asAdmin()->patchJson("/api/admin/users/{$user->id}/status", ['status' => $status]);
    }

    public function test_admin_lists_users_with_filters(): void
    {
        User::factory()->client()->count(11)->create();
        User::factory()->architect()->create(['name' => 'Galih Ramadhan']);
        User::factory()->client()->inactive()->create(['email' => 'joko@nonaktif.test']);

        $this->asAdmin()->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonPath('message', 'OK')
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 14);
        $this->asAdmin()->getJson('/api/admin/users?role=architect')->assertJsonPath('meta.total', 1);
        $this->asAdmin()->getJson('/api/admin/users?status=inactive')->assertJsonPath('data.0.email', 'joko@nonaktif.test');
        $this->asAdmin()->getJson('/api/admin/users?search=galih')->assertJsonPath('meta.total', 1);
        $this->asAdmin()->getJson('/api/admin/users?search=%25')->assertJsonPath('meta.total', 0);
    }

    public function test_deactivate_architect_revokes_token_and_blocks_login(): void
    {
        $architect = User::factory()->architect()->create(['email' => 'ars@x.test']);
        $architectToken = app(AuthService::class)->issueApiToken($architect);

        $this->changeStatus($architect, 'inactive')
            ->assertOk()
            ->assertJsonPath('message', "Akun {$architect->name} dinonaktifkan.")
            ->assertJsonPath('data.status', 'inactive');

        $this->assertNull($architect->fresh()->api_token);
        $this->withToken($architectToken)->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/login', ['email' => 'ars@x.test', 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun Anda dinonaktifkan.');
    }

    public function test_deactivated_web_session_is_logged_out_on_next_request(): void
    {
        $architect = User::factory()->architect()->create();
        $this->actingAs($architect);

        app(UserAccountService::class)->changeStatus($architect, UserStatus::Inactive);

        $this->get('/arsitek/dasbor')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_client_is_logged_out_on_public_page(): void
    {
        $client = User::factory()->client()->inactive()->create();

        $this->actingAs($client)->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_active_user_keeps_session_on_public_page(): void
    {
        $this->actingAs(User::factory()->client()->create())->get('/')->assertOk();
        $this->assertAuthenticated();
    }

    public function test_reactivate_allows_login(): void
    {
        $client = User::factory()->client()->inactive()->create(['email' => 'klien@x.test']);

        $this->changeStatus($client, 'active')->assertOk()->assertJsonPath('message', "Akun {$client->name} diaktifkan.");

        $this->postJson('/api/login', ['email' => 'klien@x.test', 'password' => 'password'])->assertOk();
    }

    public function test_cannot_change_admin_status(): void
    {
        $otherAdmin = User::factory()->admin()->create();

        foreach ([$otherAdmin, $this->admin] as $target) {
            $this->changeStatus($target, 'inactive')
                ->assertForbidden()
                ->assertJsonPath('message', 'Akun admin tidak bisa diubah statusnya.');
            $this->assertSame(UserStatus::Active, $target->fresh()->status);
        }
    }

    public function test_invalid_status_is_422(): void
    {
        $client = User::factory()->client()->create();

        $this->changeStatus($client, 'banned')->assertStatus(422)->assertJsonPath('errors.status.0', 'Status akun harus Aktif atau Nonaktif.');
        $this->asAdmin()->getJson('/api/admin/users?role=superuser')->assertStatus(422)->assertJsonValidationErrors('role');
    }

    public function test_count_by_role_matches_database(): void
    {
        User::factory()->client()->count(3)->create();
        User::factory()->architect()->count(2)->create();

        $counts = app(UserAccountService::class)->countByRole(null);

        foreach (UserRole::cases() as $role) {
            $this->assertSame(User::where('role', $role->value)->count(), $counts[$role->value]);
        }
        $this->assertSame(User::count(), $counts['all']);
    }

    public function test_rbac(): void
    {
        $client = User::factory()->client()->create();

        $this->getJson('/api/admin/users')->assertUnauthorized();
        $this->patchJson("/api/admin/users/{$client->id}/status", ['status' => 'inactive'])->assertUnauthorized();

        foreach ([$client, User::factory()->architect()->create()] as $user) {
            $token = app(AuthService::class)->issueApiToken($user);
            $this->withToken($token)->getJson('/api/admin/users')->assertForbidden();
            $this->withToken($token)->patchJson("/api/admin/users/{$client->id}/status", ['status' => 'inactive'])->assertForbidden();
        }
    }
}
