<?php

namespace App\Modules\Payment\Http\Requests;

use App\Modules\Payment\Enums\PayoutStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayoutIndexRequest extends FormRequest
{
    protected $redirectRoute = 'payment.admin.payouts.index';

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
            'status' => ['nullable', Rule::enum(PayoutStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.enum' => 'Status penyaluran tidak dikenal.',
            'search.max' => 'Kata kunci pencarian maksimal :max karakter.',
        ];
    }

    /**
     * Tab aktif; bawaan pending.
     */
    public function status(): PayoutStatus
    {
        return PayoutStatus::tryFrom((string) $this->validated('status')) ?? PayoutStatus::Pending;
    }

    public function search(): ?string
    {
        return $this->validated('search');
    }
}
