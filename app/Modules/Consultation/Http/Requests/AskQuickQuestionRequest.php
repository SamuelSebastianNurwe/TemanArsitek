<?php

namespace App\Modules\Consultation\Http\Requests;

use App\Modules\Consultation\Enums\QuickTopic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AskQuickQuestionRequest extends FormRequest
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
        return [
            'topic' => ['required', Rule::enum(QuickTopic::class)],
            'question' => [
                'required',
                'string',
                'min:'.config('teman_arsitek.consultation.message_min_length'),
                'max:'.config('teman_arsitek.consultation.message_max_length'),
            ],
            'architect_id' => ['nullable', 'integer', 'digits_between:1,18'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'topic.*' => 'Pilih topik pertanyaan.',
            'question.required' => 'Pertanyaan wajib diisi.',
            'question.min' => 'Pertanyaan minimal :min karakter.',
            'question.max' => 'Pertanyaan maksimal :max karakter.',
            'architect_id.*' => 'Arsitek tidak ditemukan.',
        ];
    }

    public function topic(): QuickTopic
    {
        return QuickTopic::from($this->validated('topic'));
    }

    public function question(): string
    {
        return (string) $this->validated('question');
    }

    public function architectId(): ?int
    {
        $id = $this->validated('architect_id');

        return $id === null ? null : (int) $id;
    }
}
