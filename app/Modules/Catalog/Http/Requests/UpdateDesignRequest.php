<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Models\Design;

class UpdateDesignRequest extends StoreDesignRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('design'));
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
     * Desain yang disembunyikan admin tidak punya pilihan status; kiriman status diabaikan.
     *
     * @return array<int, mixed>
     */
    protected function statusRules(): array
    {
        return $this->isHiddenDesign() ? ['nullable'] : parent::statusRules();
    }

    /**
     * @return array<int, mixed>
     */
    protected function imagesRules(): array
    {
        return ['nullable', 'array', 'max:'.config('teman_arsitek.catalog.max_design_images')];
    }

    /**
     * @return array<string, mixed>
     */
    public function designData(): array
    {
        $data = parent::designData();

        if ($this->isHiddenDesign()) {
            unset($data['status']);
        }

        return $data;
    }

    /**
     * @return list<int>
     */
    public function removeImageIds(): array
    {
        return array_map('intval', $this->safe()->array('remove_image_ids'));
    }

    private function isHiddenDesign(): bool
    {
        $design = $this->route('design');

        return $design instanceof Design && $design->status === DesignStatus::Hidden;
    }
}
