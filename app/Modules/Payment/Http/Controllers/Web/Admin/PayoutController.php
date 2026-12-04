<?php

namespace App\Modules\Payment\Http\Controllers\Web\Admin;

use App\Modules\Catalog\Support\Rupiah;
use App\Modules\Payment\Enums\PayoutStatus;
use App\Modules\Payment\Http\Requests\PayoutIndexRequest;
use App\Modules\Payment\Http\Requests\ReleasePayoutRequest;
use App\Modules\Payment\Models\Payout;
use App\Modules\Payment\Services\PayoutService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PayoutController extends Controller
{
    public function __construct(private readonly PayoutService $payouts) {}

    public function index(PayoutIndexRequest $request): View
    {
        return view('payment::admin.payouts.index', [
            'items' => $this->payouts->paginateForAdmin($request->status(), $request->search()),
            'counts' => $this->payouts->countByStatus(),
            'totals' => $this->payouts->totals(),
            'statuses' => [PayoutStatus::Pending, PayoutStatus::Held, PayoutStatus::Released, PayoutStatus::Cancelled],
            'current' => $request->status()->value,
        ]);
    }

    public function release(ReleasePayoutRequest $request, int $payout): RedirectResponse
    {
        $released = $this->payouts->release(
            Payout::query()->with('architectProfile.user')->findOrFail($payout),
            $request->user(),
            $request->transferReference(),
            $request->note(),
        );

        return redirect()->route('payment.admin.payouts.index', ['status' => PayoutStatus::Pending->value])
            ->with('status', 'Penyaluran '.Rupiah::format($released->amount).' ke '.$released->architectProfile->user->name.' dicatat.');
    }
}
