<?php

namespace App\Modules\Payment\Http\Composers;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Payment\Contracts\PaymentLedger;
use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStage;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Services\PayableResolver;
use App\Modules\Payment\Support\Payable;
use App\Modules\Payment\Support\PaymentSplit;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Menyusun ringkasan pembayaran untuk halaman detail pesanan: nominal per tahap, status bukti terakhir, dan tombol bayar.
 */
class BookingSummaryComposer
{
    private const LOCKED_STATUSES = [BookingStatus::Pending, BookingStatus::Offered];

    public function __construct(
        private readonly PayableResolver $resolver,
        private readonly PaymentLedger $ledger,
    ) {}

    public function compose(View $view): void
    {
        /** @var Booking $booking */
        $booking = $view->getData()['booking'];
        $viewer = auth()->user();

        $view->with('paymentSummary', $this->summary($booking, $viewer));
    }

    /**
     * @return array<string, mixed>|null null bila ringkasan tidak perlu tampil
     */
    private function summary(Booking $booking, User $viewer): ?array
    {
        if (in_array($booking->status, self::LOCKED_STATUSES, true)) {
            return ['locked' => true];
        }

        $payments = $this->ledger->forSource(PayableType::Booking, $booking->id);

        if ($booking->offer_amount === null || ($payments->isEmpty() && in_array($booking->status, [BookingStatus::Rejected, BookingStatus::Cancelled], true))) {
            return null;
        }

        $payable = $this->resolver->forBooking($booking->id);
        $isClient = $booking->client_id === $viewer->id;

        return [
            'locked' => false,
            'total' => $booking->offer_amount,
            'rows' => array_map(
                fn (PaymentStage $stage) => $this->row($stage, $payable, $payments, $isClient, $viewer),
                PaymentStage::cases(),
            ),
            'settlementNote' => $isClient && $booking->status === BookingStatus::AwaitingSettlement,
        ];
    }

    /**
     * @param  Collection<int, Payment>  $payments
     * @return array<string, mixed>
     */
    private function row(PaymentStage $stage, Payable $payable, Collection $payments, bool $isClient, User $viewer): array
    {
        $forStage = $payments->where('stage', $stage)->values();
        $latest = $forStage->last();
        $isDue = $payable->dueStage === $stage;

        return [
            'stage' => $stage,
            'amount' => PaymentSplit::amountFor($stage, (int) $payable->total),
            'status' => $this->statusLabel($latest, $isDue),
            'variant' => $latest?->status->badgeVariant() ?? ($isDue ? 'warning' : 'neutral'),
            'reason' => $latest?->status === PaymentStatus::Rejected ? $latest->rejection_reason : null,
            'proofs' => $forStage,
            'canPay' => $isClient && $isDue && $payable->isPayable() && $latest?->status !== PaymentStatus::Submitted,
            'payouts' => $this->showsPayout($viewer) ? $forStage->filter(fn (Payment $payment) => $payment->payout !== null)->values() : collect(),
        ];
    }

    private function statusLabel(?Payment $latest, bool $isDue): string
    {
        return $latest?->status->label() ?? ($isDue ? 'Menunggu pembayaran' : 'Belum jatuh tempo');
    }

    private function showsPayout(User $viewer): bool
    {
        return $viewer->hasRole(UserRole::Architect) || $viewer->hasRole(UserRole::Admin);
    }
}
