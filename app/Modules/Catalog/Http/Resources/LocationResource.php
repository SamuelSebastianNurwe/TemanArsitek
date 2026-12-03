<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Location
 */
class LocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'province' => $this->province,
            'label' => $this->label(),
            'architect_profiles_count' => $this->whenCounted('architectProfiles'),
        ];
    }
}
