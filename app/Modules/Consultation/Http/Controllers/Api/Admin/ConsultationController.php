<?php

namespace App\Modules\Consultation\Http\Controllers\Api\Admin;

use App\Modules\Consultation\Contracts\ConsultationBilling;
use App\Modules\Consultation\Http\Requests\AdminConsultationIndexRequest;
use App\Modules\Consultation\Http\Resources\ConsultationResource;
use App\Modules\Consultation\Services\AdminConsultationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ConsultationController extends Controller
{
    public function __construct(
        private readonly AdminConsultationService $consultations,
        private readonly ConsultationBilling $billing,
    ) {}

    public function index(AdminConsultationIndexRequest $request): AnonymousResourceCollection
    {
        $items = $this->consultations->paginate($request->search(), $request->status());

        return ConsultationResource::collection($items)->additional(['message' => 'OK']);
    }

    /**
     * Sementara, sampai Payment memanggil ConsultationBilling::markPaid lewat PaymentVerified.
     */
    public function markPaid(int $consultation): JsonResponse
    {
        $paid = $this->billing->markPaid($consultation)->load(['client', 'architectProfile.user']);

        return response()->json(['message' => 'Pembayaran DP ditandai.', 'data' => new ConsultationResource($paid)]);
    }
}
