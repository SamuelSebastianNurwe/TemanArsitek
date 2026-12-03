<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ServicePackage
 */
class ServicePackageResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'name' => $this->name,
            'description' => $this->description,
            'price_min' => $this->price_min,
            'price_max' => $this->price_max,
            'price_label' => $this->priceLabel(),
            'is_active' => $this->is_active,
        ];
    }
}
