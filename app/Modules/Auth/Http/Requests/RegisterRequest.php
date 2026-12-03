<?php

namespace App\Modules\Auth\Http\Requests;

use App\Modules\Shared\Enums\UserRole;
use Illuminate\Validation\Rule;

class RegisterRequest extends AuthFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::enum(UserRole::class)->only(UserRole::registrable())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'email.unique' => 'Email sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'role.required' => 'Peran harus Klien atau Arsitek.',
            'role.enum' => 'Peran harus Klien atau Arsitek.',
        ];
    }
}
