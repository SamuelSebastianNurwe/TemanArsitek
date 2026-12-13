<?php

namespace App\Modules\Consultation\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Models\ConsultationMessage;
use App\Modules\Consultation\Support\MessageAttachmentStorage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChatService
{
    public function __construct(private readonly MessageAttachmentStorage $attachments) {}

    /**
     * @throws AuthorizationException bila pengirim bukan peserta
     * @throws ValidationException bila percakapan tidak sedang berlangsung
     */
    public function send(Consultation $consultation, User $sender, string $body, ?UploadedFile $file = null): ConsultationMessage
    {
        $role = $consultation->viewerRole($sender) ?? throw new AuthorizationException;
        $attachment = $file === null ? [] : $this->attachments->store($consultation->id, $file);

        try {
            return $this->persist($consultation, $role, $sender, $body, $attachment);
        } catch (\Throwable $failure) {
            $this->attachments->delete($attachment['attachment_path'] ?? null);

            throw $failure;
        }
    }

    /**
     * @param  array<string, mixed>  $attachment
     */
    private function persist(Consultation $consultation, MessageSenderRole $role, User $sender, string $body, array $attachment): ConsultationMessage
    {
        return DB::transaction(function () use ($consultation, $role, $sender, $body, $attachment) {
            $locked = Consultation::query()->lockForUpdate()->findOrFail($consultation->id);

            if ($locked->status !== ConsultationStatus::Active) {
                throw ValidationException::withMessages(['body' => 'Percakapan belum dibuka atau sudah ditutup.']);
            }

            $message = $locked->appendMessage($role, $sender->id, $body, $attachment);
            $locked->forceFill([
                'last_message_at' => now(),
                $this->readColumn($role) => $message->id,
            ])->save();

            return $message;
        });
    }

    /**
     * Jendela untuk polling/API: pesan setelah $afterId bila ada, selain itu halaman terakhir (sebelum $beforeId).
     *
     * @return Collection<int, ConsultationMessage>
     */
    public function window(Consultation $consultation, ?int $afterId, ?int $beforeId): Collection
    {
        return $afterId === null ? $this->latest($consultation, $beforeId) : $this->after($consultation, $afterId);
    }

    /**
     * Halaman terakhir pesan (sebelum $beforeId bila ada), urut naik.
     *
     * @return Collection<int, ConsultationMessage>
     */
    public function latest(Consultation $consultation, ?int $beforeId): Collection
    {
        return ConsultationMessage::query()
            ->where('consultation_id', $consultation->id)
            ->when($beforeId !== null, fn ($query) => $query->where('id', '<', $beforeId))
            ->with('sender')
            ->orderByDesc('id')
            ->limit($this->pageSize())
            ->get()
            ->reverse()
            ->values();
    }

    public function findMessage(Consultation $consultation, int $messageId): ConsultationMessage
    {
        return ConsultationMessage::query()->where('consultation_id', $consultation->id)->findOrFail($messageId);
    }

    public function hasOlder(Consultation $consultation, ?int $firstId): bool
    {
        return $firstId !== null
            && ConsultationMessage::query()->where('consultation_id', $consultation->id)->where('id', '<', $firstId)->exists();
    }

    /**
     * @return Collection<int, ConsultationMessage>
     */
    public function after(Consultation $consultation, int $afterId): Collection
    {
        return ConsultationMessage::query()
            ->where('consultation_id', $consultation->id)
            ->where('id', '>', $afterId)
            ->with('sender')
            ->orderBy('id')
            ->limit($this->pageSize())
            ->get();
    }

    /**
     * Tanpa mengubah updated_at: penanda baca bukan perubahan konsultasi.
     */
    public function markRead(Consultation $consultation, User $viewer): void
    {
        $role = $consultation->viewerRole($viewer);

        if ($role === null) {
            return;
        }

        $column = $this->readColumn($role);
        $lastId = (int) ConsultationMessage::query()->where('consultation_id', $consultation->id)->max('id');

        Consultation::query()->whereKey($consultation->id)->where($column, '<', $lastId)->toBase()->update([$column => $lastId]);
        $consultation->setAttribute($column, max((int) $consultation->{$column}, $lastId));
        $consultation->syncOriginalAttribute($column);
    }

    private function readColumn(MessageSenderRole $role): string
    {
        return $role->value.'_last_read_message_id';
    }

    private function pageSize(): int
    {
        return (int) config('teman_arsitek.consultation.messages_page_size');
    }
}
