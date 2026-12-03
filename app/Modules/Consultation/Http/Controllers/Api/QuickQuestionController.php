<?php

namespace App\Modules\Consultation\Http\Controllers\Api;

use App\Modules\Consultation\Http\Requests\AskQuickQuestionRequest;
use App\Modules\Consultation\Http\Resources\ConsultationResource;
use App\Modules\Consultation\Services\QuickQuestionService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuickQuestionController extends Controller
{
    public function __construct(private readonly QuickQuestionService $quickQuestions) {}

    public function quota(Request $request): JsonResponse
    {
        $quota = $this->quickQuestions->quotaFor($request->user());

        return response()->json([
            'message' => 'OK',
            'data' => [
                'limit' => $quota->limit,
                'used' => $quota->used,
                'remaining' => $quota->remaining,
                'renews_at' => $quota->renewsAt?->toIso8601String(),
            ],
        ]);
    }

    public function store(AskQuickQuestionRequest $request): JsonResponse
    {
        $architect = $this->quickQuestions->findArchitect($request->architectId());
        $consultation = $this->quickQuestions->ask($request->user(), $request->topic(), $request->question(), $architect);
        $consultation->load(['messages.sender', 'architectProfile.user']);

        return response()->json([
            'message' => 'Pertanyaan terjawab.',
            'data' => new ConsultationResource($consultation),
        ], 201);
    }
}
