<?php

namespace App\Modules\Payment\Http\Controllers\Web\Admin;

use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Http\Requests\AdminPaymentIndexRequest;
use App\Modules\Payment\Http\Requests\RejectPaymentRequest;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Services\PayableResolver;
use App\Modules\Payment\Services\PaymentQueryService;
use App\Modules\Payment\Services\PaymentVerificationService;
use App\Modules\Payment\Support\PaymentSplit;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentVerificationService $verifications,
        private readonly PayableResolver $resolver,
        private readonly PaymentQueryService $queries,
    ) {}

    public function index(AdminPaymentIndexRequest $request): View
    {
        return view('payment::admin.payments.index', [
            'items' => $this->verifications->paginateForAdmin($request->status(), $request->type(), $request->search()),
            'counts' => $this->verifications->countByStatus(),
            'statuses' => PaymentStatus::cases(),
            'current' => $request->statusParam(),
            'allStatuses' => AdminPaymentIndexRequest::ALL_STATUSES,
        ]);
    }

    public function show(int $payment): View
    {
        $payment = Payment::query()->with(['client', 'architectProfile.user', 'payout', 'reviewer'])->findOrFail($payment);
        $payable = $this->resolver->resolve($payment);

        return view('payment::admin.payments.show', [
            'payment' => $payment,
            'payable' => $payable,
            'expectedAmount' => PaymentSplit::amountFor($payment->stage, (int) $payable->total),
            'history' => $this->queries->historyForSource($payment->payableType(), $payment->sourceId()),
        ]);
    }

    public function verify(Request $request, int $payment): RedirectResponse
    {
        $verified = $this->verifications->verify(Payment::query()->findOrFail($payment), $request->user());

        return redirect()->route('payment.admin.payments.show', $verified->id)
            ->with('status', "Pembayaran {$verified->reference()} terverifikasi.");
    }

    public function reject(RejectPaymentRequest $request, int $payment): RedirectResponse
    {
        $rejected = $this->verifications->reject(Payment::query()->findOrFail($payment), $request->user(), $request->reason());

        return redirect()->route('payment.admin.payments.show', $rejected->id)
            ->with('status', 'Pembayaran ditolak. Klien diminta mengunggah ulang.');
    }
}
