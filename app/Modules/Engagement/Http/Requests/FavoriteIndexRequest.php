<?php

namespace App\Modules\Engagement\Http\Requests;

use App\Modules\Engagement\Enums\FavoriteType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FavoriteIndexRequest extends FormRequest
{
    protected $redirectRoute = 'engagement.favorites.index';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['type' => ['nullable', Rule::enum(FavoriteType::class)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['type.*' => 'Jenis favorit tidak dikenal.'];
    }

    public function type(): FavoriteType
    {
        return FavoriteType::tryFrom((string) $this->validated('type')) ?? FavoriteType::Designs;
    }
}
