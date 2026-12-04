<?php

namespace App\Modules\ProjectProgress\Http\Controllers\Api;

use App\Modules\Booking\Models\Booking;
use App\Modules\ProjectProgress\Http\Requests\StoreProgressRequest;
use App\Modules\ProjectProgress\Http\Resources\ProjectProgressResource;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use App\Modules\ProjectProgress\Services\ProgressService;
use App\Modules\ProjectProgress\Services\ProjectCompletionService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ProgressController extends Controller
{
    public function __construct(
        private readonly ProgressService $progress,
        private readonly ProjectCompletionService $completion,
    ) {}

    public function index(Request $request, int $booking): AnonymousResourceCollection
    {
        $target = Booking::query()->findOrFail($booking);
        Gate::authorize('view', $target);

        return ProjectProgressResource::collection($this->progress->timeline($target))
            ->additional(['message' => 'OK', 'meta' => ['latest_percent' => $this->progress->latestPercent($target)]]);
    }

    public function complete(Request $request, int $booking): JsonResponse
    {
        $target = Booking::query()->findOrFail($booking);
        Gate::authorize('post', [ProjectProgress::class, $target]);

        $updated = $this->completion->request($target, $request->user());

        return response()->json(['message' => 'Pengajuan selesai terkirim ke klien.', 'data' => ['status' => $updated->status->value]]);
    }

    public function store(StoreProgressRequest $request, int $booking): JsonResponse
    {
        $target = Booking::query()->findOrFail($booking);

        $created = $this->progress->post($target, $request->user(), $request->progressData(), $request->attachmentFiles());

        return response()->json([
            'message' => 'Progres diperbarui.',
            'data' => new ProjectProgressResource($created->load('author')),
        ], 201);
    }
}
