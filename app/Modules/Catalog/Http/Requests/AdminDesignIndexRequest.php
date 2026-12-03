<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\DesignStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminDesignIndexRequest extends FormRequest
{
    /** Nilai filter "Semua" (tanpa filter status). */
    public const ALL_STATUSES = 'all';

    protected $redirectRoute = 'catalog.admin.designs.index';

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
            'status' => ['nullable', Rule::in([...array_column(DesignStatus::cases(), 'value'), self::ALL_STATUSES])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'Kata kunci pencarian maksimal :max karakter.',
            'status.in' => 'Status desain tidak dikenal.',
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

    public function status(): ?DesignStatus
    {
        return DesignStatus::tryFrom((string) $this->validated('status'));
    }
}
