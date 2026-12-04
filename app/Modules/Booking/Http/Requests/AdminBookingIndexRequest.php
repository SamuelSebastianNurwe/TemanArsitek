<?php

namespace App\Modules\Booking\Http\Requests;

use App\Modules\Booking\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminBookingIndexRequest extends FormRequest
{
    /** Nilai tab "Semua" (tanpa filter status). */
    public const ALL_STATUSES = 'all';

    protected $redirectRoute = 'booking.admin.index';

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
            'status' => ['nullable', Rule::in([...array_column(BookingStatus::cases(), 'value'), self::ALL_STATUSES])],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'Status pesanan tidak dikenal.',
            'search.max' => 'Kata kunci pencarian maksimal :max karakter.',
        ];
    }

    /**
     * Nilai tab aktif; bawaan semua.
     */
    public function statusParam(): string
    {
        return $this->validated('status') ?? self::ALL_STATUSES;
    }

    public function status(): ?BookingStatus
    {
        return BookingStatus::tryFrom($this->statusParam());
    }

    public function search(): ?string
    {
        return $this->validated('search');
    }
}
