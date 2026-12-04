<?php

namespace App\Modules\Booking\Http\Requests;

use App\Modules\Booking\Enums\BookingFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingIndexRequest extends FormRequest
{
    protected $redirectRoute = 'booking.client.index';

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

    public function filter(): BookingFilter
    {
        return BookingFilter::tryFrom((string) $this->validated('filter')) ?? BookingFilter::Open;
    }
}
