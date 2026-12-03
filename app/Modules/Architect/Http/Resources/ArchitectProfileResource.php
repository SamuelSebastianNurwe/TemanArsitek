<?php

namespace App\Modules\Architect\Http\Resources;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\ArchitectProfileService;
use App\Modules\Auth\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Dipakai di endpoint pemilik (arsitek) dan admin, sehingga missing_fields selalu disertakan.
 *
 * @mixin ArchitectProfile
 */
class ArchitectProfileResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->user),
            'bio' => $this->bio,
            'specialization' => $this->specialization,
            'city' => $this->city,
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', fn () => $this->location ? ['id' => $this->location->id, 'label' => $this->location->label()] : null),
            'experience_years' => $this->experience_years,
            'phone' => $this->phone,
            'photo_url' => $this->photoPublicUrl(),
            'verification_status' => $this->verification_status->value,
            'verification_status_label' => $this->verification_status->label(),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'missing_fields' => array_values(app(ArchitectProfileService::class)->missingRequiredFields($this->resource)),
            'latest_rejection_reason' => $this->latestRejection?->reason,
            'verification_logs' => VerificationLogResource::collection($this->whenLoaded('verificationLogs')),
        ];
    }
}
