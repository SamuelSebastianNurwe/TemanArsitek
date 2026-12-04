<?php

namespace App\Modules\Consultation\Http\Resources;

use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\ConsultationMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ConsultationMessage
 */
class ConsultationMessageResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sender_role' => $this->sender_role->value,
            'sender_role_label' => $this->sender_role->label(),
            'sender_name' => $this->sender_role === MessageSenderRole::System
                ? $this->sender_role->label()
                : $this->sender?->name,
            'is_mine' => $request->user() !== null && $this->isFrom($request->user()),
            'body' => $this->body,
            'sent_label' => $this->created_at?->locale('id')->translatedFormat('j M Y, H:i'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
