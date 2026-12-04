<?php

namespace App\Modules\Payment\Http\Controllers\Api;

use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Http\Requests\SubmitPaymentRequest;
use App\Modules\Payment\Http\Resources\PayableResource;
use App\Modules\Payment\Http\Resources\PaymentResource;
use App\Modules\Payment\Services\PayableResolver;
use App\Modules\Payment\Services\PaymentQueryService;
use App\Modules\Payment\Services\PaymentSubmissionService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientPaymentController extends Controller
{
    public function __construct(
        private readonly PayableResolver $resolver,
        private readonly PaymentQueryService $queries,
        private readonly PaymentSubmissionService $submissions,
    ) {}

    public function bills(Request $request): AnonymousResourceCollection
    {
        return PayableResource::collection($this->resolver->dueForClient($request->user()))
            ->additional(['message' => 'OK']);
    }

    public function payments(Request $request): AnonymousResourceCollection
    {
        return PaymentResource::collection($this->queries->paginateForClient($request->user()))
            ->additional(['message' => 'OK']);
    }

    public function storeForBooking(SubmitPaymentRequest $request, int $booking): JsonResponse
    {
        return $this->submit($request, PayableType::Booking, $booking);
    }

    public function storeForConsultation(SubmitPaymentRequest $request, int $consultation): JsonResponse
    {
        return $this->submit($request, PayableType::Consultation, $consultation);
    }

    private function submit(SubmitPaymentRequest $request, PayableType $type, int $id): JsonResponse
    {
        $payable = $this->resolver->forSource($type, $id);
        $payment = $this->submissions->submit($request->user(), $payable, $request->senderData(), $request->proof());

        return response()->json([
            'message' => 'Bukti pembayaran terkirim dan menunggu verifikasi admin.',
            'data' => new PaymentResource($payment),
        ], 201);
    }
}
