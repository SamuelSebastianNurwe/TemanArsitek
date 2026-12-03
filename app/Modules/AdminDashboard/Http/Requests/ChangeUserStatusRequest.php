<?php

namespace App\Modules\AdminDashboard\Http\Requests;

use App\Modules\Auth\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeUserStatusRequest extends FormRequest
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
            'status' => ['required', Rule::enum(UserStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status akun harus Aktif atau Nonaktif.',
            'status.enum' => 'Status akun harus Aktif atau Nonaktif.',
        ];
    }

    public function status(): UserStatus
    {
        return UserStatus::from($this->validated('status'));
    }
}
