<?php

namespace App\Modules\Portfolio\Http\Resources;

use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bentuk publik: tanpa status, alasan penolakan, maupun data tinjauan.
 *
 * @mixin Portfolio
 */
class PublicPortfolioResource extends JsonResource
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
            'building_type' => $this->building_type->value,
            'building_type_label' => $this->building_type->label(),
            'year' => $this->year,
            'location' => $this->location,
            'cover_url' => $this->coverUrl(),
            'images' => PortfolioImageResource::collection($this->whenLoaded('images')),
        ];
    }
}
