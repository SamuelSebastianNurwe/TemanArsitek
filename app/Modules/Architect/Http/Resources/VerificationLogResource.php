<?php

namespace App\Modules\Architect\Http\Resources;

use App\Modules\Architect\Models\VerificationLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin VerificationLog
 */
class VerificationLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'decision' => $this->decision->value,
            'decision_label' => $this->decision->label(),
            'reason' => $this->reason,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'admin' => $this->whenLoaded('admin', fn () => ['id' => $this->admin->id, 'name' => $this->admin->name]),
        ];
    }
}
