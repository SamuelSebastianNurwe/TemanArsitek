<?php

namespace App\Modules\Consultation\Http\Controllers\Api;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Http\Requests\ArchitectConsultationIndexRequest;
use App\Modules\Consultation\Http\Requests\ConsultationIndexRequest;
use App\Modules\Consultation\Http\Requests\RejectConsultationRequest;
use App\Modules\Consultation\Http\Requests\RequestConsultationRequest;
use App\Modules\Consultation\Http\Resources\ConsultationResource;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Services\ChatService;
use App\Modules\Consultation\Services\ConsultationResponseService;
use App\Modules\Consultation\Services\ConsultationService;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

class ConsultationController extends Controller
{
    public function __construct(
        private readonly ConsultationService $consultations,
        private readonly ConsultationResponseService $responses,
        private readonly ChatService $chat,
    ) {}

    /**
     * Klien melihat konsultasinya; arsitek melihat kotak masuknya. Filter divalidasi sesuai peran.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $items = $request->user()->hasRole(UserRole::Architect)
            ? $this->architectItems($request->user(), app(ArchitectConsultationIndexRequest::class))
            : $this->consultations->paginateForClient($request->user(), app(ConsultationIndexRequest::class)->filter()->value);

        return ConsultationResource::collection($items)->additional(['message' => 'OK']);
    }

    public function show(Request $request, int $consultation): JsonResponse
    {
        $target = $this->consultations->findWithParties($consultation);
        Gate::authorize('view', $target);

        $target->setRelation('messages', $this->chat->latest($target, null));
        $this->chat->markRead($target, $request->user());

        return response()->json(['message' => 'OK', 'data' => new ConsultationResource($target)]);
    }

    public function complete(Request $request, int $consultation): JsonResponse
    {
        $target = $this->consultations->findWithParties($consultation);
        Gate::authorize('complete', $target);

        $completed = $this->consultations->complete($target, $request->user());
        $completed->load('architectProfile.user');

        return response()->json(['message' => 'Konsultasi diselesaikan.', 'data' => new ConsultationResource($completed)]);
    }

    public function accept(Request $request, int $consultation): JsonResponse
    {
        $target = $this->consultations->findOrFail($consultation);
        Gate::authorize('respond', $target);

        $answered = $this->responses->accept($target, $request->user()->architectProfile()->firstOrFail());

        return $this->answeredResponse('Pengajuan diterima.', $answered);
    }

    public function reject(RejectConsultationRequest $request, int $consultation): JsonResponse
    {
        $target = $this->consultations->findOrFail($consultation);
        Gate::authorize('respond', $target);

        $answered = $this->responses->reject($target, $request->user()->architectProfile()->firstOrFail(), $request->reason());

        return $this->answeredResponse('Pengajuan ditolak.', $answered);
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

    /**
     * @return LengthAwarePaginator<int, Consultation>
     */
    private function architectItems(User $user, ArchitectConsultationIndexRequest $request): LengthAwarePaginator
    {
        $profile = $user->architectProfile()->firstOrFail();

        return $this->consultations->paginateForArchitect($profile, $request->filter()->value);
    }

    private function answeredResponse(string $message, Consultation $consultation): JsonResponse
    {
        $consultation->load('client');

        return response()->json(['message' => $message, 'data' => new ConsultationResource($consultation)]);
    }
}
