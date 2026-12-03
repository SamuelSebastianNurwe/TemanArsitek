<?php

namespace Tests\Feature\Auth;

use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'password';

    public function test_login_and_register_pages_render_in_indonesian(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk')->assertSee('Belum punya akun?');
        $this->get('/register')->assertOk()
            ->assertSee('Daftar Akun')
            ->assertSee('Klien')
            ->assertSee('Arsitek')
            ->assertDontSee('Admin');
    }

    public function test_login_redirects_each_role_to_its_home(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD])
                ->assertRedirect(route($role->homeRoute()));
            $this->assertAuthenticatedAs($user);

            $this->post('/logout');
        }
    }

    public function test_login_respects_intended_url(): void
    {
        $admin = User::factory()->admin()->create();

        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->post('/login', ['email' => $admin->email, 'password' => self::PASSWORD])
            ->assertRedirect('/admin/dashboard');
    }

    public function test_failed_login_shows_generic_error_and_keeps_email(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'salahsalah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak valid.'])
            ->assertSessionHasInput('email', $user->email)
            ->assertSessionMissing('_old_input.password');
    }

    public function test_inactive_account_cannot_log_in_on_web(): void
    {
        $user = User::factory()->create(['status' => UserStatus::Inactive]);

        $this->post('/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan.']);
        $this->assertGuest();
    }

    public function test_register_logs_in_and_redirects_by_role(): void
    {
        $payload = [
            'name' => 'Sari',
            'email' => 'sari@x.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => UserRole::Architect->value,
        ];

        $this->post('/register', $payload)
            ->assertRedirect(route('architect.dashboard'))
            ->assertSessionHas('status', 'Registrasi berhasil. Selamat datang!');
        $this->assertAuthenticated();

        $this->post('/logout');

        $this->from('/register')->post('/register', ['email' => 'adm@x.test', 'role' => UserRole::Admin->value] + $payload)
            ->assertSessionHasErrors('role');
        $this->assertGuest();
    }

    public function test_logout_ends_session(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_authenticated_user_is_redirected_away_from_guest_pages(): void
    {
        $this->actingAs(User::factory()->architect()->create());

        $this->get('/login')->assertRedirect(route('architect.dashboard'));
        $this->get('/register')->assertRedirect(route('architect.dashboard'));
    }

    public function test_header_shows_guest_and_authenticated_navigation(): void
    {
        $this->get(route('tentangkami'))
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('Daftar');

        $user = User::factory()->create(['name' => 'Budi Santoso']);

        $this->actingAs($user)->get(route('tentangkami'))
            ->assertSee('Budi Santoso')
            ->assertSee('Keluar')
            ->assertDontSee(route('login').'"', false);
    }

    public function test_web_login_is_throttled(): void
    {
        $user = User::factory()->create();
        $attempt = fn () => $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'salahsalah']);

        for ($i = 0; $i < 5; $i++) {
            $attempt();
        }

        $attempt()->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertStringStartsWith(
            'Terlalu banyak percobaan masuk.',
            session('errors')->first('email'),
        );
    }
}
