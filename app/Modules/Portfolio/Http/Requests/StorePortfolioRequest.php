<?php

namespace App\Modules\Portfolio\Http\Requests;

use App\Modules\Portfolio\Enums\BuildingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class StorePortfolioRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'building_type' => ['required', Rule::enum(BuildingType::class)],
            'year' => ['required', 'integer', 'min:'.config('teman_arsitek.portfolio.min_year'), 'max:'.now()->year],
            'location' => ['required', 'string', 'max:150'],
            'images' => $this->imagesRules(),
            'images.*' => [
                'required',
                'file',
                'mimes:'.config('teman_arsitek.uploads.image_mimes'),
                'max:'.config('teman_arsitek.uploads.max_image_kb'),
            ],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<int, mixed>
     */
    protected function imagesRules(): array
    {
        return ['required', 'array', 'min:1', 'max:'.config('teman_arsitek.portfolio.max_images')];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = config('teman_arsitek.uploads.max_image_kb') / 1024;

        return [
            'title.required' => 'Judul karya wajib diisi.',
            'title.max' => 'Judul karya maksimal :max karakter.',
            'description.max' => 'Deskripsi maksimal :max karakter.',
            'building_type.required' => 'Pilih jenis bangunan.',
            'building_type.enum' => 'Pilih jenis bangunan.',
            'year.required' => 'Tahun wajib diisi.',
            'year.integer' => 'Tahun harus berupa angka.',
            'year.min' => 'Tahun harus antara :min dan :max.',
            'year.max' => 'Tahun harus antara :min dan :max.',
            'location.required' => 'Lokasi wajib diisi.',
            'location.max' => 'Lokasi maksimal :max karakter.',
            'images.required' => 'Pilih minimal satu foto karya.',
            'images.min' => 'Pilih minimal satu foto karya.',
            'images.max' => 'Maksimal :max foto per portofolio.',
            'images.*.file' => 'Foto harus berupa berkas gambar.',
            'images.*.mimes' => 'Format harus JPG atau PNG.',
            'images.*.max' => "Ukuran foto maksimal {$maxMb} MB.",
            'images.*.uploaded' => "Foto gagal diunggah. Pastikan ukurannya maksimal {$maxMb} MB.",
            'captions.*.max' => 'Keterangan foto maksimal :max karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'Judul karya',
            'building_type' => 'Jenis bangunan',
            'year' => 'Tahun',
            'location' => 'Lokasi',
            'description' => 'Deskripsi',
            'images' => 'Foto karya',
        ];
    }

    /**
     * @return array{title: string, description: ?string, building_type: string, year: int, location: string}
     */
    public function portfolioData(): array
    {
        return $this->safe()->only(['title', 'description', 'building_type', 'year', 'location']);
    }

    /**
     * @return list<UploadedFile>
     */
    public function images(): array
    {
        return array_values($this->file('images', []));
    }

    /**
     * @return array<int, ?string>
     */
    public function captions(): array
    {
        return $this->safe()->array('captions');
    }
}
