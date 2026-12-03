<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\LocationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveLocationRequest extends FormRequest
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
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('locations', 'name')->where('type', $this->input('type'))->ignore($this->route('location')),
            ],
            'type' => ['required', Rule::enum(LocationType::class)],
            'province' => ['required', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kota/kabupaten wajib diisi.',
            'name.max' => 'Nama kota/kabupaten maksimal :max karakter.',
            'name.unique' => 'Lokasi ini sudah terdaftar.',
            'type.required' => 'Pilih jenis: Kota atau Kabupaten.',
            'type.enum' => 'Pilih jenis: Kota atau Kabupaten.',
            'province.required' => 'Provinsi wajib diisi.',
            'province.max' => 'Provinsi maksimal :max karakter.',
        ];
    }

    /**
     * @return array{name: string, type: string, province: string}
     */
    public function locationData(): array
    {
        return $this->safe()->only(['name', 'type', 'province']);
    }
}
