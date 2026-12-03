<?php

namespace App\Modules\AdminDashboard\Http\Requests;

use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'Kata kunci pencarian maksimal :max karakter.',
            'role.enum' => 'Peran tidak dikenal.',
            'status.enum' => 'Status akun tidak dikenal.',
        ];
    }

    public function search(): ?string
    {
        return $this->validated('search');
    }

    public function role(): ?UserRole
    {
        return UserRole::tryFrom((string) $this->validated('role'));
    }

    public function status(): ?UserStatus
    {
        return UserStatus::tryFrom((string) $this->validated('status'));
    }
}
