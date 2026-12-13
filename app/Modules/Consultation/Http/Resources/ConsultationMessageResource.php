<?php

namespace App\Modules\Consultation\Http\Resources;

use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\ConsultationMessage;
use App\Modules\Consultation\Support\ChatTimeline;
use App\Modules\Consultation\Support\LocalTime;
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
            'attachment' => $this->hasAttachment() ? [
                'type' => $this->attachment_type->value,
                'name' => $this->attachment_name,
                'mime' => $this->attachment_mime,
                'size' => $this->attachment_size,
                'size_label' => $this->attachmentSizeLabel(),
                'extension' => $this->attachmentExtensionLabel(),
                'opens_inline' => $this->attachmentOpensInline(),
                'url' => route($request->is('api/*') ? 'consultation.api.messages.attachment' : 'consultation.messages.attachment', [$this->consultation_id, $this->id]),
            ] : null,
            'sender_key' => ChatTimeline::senderKey($this->resource),
            'sent_label' => $this->created_at ? LocalTime::dateTime($this->created_at) : null,
            'time_label' => $this->created_at ? LocalTime::time($this->created_at) : null,
            'day' => $this->created_at ? ChatTimeline::day($this->created_at) : null,
            'day_label' => $this->created_at ? ChatTimeline::dayLabel($this->created_at) : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
