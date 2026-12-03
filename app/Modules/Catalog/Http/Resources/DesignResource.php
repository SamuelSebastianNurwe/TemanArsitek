<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Design;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Design
 */
class DesignResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'price_min' => $this->price_min,
            'price_max' => $this->price_max,
            'price_label' => $this->priceLabel(),
            'building_area' => $this->building_area,
            'land_area' => $this->land_area,
            'floors' => $this->floors,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'published_at' => $this->published_at?->toIso8601String(),
            'hidden_reason' => $this->hidden_reason,
            'cover_url' => $this->coverUrl(),
            'images_count' => $this->whenCounted('images'),
            'images' => DesignImageResource::collection($this->whenLoaded('images')),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
