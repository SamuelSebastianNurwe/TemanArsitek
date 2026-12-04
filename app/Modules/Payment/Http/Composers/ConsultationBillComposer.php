<?php

namespace App\Modules\Payment\Http\Composers;

use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\ConsultationType;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Payment\Contracts\PaymentLedger;
use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Services\PayableResolver;
use App\Modules\Payment\Support\Payable;
use Illuminate\View\View;

/**
 * Menyediakan tagihan yang bisa dibayar klien untuk halaman percakapan; null untuk arsitek, tanya singkat, atau tanpa tagihan.
 */
class ConsultationBillComposer
{
    private const BILLABLE_STATUSES = [ConsultationStatus::AwaitingPayment, ConsultationStatus::Completed];

    public function __construct(
        private readonly PayableResolver $resolver,
        private readonly PaymentLedger $ledger,
    ) {}

    public function compose(View $view): void
    {
        $data = $view->getData();
        /** @var Consultation $consultation */
        $consultation = $data['consultation'];

        $view->with('paymentBill', $this->billFor($consultation, (bool) ($data['isClient'] ?? false)));
    }

    private function billFor(Consultation $consultation, bool $isClient): ?Payable
    {
        $billable = $isClient
            && $consultation->type === ConsultationType::Paid
            && in_array($consultation->status, self::BILLABLE_STATUSES, true);

        if (! $billable) {
            return null;
        }

        $bill = $this->resolver->forConsultation($consultation->id);

        if (! $bill->isPayable() || $this->ledger->hasPendingSubmission(PayableType::Consultation, $consultation->id)) {
            return null;
        }

        return $bill;
    }
}
