<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\ServicePackageType;
use App\Modules\Catalog\Http\Requests\Concerns\NormalizesRupiah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServicePackageRequest extends FormRequest
{
    use NormalizesRupiah;

    public function authorize(): bool
    {
        $package = $this->route('package');

        return $package === null || $this->user()->can('update', $package);
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiah('price_min', 'price_max');

        if ($this->input('price_max') === '') {
            $this->merge(['price_max' => null]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $maxPrice = config('teman_arsitek.catalog.max_price');

        return [
            'type' => ['required', Rule::enum(ServicePackageType::class)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price_min' => ['required', 'integer', 'min:1', 'max:'.$maxPrice],
            'price_max' => [
                'nullable',
                'integer',
                'gte:price_min',
                'max:'.$maxPrice,
                'prohibited_if:type,'.ServicePackageType::Consultation->value,
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Pilih jenis paket.',
            'type.enum' => 'Pilih jenis paket.',
            'name.required' => 'Nama paket wajib diisi.',
            'name.max' => 'Nama paket maksimal :max karakter.',
            'description.max' => 'Deskripsi maksimal :max karakter.',
            'price_min.required' => 'Harga wajib diisi.',
            'price_min.integer' => 'Harga harus berupa angka rupiah.',
            'price_min.min' => 'Harga minimal Rp 1.',
            'price_min.max' => 'Harga terlalu besar.',
            'price_max.integer' => 'Harga harus berupa angka rupiah.',
            'price_max.max' => 'Harga terlalu besar.',
            'price_max.gte' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.',
            'price_max.prohibited_if' => 'Konsultasi berbayar memakai harga tetap; kosongkan harga maksimum.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function packageData(): array
    {
        $safe = $this->safe();

        return [
            'type' => ServicePackageType::from($safe->input('type')),
            'name' => $safe->input('name'),
            'description' => $safe->input('description'),
            'price_min' => (int) $safe->input('price_min'),
            'price_max' => $safe->input('price_max') === null ? null : (int) $safe->input('price_max'),
            'is_active' => $safe->boolean('is_active'),
        ];
    }
}
