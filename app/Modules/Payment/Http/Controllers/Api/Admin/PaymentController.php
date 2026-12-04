<?php

namespace App\Modules\Payment\Http\Controllers\Api\Admin;

use App\Modules\Payment\Http\Requests\AdminPaymentIndexRequest;
use App\Modules\Payment\Http\Requests\RejectPaymentRequest;
use App\Modules\Payment\Http\Resources\PayableResource;
use App\Modules\Payment\Http\Resources\PaymentResource;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Services\PayableResolver;
use App\Modules\Payment\Services\PaymentVerificationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    private const RELATIONS = ['client', 'architectProfile.user', 'payout'];

    public function __construct(
        private readonly PaymentVerificationService $verifications,
        private readonly PayableResolver $resolver,
    ) {}

    public function index(AdminPaymentIndexRequest $request): AnonymousResourceCollection
    {
        $items = $this->verifications->paginateForAdmin($request->status(), $request->type(), $request->search());

        return PaymentResource::collection($items)->additional(['message' => 'OK']);
    }

    public function show(Request $request, int $payment): JsonResponse
    {
        $payment = Payment::query()->with(self::RELATIONS)->findOrFail($payment);

        return response()->json([
            'message' => 'OK',
            'data' => $this->detail($request, $payment),
        ]);
    }

    public function verify(Request $request, int $payment): JsonResponse
    {
        $verified = $this->verifications->verify(Payment::query()->findOrFail($payment), $request->user());

        return response()->json([
            'message' => 'Pembayaran terverifikasi.',
            'data' => $this->detail($request, $verified->load(self::RELATIONS)),
        ]);
    }

    public function reject(RejectPaymentRequest $request, int $payment): JsonResponse
    {
        $rejected = $this->verifications->reject(Payment::query()->findOrFail($payment), $request->user(), $request->reason());

        return response()->json([
            'message' => 'Pembayaran ditolak.',
            'data' => $this->detail($request, $rejected->load(self::RELATIONS)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Request $request, Payment $payment): array
    {
        return [
            ...(new PaymentResource($payment))->resolve($request),
            'payable' => (new PayableResource($this->resolver->resolve($payment)))->resolve($request),
        ];
    }
}
