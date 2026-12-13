<?php

namespace App\Modules\Consultation\Http\Resources;

use App\Modules\Consultation\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * Jendela pesan untuk polling dan API: daftar pesan + status percakapan.
 */
class MessageWindowResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @param  Collection<int, \App\Modules\Consultation\Models\ConsultationMessage>  $messages
     * @param  int  $fallbackLastId  dipakai bila jendela kosong
     */
    public function __construct(private readonly Consultation $consultation, private readonly Collection $messages, private readonly int $fallbackLastId = 0)
    {
        parent::__construct($consultation);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => ConsultationMessageResource::collection($this->messages),
            'meta' => [
                'status' => $this->consultation->status->value,
                'accepts_messages' => $this->consultation->status->acceptsMessages(),
                'last_id' => $this->messages->last()?->id ?? $this->fallbackLastId,
                'counterpart_read_id' => $request->user() ? $this->consultation->counterpartReadMessageId($request->user()) : 0,
            ],
        ];
    }
}
