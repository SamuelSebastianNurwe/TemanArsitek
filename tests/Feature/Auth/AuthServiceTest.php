<?php

namespace Tests\Feature\Auth;

use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Exceptions\AccountInactiveException;
use App\Modules\Auth\Exceptions\InvalidCredentialsException;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): AuthService
    {
        return app(AuthService::class);
    }

    public function test_register_hashes_password_and_sets_active_role(): void
    {
        $user = $this->service()->register(['name' => 'Rina', 'email' => 'rina@x.test', 'password' => 'rahasia123', 'role' => 'architect']);

        $this->assertNotSame('rahasia123', $user->getRawOriginal('password'));
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertSame(UserRole::Architect, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
    }

    public function test_wrong_email_and_wrong_password_throw_same_exception(): void
    {
        User::factory()->create(['email' => 'a@x.test', 'password' => 'benar12345']);
        $messages = [];

        foreach ([['tidak@ada.test', 'benar12345'], ['a@x.test', 'salah12345']] as [$email, $password]) {
            try {
                $this->service()->attemptLogin($email, $password);
                $this->fail('Exception diharapkan.');
            } catch (InvalidCredentialsException $e) {
                $messages[] = $e->getMessage();
            }
        }

        $this->assertSame('Email atau kata sandi tidak valid.', $messages[0]);
        $this->assertSame($messages[0], $messages[1]);
    }

    public function test_successful_login_returns_user(): void
    {
        $user = User::factory()->create(['password' => 'benar12345']);

        $this->assertTrue($this->service()->attemptLogin($user->email, 'benar12345')->is($user));
    }

    public function test_inactive_account_throws_after_correct_credentials(): void
    {
        $user = User::factory()->inactive()->create(['password' => 'benar12345']);

        $this->expectException(AccountInactiveException::class);
        $this->expectExceptionMessage('Akun Anda dinonaktifkan.');
        $this->service()->attemptLogin($user->email, 'benar12345');
    }

    public function test_inactive_account_with_wrong_password_gets_generic_message(): void
    {
        $user = User::factory()->inactive()->create(['password' => 'benar12345']);

        $this->expectException(InvalidCredentialsException::class);
        $this->service()->attemptLogin($user->email, 'salah12345');
    }

    public function test_token_is_stored_hashed_and_can_be_revoked(): void
    {
        $user = User::factory()->create();
        $plain = $this->service()->issueApiToken($user);

        $this->assertSame(80, strlen($plain));
        $this->assertSame(hash('sha256', $plain), $user->fresh()->api_token);
        $this->assertTrue($this->service()->findUserByApiToken($plain)->is($user));

        $this->service()->revokeApiToken($user);

        $this->assertNull($this->service()->findUserByApiToken($plain));
    }

    public function test_unknown_token_finds_nobody(): void
    {
        $this->assertNull($this->service()->findUserByApiToken('tidak-ada'));
    }

    public function test_exceptions_render_json_for_api_with_correct_status(): void
    {
        $api = Request::create('/api/login', 'POST');

        $invalid = (new InvalidCredentialsException)->render($api);
        $inactive = (new AccountInactiveException)->render($api);

        $this->assertSame(401, $invalid->getStatusCode());
        $this->assertSame('Email atau kata sandi tidak valid.', $invalid->getData(true)['message']);
        $this->assertSame(403, $inactive->getStatusCode());
        $this->assertSame('Akun Anda dinonaktifkan.', $inactive->getData(true)['message']);
    }

    public function test_exception_renders_redirect_with_errors_for_web(): void
    {
        $web = Request::create('/login', 'POST', ['email' => 'a@x.test']);
        $web->setLaravelSession($this->app['session.store']);
        $this->app->instance('request', $web);

        $response = (new InvalidCredentialsException)->render($web);

        $this->assertTrue($response->isRedirection());
        $this->assertSame('Email atau kata sandi tidak valid.', $response->getSession()->get('errors')->first('email'));
    }

    public function test_unknown_email_still_runs_hash_check(): void
    {
        Hash::shouldReceive('make')->zeroOrMoreTimes()->andReturn(password_hash('dummy', PASSWORD_BCRYPT));
        Hash::shouldReceive('check')->once()->andReturn(false);

        $this->expectException(InvalidCredentialsException::class);

        $this->service()->attemptLogin('tidak-ada@contoh.test', 'rahasia123');
    }
}
