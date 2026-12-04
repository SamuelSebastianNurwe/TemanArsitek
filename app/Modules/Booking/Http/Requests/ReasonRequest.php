<?php

namespace App\Modules\Booking\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Alasan wajib: menolak pesanan (arsitek) dan membatalkan pesanan (klien).
 */
class ReasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:'.config('teman_arsitek.booking.reason_max_length')]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan wajib diisi.',
            'reason.max' => 'Alasan maksimal :max karakter.',
        ];
    }

    public function reason(): string
    {
        return (string) $this->validated('reason');
    }
}
