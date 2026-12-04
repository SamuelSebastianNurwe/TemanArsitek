<?php

namespace App\Modules\Booking\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Menolak penawaran: alasan boleh kosong (C1).
 */
class DeclineOfferRequest extends FormRequest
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
        return ['reason' => ['nullable', 'string', 'max:'.config('teman_arsitek.booking.reason_max_length')]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['reason.max' => 'Alasan maksimal :max karakter.'];
    }

    public function reason(): ?string
    {
        $reason = $this->validated('reason');

        return $reason === null || trim($reason) === '' ? null : trim($reason);
    }
}
