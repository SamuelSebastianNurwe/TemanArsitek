<?php

namespace App\Modules\Engagement\Http\Resources;

use Illuminate\Http\Request;

/**
 * Untuk admin: ReviewResource ditambah identitas klien lengkap dan waktu disembunyikan.
 */
class AdminReviewResource extends ReviewResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'client' => ['id' => $this->client->id, 'name' => $this->client->name],
            'hidden_at' => $this->hidden_at?->toIso8601String(),
        ];
    }
}
