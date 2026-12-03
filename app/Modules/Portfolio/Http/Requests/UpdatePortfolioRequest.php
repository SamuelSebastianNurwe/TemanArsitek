<?php

namespace App\Modules\Portfolio\Http\Requests;

class UpdatePortfolioRequest extends StorePortfolioRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('portfolio'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer', 'distinct'],
        ]);
    }

    /**
     * @return array<int, mixed>
     */
    protected function imagesRules(): array
    {
        return ['nullable', 'array', 'max:'.config('teman_arsitek.portfolio.max_images')];
    }

    /**
     * @return list<int>
     */
    public function removeImageIds(): array
    {
        return array_map('intval', $this->safe()->array('remove_image_ids'));
    }
}
