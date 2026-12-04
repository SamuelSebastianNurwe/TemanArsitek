<?php

namespace App\Modules\Payment\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Contracts\BookingBilling;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Consultation\Contracts\ConsultationBilling;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStage;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Enums\PayoutStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Support\Payable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Menyusun tagihan dari pesanan atau konsultasi dan meneruskan efek pembayaran ke modul pemilik sumbernya.
 */
class PayableResolver
{
    public function __construct(
        private readonly BookingBilling $bookings,
        private readonly ConsultationBilling $consultations,
    ) {}

    /**
     * @throws ModelNotFoundException
     */
    public function forBooking(int $id): Payable
    {
        $booking = $this->bookings->find($id) ?? throw (new ModelNotFoundException)->setModel(Booking::class, [$id]);
        $booking->loadMissing('architectProfile.user');

        return $this->bookingPayable($booking, $this->bookings->isOnHold($id));
    }

    /**
     * @throws ModelNotFoundException
     */
    public function forConsultation(int $id): Payable
    {
        $consultation = $this->consultations->findPaid($id)
            ?? throw (new ModelNotFoundException)->setModel(Consultation::class, [$id]);
        $consultation->loadMissing('architectProfile.user');
        $verified = $this->verifiedStages([$id])->get($id, []);

        return $this->consultationPayable($consultation, $verified);
    }

    /**
     * @throws ModelNotFoundException
     */
    public function forSource(PayableType $type, int $id): Payable
    {
        return match ($type) {
            PayableType::Booking => $this->forBooking($id),
            PayableType::Consultation => $this->forConsultation($id),
        };
    }

    public function resolve(Payment $payment): Payable
    {
        return $this->forSource($payment->payableType(), $payment->sourceId());
    }

    public function markStagePaid(Payment $payment): void
    {
        match (true) {
            $payment->payableType() === PayableType::Booking && $payment->stage === PaymentStage::DownPayment => $this->bookings->markDownPaymentPaid($payment->booking_id),
            $payment->payableType() === PayableType::Booking => $this->bookings->markSettlementPaid($payment->booking_id),
            $payment->stage === PaymentStage::DownPayment => $this->consultations->markPaid($payment->consultation_id),
            default => null,
        };
    }

    public function initialPayoutStatus(Payment $payment): PayoutStatus
    {
        $heldUntilConfirmed = $payment->payableType() === PayableType::Booking && $payment->stage === PaymentStage::Settlement;

        return $heldUntilConfirmed ? PayoutStatus::Held : PayoutStatus::Pending;
    }

    /**
     * @return list<Payable>
     */
    public function dueForClient(User $client): array
    {
        $consultations = $this->consultations->billableForClient($client);
        $verified = $this->verifiedStages($consultations->pluck('id')->all());

        $payables = $this->bookings->dueForClient($client)
            ->map(fn (Booking $booking) => $this->bookingPayable($booking, false))
            ->concat($consultations->map(
                fn (Consultation $consultation) => $this->consultationPayable($consultation, $verified->get($consultation->id, []))
            ));

        return $payables->filter(fn (Payable $payable) => $payable->dueStage !== null)->values()->all();
    }

    private function bookingPayable(Booking $booking, bool $onHold): Payable
    {
        $stage = match ($booking->status) {
            BookingStatus::AwaitingDownPayment => PaymentStage::DownPayment,
            BookingStatus::AwaitingSettlement => PaymentStage::Settlement,
            default => null,
        };

        return new Payable(
            type: PayableType::Booking,
            id: $booking->id,
            reference: Payment::referenceFor(PayableType::Booking, $booking->id),
            title: $booking->package_name,
            clientId: $booking->client_id,
            architectId: $booking->architect_id,
            architectName: $booking->architectProfile->user->name,
            total: $booking->offer_amount,
            dueStage: $stage,
            onHold: $onHold,
        );
    }

    /**
     * @param  list<PaymentStage>  $verifiedStages
     */
    private function consultationPayable(Consultation $consultation, array $verifiedStages): Payable
    {
        if ($consultation->price === null || $consultation->architect_id === null) {
            throw new LogicException('Konsultasi berbayar harus punya harga dan arsitek.');
        }

        return new Payable(
            type: PayableType::Consultation,
            id: $consultation->id,
            reference: Payment::referenceFor(PayableType::Consultation, $consultation->id),
            title: "Konsultasi: {$consultation->topic}",
            clientId: $consultation->client_id,
            architectId: $consultation->architect_id,
            architectName: $consultation->architectProfile->user->name,
            total: $consultation->price,
            dueStage: $this->consultationStage($consultation, $verifiedStages),
            onHold: false,
        );
    }

    /**
     * @param  list<PaymentStage>  $verifiedStages
     */
    private function consultationStage(Consultation $consultation, array $verifiedStages): ?PaymentStage
    {
        if ($consultation->status === ConsultationStatus::AwaitingPayment) {
            return PaymentStage::DownPayment;
        }

        $settleable = $consultation->status === ConsultationStatus::Completed
            && in_array(PaymentStage::DownPayment, $verifiedStages, true)
            && ! in_array(PaymentStage::Settlement, $verifiedStages, true);

        return $settleable ? PaymentStage::Settlement : null;
    }

    /**
     * Tahap terverifikasi per konsultasi dalam satu query.
     *
     * @param  list<int>  $consultationIds
     * @return Collection<int, list<PaymentStage>>
     */
    private function verifiedStages(array $consultationIds): Collection
    {
        if ($consultationIds === []) {
            return collect();
        }

        return Payment::query()
            ->whereIn('consultation_id', $consultationIds)
            ->withStatus(PaymentStatus::Verified)
            ->get(['consultation_id', 'stage'])
            ->groupBy('consultation_id')
            ->map(fn (Collection $rows) => $rows->pluck('stage')->all());
    }
}
