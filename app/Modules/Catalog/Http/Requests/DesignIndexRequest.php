<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\DesignStatus;
use Illuminate\Foundation\Http\FormRequest;

class DesignIndexRequest extends FormRequest
{
    private const ALL = 'all';

    protected $redirectRoute = 'catalog.designs.index';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $allowed = array_merge(array_column(DesignStatus::cases(), 'value'), [self::ALL]);

        return ['status' => ['nullable', 'in:'.implode(',', $allowed)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['status.in' => 'Filter status tidak dikenal.'];
    }

    public function status(): ?DesignStatus
    {
        return DesignStatus::tryFrom((string) $this->validated('status'));
    }

    public function statusParam(): string
    {
        return $this->status()?->value ?? self::ALL;
    }
}
