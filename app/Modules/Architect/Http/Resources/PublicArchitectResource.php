<?php

namespace App\Modules\Architect\Http\Resources;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\PublicArchitectService;
use App\Modules\Portfolio\Enums\BuildingType;
use App\Modules\Portfolio\Http\Resources\PublicPortfolioResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bentuk publik: tidak pernah memuat nomor telepon (P-14).
 *
 * @mixin ArchitectProfile
 */
class PublicArchitectResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->user->name,
            'photo_url' => $this->photoPublicUrl(),
            'specialization' => $this->specialization,
            'city' => $this->city,
            'location' => $this->whenLoaded('location', fn () => $this->location ? ['id' => $this->location->id, 'label' => $this->location->label()] : null),
            'experience_years' => $this->experience_years,
            'bio' => $this->bio,
            'joined_at' => $this->user->created_at?->toIso8601String(),
            'approved_portfolios_count' => $this->whenCounted('approved_portfolios_count'),
            'rating_average' => $this->whenHas('rating_average', fn () => round((float) $this->rating_average, 1)),
            'rating_count' => $this->whenHas('rating_count', fn () => (int) $this->rating_count),
            'cover_url' => $this->whenLoaded('latestApprovedPortfolio', fn () => $this->latestApprovedPortfolio?->coverUrl()),
            'building_types' => $this->whenLoaded('approvedPortfolios', fn () => array_map(
                fn (BuildingType $type) => $type->label(),
                app(PublicArchitectService::class)->buildingTypes($this->resource),
            )),
            'portfolios' => PublicPortfolioResource::collection($this->whenLoaded('approvedPortfolios')),
        ];
    }
}
