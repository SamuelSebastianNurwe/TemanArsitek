<?php

namespace App\Modules\Search\Http\Requests;

use App\Modules\Catalog\Http\Requests\Concerns\NormalizesRupiah;
use App\Modules\Search\Enums\SearchSort;
use App\Modules\Search\Enums\SearchType;
use App\Modules\Search\Support\SearchCriteria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SearchRequest extends FormRequest
{
    use NormalizesRupiah;

    /** Galat validasi web kembali ke /cari tanpa parameter, sehingga tidak ada loop redirect (P-14). */
    protected $redirectRoute = 'search.index';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiah('min_price', 'max_price');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $maxPrice = config('teman_arsitek.catalog.max_price');

        return [
            'q' => ['nullable', 'string', 'max:'.config('teman_arsitek.search.keyword_max_length')],
            'location' => ['nullable', 'integer', 'exists:locations,id'],
            'category' => ['nullable', 'string', 'exists:categories,slug'],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:'.$maxPrice],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:'.$maxPrice],
            'sort' => ['nullable', Rule::enum(SearchSort::class)],
            'type' => ['nullable', Rule::enum(SearchType::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.max' => 'Kata kunci maksimal :max karakter.',
            'location.*' => 'Lokasi tidak dikenal.',
            'category.*' => 'Kategori tidak dikenal.',
            'sort.*' => 'Urutan tidak dikenal.',
            'type.*' => 'Jenis pencarian tidak dikenal.',
            'min_price.integer' => 'Harga harus berupa angka rupiah.',
            'max_price.integer' => 'Harga harus berupa angka rupiah.',
            'min_price.min' => 'Harga tidak boleh negatif.',
            'max_price.min' => 'Harga tidak boleh negatif.',
            'min_price.max' => 'Harga terlalu besar.',
            'max_price.max' => 'Harga terlalu besar.',
            'page.*' => 'Nomor halaman tidak valid.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $min = $this->input('min_price');
            $max = $this->input('max_price');

            if (filled($min) && filled($max) && (int) $min > (int) $max) {
                $validator->errors()->add('min_price', 'Harga minimum tidak boleh lebih besar dari harga maksimum.');
            }
        }];
    }

    public function criteria(): SearchCriteria
    {
        $data = $this->validated();

        return new SearchCriteria(
            keyword: filled($data['q'] ?? null) ? trim($data['q']) : null,
            locationId: isset($data['location']) ? (int) $data['location'] : null,
            categorySlug: $data['category'] ?? null,
            minPrice: isset($data['min_price']) ? (int) $data['min_price'] : null,
            maxPrice: isset($data['max_price']) ? (int) $data['max_price'] : null,
            sort: SearchSort::tryFrom((string) ($data['sort'] ?? '')) ?? SearchSort::Newest,
            type: SearchType::tryFrom((string) ($data['type'] ?? '')) ?? SearchType::Designs,
        );
    }
}
