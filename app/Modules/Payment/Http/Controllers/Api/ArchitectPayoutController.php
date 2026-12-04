<?php

namespace App\Modules\Payment\Http\Controllers\Api;

use App\Modules\Payment\Http\Resources\PayoutResource;
use App\Modules\Payment\Services\PayoutService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ArchitectPayoutController extends Controller
{
    public function __construct(private readonly PayoutService $payouts) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $profile = $request->user()->architectProfile()->firstOrFail();

        return PayoutResource::collection($this->payouts->paginateForArchitect($profile))
            ->additional(['message' => 'OK', 'meta' => ['totals' => $this->payouts->totalsForArchitect($profile)]]);
    }
}
