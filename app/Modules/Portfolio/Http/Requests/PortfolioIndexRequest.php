<?php

namespace App\Modules\Portfolio\Http\Requests;

use App\Modules\Portfolio\Enums\PortfolioStatus;
use Illuminate\Foundation\Http\FormRequest;

class PortfolioIndexRequest extends FormRequest
{
    private const ALL = 'all';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $allowed = array_merge(array_column(PortfolioStatus::cases(), 'value'), [self::ALL]);

        return ['status' => ['nullable', 'in:'.implode(',', $allowed)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['status.in' => 'Filter status tidak dikenal.'];
    }

    public function status(): ?PortfolioStatus
    {
        return PortfolioStatus::tryFrom((string) $this->validated('status'));
    }

    public function statusParam(): string
    {
        return $this->status()?->value ?? self::ALL;
    }
}
