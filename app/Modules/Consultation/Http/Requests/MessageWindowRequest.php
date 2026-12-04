<?php

namespace App\Modules\Consultation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MessageWindowRequest extends FormRequest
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
            'after' => ['nullable', 'integer', 'min:0'],
            'before' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * Parameter yang salah dialihkan ke percakapan tanpa query (mencegah loop).
     */
    protected function getRedirectUrl(): string
    {
        return route('consultation.show', $this->route('consultation'));
    }

    public function afterId(): ?int
    {
        $value = $this->validated('after');

        return $value === null ? null : (int) $value;
    }

    public function beforeId(): ?int
    {
        $value = $this->validated('before');

        return $value === null ? null : (int) $value;
    }
}
