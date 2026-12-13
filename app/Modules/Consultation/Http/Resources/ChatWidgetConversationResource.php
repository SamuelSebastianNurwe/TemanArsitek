<?php

namespace App\Modules\Consultation\Http\Resources;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Models\ConsultationMessage;
use App\Modules\Consultation\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * Satu obrolan pada bubble chat mengambang, dilihat dari sisi penonton.
 *
 * @mixin Consultation
 */
class ChatWidgetConversationResource extends JsonResource
{
    private const PREVIEW_LENGTH = 60;

    private const AVATAR_TONES = 6;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $isClient = $this->client_id === $viewer->id;

        return [
            'id' => $this->id,
            'topic' => $this->topic,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'accepts_messages' => $this->status->acceptsMessages(),
            'status_note' => $this->statusNote($isClient),
            'unread_count' => (int) $this->unread_count,
            'counterpart' => $this->counterpart($isClient),
            'last_message' => $this->latestMessage ? $this->lastMessage($this->latestMessage, $viewer) : null,
            'urls' => [
                'show' => route('consultation.show', $this->id),
                'messages' => route('consultation.messages.index', $this->id),
                'store' => route('consultation.messages.store', $this->id),
            ],
        ];
    }

    /**
     * @return array{name: string, role_label: string, initials: string, tone: int, photo_url: ?string}
     */
    private function counterpart(bool $isClient): array
    {
        $name = $isClient ? ($this->architectProfile?->user?->name ?? 'Arsitek') : $this->client->name;

        return [
            'name' => $name,
            'role_label' => $isClient ? 'Arsitek' : 'Klien',
            'initials' => $this->initials($name),
            'tone' => crc32($name) % self::AVATAR_TONES,
            'photo_url' => $isClient ? $this->architectProfile?->photoPublicUrl() : null,
        ];
    }

    /**
     * @return array{id: int, preview: string, is_mine: bool, time_label: string}
     */
    private function lastMessage(ConsultationMessage $message, User $viewer): array
    {
        $preview = $message->body !== ''
            ? Str::limit(Str::squish($message->body), self::PREVIEW_LENGTH)
            : 'Mengirim '.mb_strtolower($message->attachment_type?->label() ?? 'lampiran');

        return [
            'id' => $message->id,
            'preview' => $message->sender_role === MessageSenderRole::System ? 'Sistem: '.$preview : $preview,
            'is_mine' => $message->isFrom($viewer),
            'time_label' => LocalTime::time($message->created_at),
        ];
    }

    private function statusNote(bool $isClient): ?string
    {
        return match ($this->status) {
            ConsultationStatus::Requested => $isClient
                ? 'Menunggu tanggapan arsitek.'
                : 'Pengajuan baru. Terima atau tolak di halaman Permintaan Konsultasi.',
            ConsultationStatus::AwaitingPayment => 'Menunggu pembayaran DP. Percakapan dibuka setelah pembayaran diverifikasi.',
            default => null,
        };
    }

    private function initials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
        $initials = count($words) > 1
            ? mb_substr($words[0], 0, 1).mb_substr(end($words), 0, 1)
            : mb_substr($words[0], 0, 2);

        return mb_strtoupper($initials);
    }
}
