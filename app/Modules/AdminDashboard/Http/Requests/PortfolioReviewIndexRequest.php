<?php

namespace App\Modules\AdminDashboard\Http\Requests;

use App\Modules\Portfolio\Enums\PortfolioStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PortfolioReviewIndexRequest extends FormRequest
{
    /** Nilai filter "Semua" (tanpa filter status). */
    public const ALL_STATUSES = 'all';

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
            'status' => ['nullable', Rule::in([...array_column(PortfolioStatus::cases(), 'value'), self::ALL_STATUSES])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'Kata kunci pencarian maksimal :max karakter.',
            'status.in' => 'Status portofolio tidak dikenal.',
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

    public function status(): ?PortfolioStatus
    {
        return PortfolioStatus::tryFrom((string) $this->validated('status'));
    }
}
