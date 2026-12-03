<?php

namespace App\Modules\Consultation\Http\Requests;

use App\Modules\Consultation\Enums\ConsultationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminConsultationIndexRequest extends FormRequest
{
    /** Nilai tab "Semua" (tanpa filter status). */
    public const ALL_STATUSES = 'all';

    protected $redirectRoute = 'consultation.admin.index';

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
            'status' => ['nullable', Rule::in([...array_column(ConsultationStatus::cases(), 'value'), self::ALL_STATUSES])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'Kata kunci pencarian maksimal :max karakter.',
            'status.in' => 'Status konsultasi tidak dikenal.',
        ];
    }

    public function search(): ?string
    {
        return $this->validated('search');
    }

    /**
     * Nilai tab aktif; bawaan awaiting_payment.
     */
    public function statusParam(): string
    {
        return $this->validated('status') ?? ConsultationStatus::AwaitingPayment->value;
    }

    public function status(): ?ConsultationStatus
    {
        return ConsultationStatus::tryFrom($this->statusParam());
    }
}
