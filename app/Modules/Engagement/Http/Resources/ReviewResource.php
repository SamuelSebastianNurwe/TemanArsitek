<?php

namespace App\Modules\Engagement\Http\Resources;

use App\Modules\Engagement\Models\Review;
use App\Modules\Engagement\Support\ReviewerName;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Nama lengkap klien tidak pernah dikirim; alasan sembunyi hanya untuk penulis dan admin.
 *
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $canSeeReason = $viewer !== null && ($viewer->id === $this->client_id || $viewer->hasRole(UserRole::Admin));

        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'hidden_reason' => $this->when($canSeeReason, $this->hidden_reason),
            'reviewer_name' => ReviewerName::short($this->client->name),
            'architect' => $this->whenLoaded('architectProfile', fn () => [
                'id' => $this->architectProfile->id,
                'name' => $this->architectProfile->user->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
