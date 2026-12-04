<?php

namespace App\Modules\Booking\Http\Requests;

use App\Modules\Booking\Enums\BookingFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filter daftar pesanan API; nilai yang sah bergantung pada peran (klien: open|closed|all).
 */
class ApiBookingIndexRequest extends FormRequest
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
        return ['filter' => ['nullable', Rule::enum(BookingFilter::class)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['filter.*' => 'Filter pesanan tidak dikenal.'];
    }

    public function clientFilter(): BookingFilter
    {
        return BookingFilter::tryFrom((string) $this->validated('filter')) ?? BookingFilter::Open;
    }
}
