<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Design;
use Illuminate\Http\Request;

/**
 * Detail desain untuk publik: tanpa status dan alasan moderasi.
 *
 * @mixin Design
 */
class PublicDesignResource extends DesignResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $architect = $this->architectProfile;

        return [
            ...collect(parent::toArray($request))->except(['status', 'status_label', 'hidden_reason'])->all(),
            'architect' => [
                'id' => $architect->id,
                'name' => $architect->user->name,
                'photo_url' => $architect->photoPublicUrl(),
                'location' => $architect->location?->label() ?? $architect->city,
            ],
        ];
    }
}
