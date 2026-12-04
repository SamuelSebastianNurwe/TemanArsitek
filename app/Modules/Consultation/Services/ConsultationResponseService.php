<?php

namespace App\Modules\Consultation\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Support\Rupiah;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Events\ConsultationAnswered;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsultationResponseService
{
    /**
     * @throws ValidationException bila bukan lagi requested
     * @throws AuthorizationException bila konsultasi milik arsitek lain
     */
    public function accept(Consultation $consultation, ArchitectProfile $architect): Consultation
    {
        return $this->respond($consultation, $architect, function (Consultation $locked): string {
            if (config('teman_arsitek.consultation.require_payment')) {
                $locked->forceFill(['status' => ConsultationStatus::AwaitingPayment]);

                return sprintf(
                    'Arsitek menerima pengajuan. Silakan bayar DP %d%% (%s) agar percakapan dibuka.',
                    (int) config('teman_arsitek.payment.down_payment_percent'),
                    Rupiah::format((int) $locked->downPayment()),
                );
            }

            $locked->forceFill(['status' => ConsultationStatus::Active, 'started_at' => now()]);

            return 'Arsitek menerima pengajuan. Percakapan dibuka.';
        });
    }

    /**
     * @throws ValidationException bila bukan lagi requested
     * @throws AuthorizationException bila konsultasi milik arsitek lain
     */
    public function reject(Consultation $consultation, ArchitectProfile $architect, string $reason): Consultation
    {
        return $this->respond($consultation, $architect, function (Consultation $locked) use ($reason): string {
            $locked->forceFill(['status' => ConsultationStatus::Rejected, 'rejection_reason' => $reason]);

            return 'Arsitek menolak pengajuan: '.$reason;
        });
    }

    /**
     * @param  callable(Consultation): string  $transition  mengubah status dan mengembalikan isi pesan sistem
     */
    private function respond(Consultation $consultation, ArchitectProfile $architect, callable $transition): Consultation
    {
        $answered = DB::transaction(function () use ($consultation, $architect, $transition) {
            $locked = Consultation::query()->lockForUpdate()->findOrFail($consultation->id);

            if ($locked->architect_id !== $architect->id) {
                throw new AuthorizationException;
            }

            if ($locked->status !== ConsultationStatus::Requested) {
                throw ValidationException::withMessages(['status' => 'Pengajuan ini sudah ditanggapi atau dibatalkan.']);
            }

            $body = $transition($locked);
            $locked->forceFill(['responded_at' => now(), 'last_message_at' => now()])->save();
            $locked->appendMessage(MessageSenderRole::System, null, $body);

            return $locked;
        });

        event(new ConsultationAnswered($answered));

        return $answered;
    }
}
