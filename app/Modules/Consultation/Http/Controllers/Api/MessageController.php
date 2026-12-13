<?php

namespace App\Modules\Consultation\Http\Controllers\Api;

use App\Modules\Consultation\Http\Requests\MessageWindowRequest;
use App\Modules\Consultation\Http\Requests\SendMessageRequest;
use App\Modules\Consultation\Http\Resources\ConsultationMessageResource;
use App\Modules\Consultation\Http\Resources\MessageWindowResource;
use App\Modules\Consultation\Services\ChatService;
use App\Modules\Consultation\Services\ConsultationService;
use App\Modules\Consultation\Support\MessageAttachmentStorage;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MessageController extends Controller
{
    public function __construct(
        private readonly ConsultationService $consultations,
        private readonly ChatService $chat,
        private readonly MessageAttachmentStorage $attachments,
    ) {}

    public function index(MessageWindowRequest $request, int $consultation): MessageWindowResource
    {
        $target = $this->consultations->findWithParties($consultation);
        Gate::authorize('view', $target);

        $messages = $this->chat->window($target, $request->afterId(), $request->beforeId());
        $this->chat->markRead($target, $request->user());

        return new MessageWindowResource($target, $messages, (int) $request->afterId());
    }

    public function store(SendMessageRequest $request, int $consultation): JsonResponse
    {
        $target = $this->consultations->findWithParties($consultation);
        Gate::authorize('sendMessage', $target);

        $message = $this->chat->send($target, $request->user(), $request->body(), $request->attachmentFile());
        $message->load('sender');

        return (new ConsultationMessageResource($message))->response()->setStatusCode(201);
    }

    public function attachment(int $consultation, int $message): BinaryFileResponse
    {
        $target = $this->consultations->findWithParties($consultation);
        Gate::authorize('view', $target);

        return $this->attachments->response($this->chat->findMessage($target, $message));
    }
}
