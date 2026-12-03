<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Design;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ringkasan desain untuk daftar publik; relasi kartu (PublicDesignService::cardRelations()) harus dimuat.
 *
 * @mixin Design
 */
class DesignSummaryResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $architect = $this->architectProfile;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category->name,
            'price_min' => $this->price_min,
            'price_max' => $this->price_max,
            'starting_price_label' => $this->startingPriceLabel(),
            'cover_url' => $this->coverUrl(),
            'location' => $architect->location?->label() ?? $architect->city,
            'architect' => ['id' => $architect->id, 'name' => $architect->user->name],
            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }
}
