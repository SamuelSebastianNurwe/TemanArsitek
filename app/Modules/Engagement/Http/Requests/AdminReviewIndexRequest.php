<?php

namespace App\Modules\Engagement\Http\Requests;

use App\Modules\Engagement\Enums\ReviewStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminReviewIndexRequest extends FormRequest
{
    /** Nilai filter "Semua" (tanpa filter status). */
    public const ALL_STATUSES = 'all';

    protected $redirectRoute = 'engagement.admin.reviews.index';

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
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([...array_column(ReviewStatus::cases(), 'value'), self::ALL_STATUSES])],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'Kata kunci pencarian maksimal :max karakter.',
            'status.in' => 'Status ulasan tidak dikenal.',
            'rating.integer' => 'Peringkat harus berupa angka.',
            'rating.between' => 'Peringkat harus antara :min dan :max.',
        ];
    }

    public function search(): ?string
    {
        return $this->validated('search');
    }

    /**
     * Nilai tab aktif; $default dipakai bila parameter status tidak dikirim.
     */
    public function statusParam(string $default): string
    {
        return $this->validated('status') ?? $default;
    }

    public function status(): ?ReviewStatus
    {
        return ReviewStatus::tryFrom((string) $this->validated('status'));
    }

    public function rating(): ?int
    {
        $rating = $this->validated('rating');

        return $rating === null ? null : (int) $rating;
    }
}
