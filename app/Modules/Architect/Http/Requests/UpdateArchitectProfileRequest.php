<?php

namespace App\Modules\Architect\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Kepemilikan & status yang boleh diedit diperiksa di ArchitectProfilePolicy.
 */
class UpdateArchitectProfileRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'specialization' => ['nullable', 'string', 'max:100'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:'.config('teman_arsitek.architect.max_experience_years')],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s]+$/', 'min:8', 'max:20'],
            'photo' => [
                'nullable',
                'file',
                'mimes:'.config('teman_arsitek.uploads.image_mimes'),
                'max:'.config('teman_arsitek.uploads.max_image_kb'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = config('teman_arsitek.uploads.max_image_kb') / 1024;

        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'experience_years.integer' => 'Pengalaman harus berupa angka tahun.',
            'experience_years.min' => 'Pengalaman tidak boleh kurang dari :min tahun.',
            'experience_years.max' => 'Pengalaman maksimal :max tahun.',
            'location_id.exists' => 'Pilih kota/kabupaten dari daftar.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, dan -.',
            'phone.min' => 'Nomor telepon minimal :min karakter.',
            'photo.file' => 'Foto harus berupa berkas gambar.',
            'photo.mimes' => 'Foto harus berformat JPG atau PNG.',
            'photo.max' => "Ukuran foto maksimal {$maxMb} MB.",
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama lengkap',
            'bio' => 'Bio',
            'specialization' => 'Keahlian',
            'location_id' => 'Kota/kabupaten domisili',
            'experience_years' => 'Pengalaman',
            'phone' => 'Nomor telepon',
            'photo' => 'Foto profil',
        ];
    }

    /**
     * Data profil tanpa berkas foto.
     *
     * @return array<string, mixed>
     */
    public function profileData(): array
    {
        return $this->safe()->except('photo');
    }
}
