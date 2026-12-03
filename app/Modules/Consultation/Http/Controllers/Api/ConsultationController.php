<?php

namespace App\Modules\Consultation\Http\Controllers\Api;

use App\Modules\Consultation\Http\Requests\ConsultationIndexRequest;
use App\Modules\Consultation\Http\Requests\RequestConsultationRequest;
use App\Modules\Consultation\Http\Resources\ConsultationResource;
use App\Modules\Consultation\Services\ConsultationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ConsultationController extends Controller
{
    public function __construct(private readonly ConsultationService $consultations) {}

    public function index(ConsultationIndexRequest $request): AnonymousResourceCollection
    {
        $items = $this->consultations->paginateForClient($request->user(), $request->filter()->value);

        return ConsultationResource::collection($items)->additional(['message' => 'OK']);
    }

    public function store(RequestConsultationRequest $request): JsonResponse
    {
        $consultation = $this->consultations->requestByPackage(
            $request->user(),
            $request->serviceId(),
            $request->topic(),
            $request->message(),
        );
        $consultation->load(['messages.sender', 'architectProfile.user']);

        return response()->json([
            'message' => 'Pengajuan konsultasi terkirim.',
            'data' => new ConsultationResource($consultation),
        ], 201);
    }

    public function cancel(Request $request, int $consultation): JsonResponse
    {
        $target = $this->consultations->findOrFail($consultation);
        Gate::authorize('cancel', $target);

        $cancelled = $this->consultations->cancel($target, $request->user());
        $cancelled->load('architectProfile.user');

        return response()->json([
            'message' => 'Konsultasi dibatalkan.',
            'data' => new ConsultationResource($cancelled),
        ]);
    }
}
