<?php

namespace App\Modules\Consultation\Http\Controllers\Web;

use App\Modules\Consultation\Http\Requests\MessageWindowRequest;
use App\Modules\Consultation\Http\Requests\SendMessageRequest;
use App\Modules\Consultation\Http\Resources\ConsultationMessageResource;
use App\Modules\Consultation\Http\Resources\MessageWindowResource;
use App\Modules\Consultation\Services\ChatService;
use App\Modules\Consultation\Services\ConsultationService;
use App\Modules\Consultation\Support\MessageAttachmentStorage;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ChatController extends Controller
{
    public function __construct(
        private readonly ConsultationService $consultations,
        private readonly ChatService $chat,
        private readonly MessageAttachmentStorage $attachments,
    ) {}

    public function show(MessageWindowRequest $request, int $consultation): View
    {
        $target = $this->consultations->findWithParties($consultation);
        Gate::authorize('view', $target);

        $messages = $this->chat->latest($target, $request->beforeId());
        $this->chat->markRead($target, $request->user());

        return view('consultation::chat.show', [
            'consultation' => $target,
            'messages' => $messages,
            'hasOlder' => $this->chat->hasOlder($target, $messages->first()?->id),
            'layout' => $request->user()->hasRole(UserRole::Architect) ? 'shared::layouts.architect' : 'shared::layouts.public',
            'isClient' => $target->client_id === $request->user()->id,
            'inviteArchitect' => $this->consultations->invitableArchitect($target),
        ]);
    }

    public function messages(MessageWindowRequest $request, int $consultation): MessageWindowResource
    {
        $target = $this->consultations->findWithParties($consultation);
        Gate::authorize('view', $target);

        $messages = $this->chat->window($target, $request->afterId(), $request->beforeId());
        $this->chat->markRead($target, $request->user());

        return new MessageWindowResource($target, $messages, (int) $request->afterId());
    }

    /**
     * Form biasa dialihkan kembali ke percakapan; bubble chat mengambang (Accept: JSON) menerima pesan yang tersimpan.
     */
    public function store(SendMessageRequest $request, int $consultation): RedirectResponse|JsonResponse
    {
        $target = $this->consultations->findWithParties($consultation);
        Gate::authorize('sendMessage', $target);

        $message = $this->chat->send($target, $request->user(), $request->body(), $request->attachmentFile());

        if ($request->expectsJson()) {
            return (new ConsultationMessageResource($message->load('sender')))->response()->setStatusCode(201);
        }

        return redirect(route('consultation.show', $target).'#pesan-terakhir');
    }

    public function attachment(int $consultation, int $message): BinaryFileResponse
    {
        $target = $this->consultations->findWithParties($consultation);
        Gate::authorize('view', $target);

        return $this->attachments->response($this->chat->findMessage($target, $message));
    }
}
