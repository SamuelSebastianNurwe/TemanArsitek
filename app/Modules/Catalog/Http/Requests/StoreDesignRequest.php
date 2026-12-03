<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Http\Requests\Concerns\NormalizesRupiah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class StoreDesignRequest extends FormRequest
{
    use NormalizesRupiah;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiah('price_min', 'price_max');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $catalog = config('teman_arsitek.catalog');

        return [
            'title' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price_min' => ['required', 'integer', 'min:1', 'max:'.$catalog['max_price']],
            'price_max' => ['required', 'integer', 'gte:price_min', 'max:'.$catalog['max_price']],
            'building_area' => ['nullable', 'integer', 'min:1', 'max:'.$catalog['max_area_m2']],
            'land_area' => ['nullable', 'integer', 'min:1', 'max:'.$catalog['max_area_m2']],
            'floors' => ['nullable', 'integer', 'min:1', 'max:'.$catalog['max_floors']],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:'.$catalog['max_rooms']],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:'.$catalog['max_rooms']],
            'status' => $this->statusRules(),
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
    protected function statusRules(): array
    {
        $choices = array_map(fn (DesignStatus $status) => $status->value, DesignStatus::architectChoices());

        return ['required', Rule::in($choices)];
    }

    /**
     * @return array<int, mixed>
     */
    protected function imagesRules(): array
    {
        return ['required', 'array', 'min:1', 'max:'.config('teman_arsitek.catalog.max_design_images')];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = config('teman_arsitek.uploads.max_image_kb') / 1024;

        return [
            'title.required' => 'Judul desain wajib diisi.',
            'title.max' => 'Judul desain maksimal :max karakter.',
            'category_id.required' => 'Pilih kategori desain.',
            'category_id.integer' => 'Pilih kategori desain.',
            'category_id.exists' => 'Pilih kategori desain.',
            'description.max' => 'Deskripsi maksimal :max karakter.',
            'price_min.required' => 'Harga minimum wajib diisi.',
            'price_max.required' => 'Harga maksimum wajib diisi.',
            'price_max.gte' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.',
            'price_min.integer' => 'Harga harus berupa angka rupiah.',
            'price_max.integer' => 'Harga harus berupa angka rupiah.',
            'price_min.min' => 'Harga minimum minimal Rp 1.',
            'price_min.max' => 'Harga terlalu besar.',
            'price_max.max' => 'Harga terlalu besar.',
            'status.required' => 'Pilih status desain.',
            'status.in' => 'Pilih status desain.',
            'images.required' => 'Pilih minimal satu foto desain.',
            'images.min' => 'Pilih minimal satu foto desain.',
            'images.max' => 'Maksimal :max foto per desain.',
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
            'title' => 'Judul desain',
            'category_id' => 'Kategori',
            'description' => 'Deskripsi',
            'price_min' => 'Harga minimum',
            'price_max' => 'Harga maksimum',
            'building_area' => 'Luas bangunan',
            'land_area' => 'Luas tanah',
            'floors' => 'Jumlah lantai',
            'bedrooms' => 'Kamar tidur',
            'bathrooms' => 'Kamar mandi',
            'images' => 'Foto desain',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function designData(): array
    {
        $data = $this->safe()->only([
            'title', 'category_id', 'description', 'price_min', 'price_max',
            'building_area', 'land_area', 'floors', 'bedrooms', 'bathrooms',
        ]);
        $status = DesignStatus::tryFrom((string) $this->safe()->input('status'));

        return $status === null ? $data : $data + ['status' => $status];
    }

    /**
     * @return list<UploadedFile>
     */
    public function images(): array
    {
        return array_values($this->file('images', []));
    }

    /**
     * Keterangan sejajar dengan images(): caption[k] milik gambar ber-key k pada request.
     *
     * @return list<?string>
     */
    public function captions(): array
    {
        $captions = $this->safe()->array('captions');

        return array_map(fn ($key) => $captions[$key] ?? null, array_keys($this->file('images', [])));
    }
}
