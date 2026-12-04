<?php

namespace App\Modules\Booking\Http\Requests;

use App\Modules\Catalog\Http\Requests\Concerns\NormalizesRupiah;
use Illuminate\Foundation\Http\FormRequest;

class SendOfferRequest extends FormRequest
{
    use NormalizesRupiah;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiah('offer_amount');
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'offer_amount' => ['required', 'integer', 'min:1', 'max:'.config('teman_arsitek.catalog.max_price')],
            'offer_scope' => ['required', 'string', 'max:'.config('teman_arsitek.booking.text_max_length')],
            'offer_duration_days' => ['required', 'integer', 'min:1', 'max:'.config('teman_arsitek.booking.max_duration_days')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $durationMessage = 'Durasi pengerjaan 1–'.config('teman_arsitek.booking.max_duration_days').' hari.';

        return [
            'offer_amount.required' => 'Nominal penawaran wajib diisi.',
            'offer_amount.*' => 'Nominal penawaran harus berupa angka rupiah.',
            'offer_scope.required' => 'Lingkup pekerjaan wajib diisi.',
            'offer_scope.max' => 'Lingkup pekerjaan maksimal :max karakter.',
            'offer_duration_days.*' => $durationMessage,
        ];
    }

    public function amount(): int
    {
        return (int) $this->validated('offer_amount');
    }

    public function scope(): string
    {
        return (string) $this->validated('offer_scope');
    }

    public function durationDays(): int
    {
        return (int) $this->validated('offer_duration_days');
    }
}
