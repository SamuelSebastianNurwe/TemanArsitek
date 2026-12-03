<?php

namespace App\Modules\Consultation\Services;

use App\Modules\Consultation\Contracts\ConsultationBilling;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsultationBillingService implements ConsultationBilling
{
    public function findAwaitingPayment(int $consultationId): ?Consultation
    {
        return Consultation::query()
            ->paid()
            ->where('status', ConsultationStatus::AwaitingPayment)
            ->find($consultationId);
    }

    public function markPaid(int $consultationId): Consultation
    {
        return DB::transaction(function () use ($consultationId) {
            $locked = Consultation::query()->paid()->lockForUpdate()->find($consultationId);

            if ($locked === null || $locked->status !== ConsultationStatus::AwaitingPayment) {
                throw ValidationException::withMessages(['status' => 'Konsultasi ini tidak sedang menunggu pembayaran.']);
            }

            $locked->forceFill([
                'status' => ConsultationStatus::Active,
                'paid_at' => now(),
                'started_at' => now(),
                'last_message_at' => now(),
            ])->save();
            $locked->appendMessage(MessageSenderRole::System, null, 'Pembayaran DP terverifikasi. Percakapan dibuka.');

            return $locked;
        });
    }
}
