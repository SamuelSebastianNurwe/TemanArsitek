<?php

namespace App\Modules\Engagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveReviewRequest extends FormRequest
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
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => [
                'required',
                'string',
                'min:'.config('teman_arsitek.engagement.review_min_length'),
                'max:'.config('teman_arsitek.engagement.review_max_length'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.*' => 'Pilih peringkat 1 sampai 5.',
            'comment.required' => 'Ulasan wajib diisi.',
            'comment.min' => 'Ulasan minimal :min karakter.',
            'comment.max' => 'Ulasan maksimal :max karakter.',
        ];
    }

    public function rating(): int
    {
        return (int) $this->validated('rating');
    }

    public function comment(): string
    {
        return (string) $this->validated('comment');
    }
}
