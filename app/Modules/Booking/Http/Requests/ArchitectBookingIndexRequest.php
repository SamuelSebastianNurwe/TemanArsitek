<?php

namespace App\Modules\Booking\Http\Requests;

use App\Modules\Booking\Enums\ArchitectBookingFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArchitectBookingIndexRequest extends FormRequest
{
    protected $redirectRoute = 'booking.architect.index';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['filter' => ['nullable', Rule::enum(ArchitectBookingFilter::class)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['filter.*' => 'Filter pesanan tidak dikenal.'];
    }

    public function filter(): ArchitectBookingFilter
    {
        return ArchitectBookingFilter::tryFrom((string) $this->validated('filter')) ?? ArchitectBookingFilter::Pending;
    }
}
