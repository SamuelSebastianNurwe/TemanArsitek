<?php

namespace App\Modules\Payment\Http\Controllers\Web;

use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Http\Requests\SubmitPaymentRequest;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Services\PayableResolver;
use App\Modules\Payment\Services\PaymentQueryService;
use App\Modules\Payment\Services\PaymentSubmissionService;
use App\Modules\Payment\Support\Payable;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientPaymentController extends Controller
{
    public function __construct(
        private readonly PayableResolver $resolver,
        private readonly PaymentQueryService $queries,
        private readonly PaymentSubmissionService $submissions,
    ) {}

    public function index(Request $request): View
    {
        $client = $request->user();

        return view('payment::client.index', [
            'bills' => $this->resolver->dueForClient($client),
            'pending' => $this->queries->pendingKeysForClient($client),
            'payments' => $this->queries->paginateForClient($client),
        ]);
    }

    public function createForBooking(Request $request, int $booking): View
    {
        return $this->form($request, PayableType::Booking, $booking);
    }

    public function createForConsultation(Request $request, int $consultation): View
    {
        return $this->form($request, PayableType::Consultation, $consultation);
    }

    public function storeForBooking(SubmitPaymentRequest $request, int $booking): RedirectResponse
    {
        return $this->submit($request, PayableType::Booking, $booking, route('booking.show', $booking));
    }

    public function storeForConsultation(SubmitPaymentRequest $request, int $consultation): RedirectResponse
    {
        return $this->submit($request, PayableType::Consultation, $consultation, route('consultation.show', $consultation));
    }

    private function form(Request $request, PayableType $type, int $id): View
    {
        $payable = $this->resolver->forSource($type, $id);
        $this->submissions->ensureOwnedBy($request->user(), $payable);
        $history = $this->queries->historyForSource($type, $id);

        return view('payment::client.create', [
            'payable' => $payable,
            'history' => $history,
            'hasPending' => $this->hasPendingForDueStage($payable, $history),
            'bankAccounts' => config('teman_arsitek.payment.bank_accounts'),
            'storeRoute' => $type === PayableType::Booking ? 'payment.bookings.store' : 'payment.consultations.store',
        ]);
    }

    private function submit(SubmitPaymentRequest $request, PayableType $type, int $id, string $redirectTo): RedirectResponse
    {
        $payable = $this->resolver->forSource($type, $id);

        $this->submissions->submit($request->user(), $payable, $request->senderData(), $request->proof());

        return redirect($redirectTo)->with('status', 'Bukti pembayaran terkirim dan menunggu verifikasi admin.');
    }

    /**
     * @param  Collection<int, Payment>  $history
     */
    private function hasPendingForDueStage(Payable $payable, Collection $history): bool
    {
        return $history->contains(
            fn (Payment $payment) => $payment->status === PaymentStatus::Submitted && $payment->stage === $payable->dueStage
        );
    }
}
