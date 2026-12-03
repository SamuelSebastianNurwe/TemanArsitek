<?php

namespace App\Modules\Consultation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RequestConsultationRequest extends FormRequest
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
            'service_id' => ['required', 'integer', 'digits_between:1,18'],
            'topic' => ['required', 'string', 'max:'.config('teman_arsitek.consultation.topic_max_length')],
            'message' => [
                'required',
                'string',
                'min:'.config('teman_arsitek.consultation.message_min_length'),
                'max:'.config('teman_arsitek.consultation.message_max_length'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'service_id.*' => 'Pilih paket konsultasi.',
            'topic.required' => 'Topik konsultasi wajib diisi.',
            'topic.max' => 'Topik konsultasi maksimal :max karakter.',
            'message.required' => 'Jelaskan kebutuhan Anda minimal :min karakter.',
            'message.min' => 'Jelaskan kebutuhan Anda minimal :min karakter.',
            'message.max' => 'Kebutuhan maksimal :max karakter.',
        ];
    }

    public function serviceId(): int
    {
        return (int) $this->validated('service_id');
    }

    public function topic(): string
    {
        return (string) $this->validated('topic');
    }

    public function message(): string
    {
        return (string) $this->validated('message');
    }
}
