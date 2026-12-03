<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Design;
use Illuminate\Http\Request;

/**
 * Desain untuk admin: DesignResource ditambah arsitek dan data penyembunyian.
 *
 * @mixin Design
 */
class AdminDesignResource extends DesignResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'architect' => $this->whenLoaded('architectProfile', fn () => [
                'id' => $this->architectProfile->id,
                'name' => $this->architectProfile->user->name,
            ]),
            'hidden_at' => $this->hidden_at?->toIso8601String(),
            'hidden_by' => $this->hidden_by,
        ];
    }
}
