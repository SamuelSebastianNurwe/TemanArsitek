<?php

namespace App\Modules\Consultation\Http\Resources;

use App\Modules\Consultation\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Consultation
 */
class ConsultationResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'topic' => $this->topic,
            'quick_topic' => $this->quick_topic?->value,
            'package_name' => $this->package_name,
            'price' => $this->price,
            'price_label' => $this->priceLabel(),
            'rejection_reason' => $this->rejection_reason,
            'architect' => $this->whenLoaded('architectProfile', fn () => $this->architectProfile === null ? null : [
                'id' => $this->architectProfile->id,
                'name' => $this->architectProfile->user->name,
            ]),
            'client' => $this->whenLoaded('client', fn () => ['id' => $this->client->id, 'name' => $this->client->name]),
            'unread_count' => $this->whenHas('unread_count'),
            'messages' => ConsultationMessageResource::collection($this->whenLoaded('messages')),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
