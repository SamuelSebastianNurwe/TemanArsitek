<?php

namespace App\Modules\Payment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReleasePayoutRequest extends FormRequest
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
        return [
            'transfer_reference' => ['required', 'string', 'max:'.config('teman_arsitek.payment.transfer_reference_max_length')],
            'note' => ['nullable', 'string', 'max:'.config('teman_arsitek.payment.reason_max_length')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transfer_reference.required' => 'Nomor referensi transfer wajib diisi.',
            'transfer_reference.string' => 'Nomor referensi transfer harus berupa teks.',
            'transfer_reference.max' => 'Nomor referensi transfer maksimal :max karakter.',
            'note.string' => 'Catatan harus berupa teks.',
            'note.max' => 'Catatan maksimal :max karakter.',
        ];
    }

    public function transferReference(): string
    {
        return trim($this->validated('transfer_reference'));
    }

    public function note(): ?string
    {
        $note = trim((string) $this->validated('note'));

        return $note === '' ? null : $note;
    }
}
