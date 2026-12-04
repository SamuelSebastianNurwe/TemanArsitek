<?php

namespace App\Modules\Payment\Http\Controllers\Web;

use App\Modules\Payment\Services\PayoutService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArchitectPayoutController extends Controller
{
    public function __construct(private readonly PayoutService $payouts) {}

    public function index(Request $request): View
    {
        $profile = $request->user()->architectProfile()->firstOrFail();

        return view('payment::architect.payouts', [
            'items' => $this->payouts->paginateForArchitect($profile),
            'totals' => $this->payouts->totalsForArchitect($profile),
        ]);
    }
}
