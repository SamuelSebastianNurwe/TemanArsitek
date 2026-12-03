<?php

namespace App\Modules\Consultation\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Enums\ServicePackageType;
use App\Modules\Catalog\Support\Rupiah;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\ConsultationType;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Enums\QuickTopic;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Models\ConsultationMessage;
use App\Modules\Consultation\Support\QuickQuota;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuickQuestionService
{
    public function quotaFor(User $client): QuickQuota
    {
        $inPeriod = fn () => Consultation::query()
            ->quick()
            ->forClient($client)
            ->where('created_at', '>=', now()->subDays($this->periodDays()));

        $used = $inPeriod()->count();
        $oldest = $used === 0 ? null : $inPeriod()->oldest()->value('created_at');
        $renewsAt = $oldest === null ? null : CarbonImmutable::parse($oldest)->addDays($this->periodDays());

        return new QuickQuota((int) config('teman_arsitek.consultation.quick_limit'), $used, $renewsAt);
    }

    /**
     * Untuk halaman form: arsitek yang tidak publik dianggap tidak ada (404).
     */
    public function visibleArchitectOrFail(int $id): ArchitectProfile
    {
        return ArchitectProfile::query()->publiclyVisible()->with(['user', 'location'])->findOrFail($id);
    }

    /**
     * Untuk pengiriman: id yang tidak dikenal menjadi galat validasi `architect_id`.
     *
     * @throws ValidationException
     */
    public function findArchitect(?int $id): ?ArchitectProfile
    {
        if ($id === null) {
            return null;
        }

        return ArchitectProfile::query()->with('user')->find($id)
            ?? throw ValidationException::withMessages(['architect_id' => 'Arsitek tidak ditemukan.']);
    }

    /**
     * @throws ValidationException bila arsitek tidak publik atau kuota habis
     */
    public function ask(User $client, QuickTopic $topic, string $question, ?ArchitectProfile $architect): Consultation
    {
        if ($architect !== null && ! $architect->loadMissing('user')->isPubliclyVisible()) {
            throw ValidationException::withMessages(['architect_id' => 'Arsitek tidak ditemukan.']);
        }

        return DB::transaction(function () use ($client, $topic, $question, $architect) {
            User::query()->whereKey($client->id)->lockForUpdate()->first();
            $this->ensureQuotaAvailable($client);

            $consultation = $this->createConsultation($client, $topic, $question, $architect);
            $this->addMessage($consultation, MessageSenderRole::Client, $client->id, $question);
            $answer = $this->addMessage($consultation, MessageSenderRole::System, null, $this->answerFor($topic, $architect));

            $consultation->forceFill([
                'last_message_at' => now(),
                'client_last_read_message_id' => $answer->id,
            ])->save();

            return $consultation;
        });
    }

    public function answerFor(QuickTopic $topic, ?ArchitectProfile $architect): string
    {
        $answer = (string) config('teman_arsitek.consultation.quick_answers.'.$topic->value);
        $cheapest = $architect === null ? null : $this->cheapestConsultationPrice($architect);

        if ($cheapest === null) {
            return $answer;
        }

        $name = $architect->loadMissing('user')->user->name;

        return $answer."\nIngin jawaban langsung dari {$name}? Ajukan konsultasi berbayar mulai ".Rupiah::format($cheapest).'.';
    }

    private function periodDays(): int
    {
        return (int) config('teman_arsitek.consultation.quick_period_days');
    }

    private function ensureQuotaAvailable(User $client): void
    {
        $quota = $this->quotaFor($client);

        if (! $quota->isExhausted()) {
            return;
        }

        $renews = $quota->renewsAt->locale('id')->translatedFormat('d F Y H:i');

        throw ValidationException::withMessages([
            'question' => "Kuota Tanya Singkat Anda habis. Kuota pulih pada {$renews}. Untuk jawaban langsung, ajukan konsultasi berbayar.",
        ]);
    }

    private function createConsultation(User $client, QuickTopic $topic, string $question, ?ArchitectProfile $architect): Consultation
    {
        $consultation = new Consultation;
        $consultation->forceFill([
            'type' => ConsultationType::Quick,
            'status' => ConsultationStatus::Answered,
            'client_id' => $client->id,
            'architect_id' => $architect?->id,
            'topic' => mb_substr($question, 0, (int) config('teman_arsitek.consultation.topic_max_length')),
            'quick_topic' => $topic,
        ])->save();

        return $consultation;
    }

    private function addMessage(Consultation $consultation, MessageSenderRole $role, ?int $senderId, string $body): ConsultationMessage
    {
        $message = $consultation->messages()->make(['body' => $body]);
        $message->forceFill(['sender_id' => $senderId, 'sender_role' => $role])->save();

        return $message;
    }

    private function cheapestConsultationPrice(ArchitectProfile $architect): ?int
    {
        $price = $architect->servicePackages()
            ->active()
            ->where('type', ServicePackageType::Consultation)
            ->min('price_min');

        return $price === null ? null : (int) $price;
    }
}
