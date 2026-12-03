<?php

namespace App\Modules\Portfolio\Http\Resources;

use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Portfolio
 */
class PortfolioResource extends JsonResource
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
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'rejection_reason' => $this->rejection_reason,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'cover_url' => $this->coverUrl(),
            'images_count' => $this->whenCounted('images'),
            'images' => PortfolioImageResource::collection($this->whenLoaded('images')),
            'architect' => $this->whenLoaded('architectProfile', fn () => [
                'id' => $this->architectProfile->id,
                'name' => $this->architectProfile->user->name,
            ]),
        ];
    }
}
