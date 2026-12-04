<?php

namespace App\Modules\Consultation\Http\Controllers\Web;

use App\Modules\Consultation\Http\Requests\MessageWindowRequest;
use App\Modules\Consultation\Http\Requests\SendMessageRequest;
use App\Modules\Consultation\Http\Resources\MessageWindowResource;
use App\Modules\Consultation\Services\ChatService;
use App\Modules\Consultation\Services\ConsultationService;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function __construct(
        private readonly ConsultationService $consultations,
        private readonly ChatService $chat,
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

    public function store(SendMessageRequest $request, int $consultation): RedirectResponse
    {
        $target = $this->consultations->findWithParties($consultation);
        Gate::authorize('sendMessage', $target);

        $this->chat->send($target, $request->user(), $request->body());

        return redirect(route('consultation.show', $target).'#pesan-terakhir');
    }
}
