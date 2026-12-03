<?php

namespace Tests\Feature\Auth;

use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'rahasia123';

    /**
     * @return array<string, string>
     */
    private function registerPayload(string $role = 'client', string $email = 'budi@x.test'): array
    {
        return [
            'name' => 'Budi',
            'email' => $email,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'role' => $role,
        ];
    }

    private function loginToken(User $user): string
    {
        return $this->postJson('/api/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk()
            ->json('data.token');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function userWithPassword(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['password' => self::PASSWORD]);
    }

    private function failLogin(string $email): TestResponse
    {
        return $this->postJson('/api/login', ['email' => $email, 'password' => 'salah-salah']);
    }

    public function test_register_client_returns_201_with_token_and_without_secrets(): void
    {
        $this->postJson('/api/register', $this->registerPayload())
            ->assertCreated()
            ->assertJsonPath('message', 'Registrasi berhasil.')
            ->assertJsonPath('data.user.role', 'client')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.api_token')
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email', 'role', 'role_label', 'status', 'status_label'], 'token']]);
    }

    public function test_register_architect_succeeds(): void
    {
        $this->postJson('/api/register', $this->registerPayload('architect'))
            ->assertCreated()
            ->assertJsonPath('data.user.role', 'architect');
    }

    public function test_register_admin_role_is_rejected_with_422(): void
    {
        $this->postJson('/api/register', $this->registerPayload('admin'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertFalse(User::where('role', UserRole::Admin)->exists());
    }

    public function test_login_success_returns_token_usable_on_me(): void
    {
        $user = $this->userWithPassword();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('message', 'Berhasil masuk.');

        $this->withToken($this->loginToken($user))
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('message', 'OK')
            ->assertJsonPath('data.user.email', $user->email);
    }

    public function test_login_wrong_password_and_unknown_email_return_identical_401(): void
    {
        $user = $this->userWithPassword();

        $wrongPassword = $this->failLogin($user->email)->assertUnauthorized();
        $unknownEmail = $this->failLogin('tidak@ada.test')->assertUnauthorized();

        $this->assertSame('Email atau kata sandi tidak valid.', $wrongPassword->json('message'));
        $this->assertSame($wrongPassword->json('message'), $unknownEmail->json('message'));
    }

    public function test_login_inactive_account_returns_403(): void
    {
        $user = $this->userWithPassword(['status' => UserStatus::Inactive]);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun Anda dinonaktifkan.');
    }

    public function test_login_validation_returns_422(): void
    {
        $this->postJson('/api/login', ['email' => '', 'password' => self::PASSWORD])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_new_login_revokes_previous_token(): void
    {
        $user = $this->userWithPassword();
        $first = $this->loginToken($user);
        $this->loginToken($user);

        $this->withToken($first)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_logout_revokes_token(): void
    {
        $token = $this->loginToken($this->userWithPassword());

        $this->withToken($token)->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Berhasil keluar.');

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_me_without_token_401_and_invalid_token_401(): void
    {
        $this->getJson('/api/me')->assertUnauthorized()->assertJsonPath('message', 'Anda belum masuk.');
        $this->withToken('token-ngawur')->getJson('/api/me')->assertUnauthorized()->assertJsonPath('message', 'Anda belum masuk.');
    }

    public function test_token_of_user_deactivated_later_gets_403_and_is_revoked(): void
    {
        $user = $this->userWithPassword();
        $token = $this->loginToken($user);

        $user->forceFill(['status' => UserStatus::Inactive])->save();
        $this->withToken($token)->getJson('/api/me')
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun Anda dinonaktifkan.');

        $user->forceFill(['status' => UserStatus::Active])->save();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->failLogin('budi@x.test')->assertUnauthorized();
        }

        $response = $this->failLogin('budi@x.test')->assertStatus(429);

        $this->assertStringStartsWith('Terlalu banyak percobaan masuk.', $response->json('message'));
    }

    public function test_login_throttle_key_ignores_email_case(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->failLogin('Budi@x.test');
        }

        $this->failLogin('budi@x.test')->assertStatus(429);
    }

    public function test_api_errors_are_json_without_accept_header(): void
    {
        $this->post('/api/register', [])->assertStatus(422)->assertHeader('content-type', 'application/json');
        $this->get('/api/me')->assertStatus(401)->assertHeader('content-type', 'application/json')
            ->assertJsonPath('message', 'Anda belum masuk.');
        $this->get('/api/tidak-ada')->assertStatus(404)->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_get_logout_on_api_returns_405(): void
    {
        $this->getJson('/api/logout')->assertStatus(405);
    }
}
