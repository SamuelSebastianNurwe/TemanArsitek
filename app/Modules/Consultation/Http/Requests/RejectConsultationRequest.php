<?php

namespace App\Modules\Consultation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectConsultationRequest extends FormRequest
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
        return ['reason' => ['required', 'string', 'max:'.config('teman_arsitek.consultation.reason_max_length')]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.max' => 'Alasan penolakan maksimal :max karakter.',
        ];
    }

    public function reason(): string
    {
        return (string) $this->validated('reason');
    }
}
