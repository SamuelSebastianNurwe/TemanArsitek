<?php

namespace Tests\Feature\Shared;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_header_carries_nav_styles_without_auth_css(): void
    {
        $this->get(route('tentangkami'))
            ->assertOk()
            ->assertSee('.auth-nav-register', false)
            ->assertDontSee('style/auth.css', false);
    }

    public function test_auth_pages_load_auth_css(): void
    {
        $this->get('/login')->assertOk()->assertSee('style/auth.css', false);
    }

    public function test_api_validation_message_is_indonesian(): void
    {
        $this->postJson('/api/register', [])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Data yang diberikan tidak valid.')
            ->assertJsonStructure(['message', 'errors' => ['name', 'email']]);
    }

    public function test_api_method_not_allowed_message_is_indonesian(): void
    {
        $this->getJson('/api/logout')
            ->assertStatus(405)
            ->assertJsonPath('message', 'Metode tidak diizinkan.');
    }

    public function test_api_login_with_array_email_returns_422(): void
    {
        $this->postJson('/api/login', ['email' => ['a'], 'password' => 'x'])->assertStatus(422);
    }

    public function test_web_login_with_array_email_redirects_with_errors(): void
    {
        $this->from('/login')->post('/login', ['email' => ['a'], 'password' => 'x'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
    }

    public function test_register_throttle_uses_neutral_message(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/register', []);
        }

        $response = $this->postJson('/api/register', [])->assertStatus(429);

        $this->assertStringStartsWith('Terlalu banyak permintaan.', $response->json('message'));
    }

    public function test_missing_web_page_shows_indonesian_404(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_expired_session_page_shows_indonesian_419(): void
    {
        $this->view('errors.419', ['exception' => new \Symfony\Component\HttpKernel\Exception\HttpException(419)])
            ->assertSee('Sesi berakhir');
    }

    public function test_validation_messages_use_capitalised_attributes(): void
    {
        $response = $this->postJson('/api/register', []);

        $this->assertSame('Nama wajib diisi.', $response->json('errors.name.0'));
        $this->assertSame('Kata sandi wajib diisi.', $response->json('errors.password.0'));
    }
}
