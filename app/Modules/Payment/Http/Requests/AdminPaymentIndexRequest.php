<?php

namespace App\Modules\Payment\Http\Requests;

use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminPaymentIndexRequest extends FormRequest
{
    /** Nilai tab "Semua" (tanpa filter status). */
    public const ALL_STATUSES = 'all';

    protected $redirectRoute = 'payment.admin.payments.index';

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
            'status' => ['nullable', Rule::in([...array_column(PaymentStatus::cases(), 'value'), self::ALL_STATUSES])],
            'type' => ['nullable', Rule::enum(PayableType::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'Status pembayaran tidak dikenal.',
            'type.enum' => 'Jenis pembayaran tidak dikenal.',
            'search.max' => 'Kata kunci pencarian maksimal :max karakter.',
        ];
    }

    /**
     * Nilai tab aktif; bawaan submitted.
     */
    public function statusParam(): string
    {
        return $this->validated('status') ?? PaymentStatus::Submitted->value;
    }

    public function status(): ?PaymentStatus
    {
        return PaymentStatus::tryFrom($this->statusParam());
    }

    public function type(): ?PayableType
    {
        return PayableType::tryFrom((string) $this->validated('type'));
    }

    public function search(): ?string
    {
        return $this->validated('search');
    }
}
