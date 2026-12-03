<?php

namespace Tests\Feature\Auth;

use App\Modules\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_matches_design_copy(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('style/panel.css', false)
            ->assertSee('style/auth.css', false)
            ->assertSee('Masuk ke akunmu')
            ->assertSee('Masukkan email dan kata sandi yang kamu daftarkan.')
            ->assertSee('Temukan arsitek terpercaya')
            ->assertSee('Arsitek diverifikasi admin')
            ->assertSee('Daftar sekarang')
            ->assertSee('autocomplete="email"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertDontSee('Akun demo');
    }

    public function test_failed_login_shows_alert_box(): void
    {
        User::factory()->client()->create(['email' => 'rina@email.test']);

        $this->followingRedirects()
            ->from('/login')
            ->post('/login', ['email' => 'rina@email.test', 'password' => 'salah-sekali'])
            ->assertSee('role="alert"', false)
            ->assertSee('Email atau kata sandi tidak valid.')
            ->assertSee('value="rina@email.test"', false);
    }

    public function test_logout_status_is_shown_on_login_page(): void
    {
        $this->withSession(['status' => 'Anda telah keluar.'])->get('/login')->assertSee('Anda telah keluar.');
    }

    public function test_register_page_has_role_cards_and_admin_note(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Buat akun baru')
            ->assertSee('Isi data di bawah. Hanya butuh satu menit.')
            ->assertSee('Daftar sebagai')
            ->assertSee('Saya mencari arsitek untuk proyek saya')
            ->assertSee('Saya ingin menampilkan profil &amp; karya', false)
            ->assertSee('Nama lengkap')
            ->assertSee('Ulangi kata sandi')
            ->assertSee('Minimal 8 karakter.')
            ->assertSee('Buat Akun')
            ->assertSee('Akun admin tidak bisa didaftarkan di sini.')
            ->assertSee('autocomplete="new-password"', false);
    }

    public function test_register_keeps_selected_role_after_error(): void
    {
        $this->followingRedirects()
            ->from('/register')
            ->post('/register', ['name' => 'A', 'email' => 'bukan-email', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'architect'])
            ->assertSee('value="architect" checked', false)
            ->assertSee('Format email tidak valid.');
    }

    public function test_register_throttle_message_is_shown(): void
    {
        $limit = config('teman_arsitek.auth.register_max_attempts');

        for ($i = 0; $i <= $limit; $i++) {
            $response = $this->from('/register')->post('/register', ['name' => '']);
        }

        $response->assertSessionHasErrors('throttle');
        $this->followRedirects($response)->assertSee('Terlalu banyak permintaan');
    }
}
