<?php

namespace Tests\Feature\Auth;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_URIS = ['/admin/dashboard', '/admin/pengguna', '/admin/arsitek', '/admin/portofolio'];

    public function test_guest_is_redirected_to_login_from_admin_and_architect_areas(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/arsitek/dasbor')->assertRedirect(route('login'));
    }

    public function test_admin_can_open_all_admin_pages(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (self::ADMIN_URIS as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_client_and_architect_get_403_on_admin_pages(): void
    {
        foreach ([User::factory()->client()->create(), User::factory()->architect()->create()] as $user) {
            $this->actingAs($user);
            foreach (self::ADMIN_URIS as $uri) {
                $this->get($uri)->assertForbidden()->assertSee('Akses ditolak');
            }
        }
    }

    public function test_only_architect_can_open_architect_dashboard(): void
    {
        $architect = User::factory()->architect()->create();

        $this->actingAs($architect)->get('/arsitek/dasbor')->assertRedirect('/arsitek/profil');
        $this->actingAs($architect)->get('/arsitek/profil')->assertOk()->assertSee($architect->name);
        $this->actingAs(User::factory()->client()->create())->get('/arsitek/dasbor')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/arsitek/dasbor')->assertForbidden();
    }

    public function test_deactivated_user_is_logged_out_on_next_web_request(): void
    {
        $this->actingAs(User::factory()->admin()->inactive()->create())
            ->get('/admin/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan.']);

        $this->assertGuest();
    }

    public function test_api_admin_ping_enforces_role(): void
    {
        $this->getJson('/api/admin/ping')->assertUnauthorized();

        $clientToken = app(AuthService::class)->issueApiToken(User::factory()->client()->create());
        $this->withToken($clientToken)->getJson('/api/admin/ping')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');

        $adminToken = app(AuthService::class)->issueApiToken(User::factory()->admin()->create());
        $this->withToken($adminToken)->getJson('/api/admin/ping')->assertOk()->assertJsonPath('message', 'OK');
    }

    public function test_admin_sidebar_marks_active_and_disables_unbuilt_menus(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/arsitek')
            ->assertSee(route('admin.architects'))
            ->assertSee('Segera hadir')
            ->assertDontSee('pemesanan.php')
            ->assertSee('Keluar');
    }

    public function test_get_logout_is_not_allowed(): void
    {
        $this->get('/logout')->assertStatus(405);
    }
}
