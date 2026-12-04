<?php

namespace App\Modules\Payment\Http\Controllers\Api\Admin;

use App\Modules\Payment\Http\Requests\PayoutIndexRequest;
use App\Modules\Payment\Http\Requests\ReleasePayoutRequest;
use App\Modules\Payment\Http\Resources\PayoutResource;
use App\Modules\Payment\Models\Payout;
use App\Modules\Payment\Services\PayoutService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PayoutController extends Controller
{
    public function __construct(private readonly PayoutService $payouts) {}

    public function index(PayoutIndexRequest $request): AnonymousResourceCollection
    {
        return PayoutResource::collection($this->payouts->paginateForAdmin($request->status(), $request->search()))
            ->additional(['message' => 'OK', 'meta' => ['totals' => $this->payouts->totals()]]);
    }

    public function release(ReleasePayoutRequest $request, int $payout): JsonResponse
    {
        $released = $this->payouts->release(
            Payout::query()->findOrFail($payout),
            $request->user(),
            $request->transferReference(),
            $request->note(),
        );

        return response()->json([
            'message' => 'Penyaluran dana dicatat.',
            'data' => (new PayoutResource($released->load(['payment', 'architectProfile.user'])))->resolve($request),
        ]);
    }
}
