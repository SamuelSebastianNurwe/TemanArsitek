<?php

namespace App\Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdminReferenceIndexRequest extends FormRequest
{
    /** Dipakai halaman kategori dan lokasi; kembali ke halaman yang sama tanpa query string. */
    protected function getRedirectUrl(): string
    {
        return url($this->path());
    }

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
            'search' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'Kata kunci pencarian maksimal :max karakter.',
            'province.max' => 'Nama provinsi maksimal :max karakter.',
        ];
    }

    public function search(): ?string
    {
        return $this->validated('search');
    }

    public function province(): ?string
    {
        return $this->validated('province');
    }
}
