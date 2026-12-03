<?php

namespace Tests\Feature\Auth;

use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthRequestValidationTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Budi',
            'email' => 'budi@mail.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'client',
        ], $override);
    }

    private function validate(array $data)
    {
        $request = new RegisterRequest;

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }

    private function resolved(string $class, array $data)
    {
        $request = $class::create('/', 'POST', $data);
        $request->setContainer(app())->setRedirector(app('redirect'));
        $request->validateResolved();

        return $request;
    }

    public static function invalidRegisterPayloads(): array
    {
        return [
            'nama kosong' => [['name' => ''], 'name'],
            'nama 101 karakter' => [['name' => str_repeat('a', 101)], 'name'],
            'email tidak valid' => [['email' => 'bukan-email'], 'email'],
            'email sudah ada' => [['email' => 'ada@mail.com'], 'email'],
            'kata sandi 7 karakter' => [['password' => 'pendek7', 'password_confirmation' => 'pendek7'], 'password'],
            'konfirmasi beda' => [['password_confirmation' => 'lain12345'], 'password'],
            'peran admin' => [['role' => 'admin'], 'role'],
            'peran tidak dikenal' => [['role' => 'pelanggan'], 'role'],
        ];
    }

    #[DataProvider('invalidRegisterPayloads')]
    public function test_invalid_register_payload_fails(array $override, string $field): void
    {
        User::factory()->create(['email' => 'ada@mail.com']);

        $validator = $this->validate($this->validPayload($override));

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public function test_valid_payload_passes(): void
    {
        $this->assertFalse($this->validate($this->validPayload())->fails());
    }

    public function test_messages_are_indonesian(): void
    {
        $short = $this->validate($this->validPayload(['password' => 'pendek7', 'password_confirmation' => 'pendek7']));
        $this->assertSame('Kata sandi minimal 8 karakter.', $short->errors()->first('password'));

        $admin = $this->validate($this->validPayload(['role' => 'admin']));
        $this->assertSame('Peran harus Klien atau Arsitek.', $admin->errors()->first('role'));

        $empty = $this->validate($this->validPayload(['name' => '']));
        $this->assertSame('Nama wajib diisi.', $empty->errors()->first('name'));
    }

    public function test_email_is_normalized_for_register_and_login(): void
    {
        $request = $this->resolved(RegisterRequest::class, $this->validPayload(['email' => ' Budi@Mail.COM ']));
        $user = app(AuthService::class)->register($request->validated());

        $this->assertSame('budi@mail.com', $user->email);

        $login = $this->resolved(LoginRequest::class, ['email' => ' BUDI@mail.com ', 'password' => 'rahasia123']);
        $this->assertSame('budi@mail.com', $login->validated()['email']);
        $this->assertTrue(app(AuthService::class)->attemptLogin($login->validated()['email'], 'rahasia123')->is($user));
    }

    public function test_normalized_email_triggers_unique_rule(): void
    {
        User::factory()->create(['email' => 'budi@mail.com']);

        $this->expectException(ValidationException::class);
        $this->resolved(RegisterRequest::class, $this->validPayload(['email' => ' Budi@Mail.COM ']));
    }

    public function test_register_ignores_status_and_token_fields(): void
    {
        $request = $this->resolved(RegisterRequest::class, $this->validPayload(['status' => 'inactive', 'api_token' => 'abc']));
        $user = app(AuthService::class)->register($request->validated());

        $this->assertTrue($user->fresh()->isActive());
        $this->assertNull($user->fresh()->api_token);
    }
}
