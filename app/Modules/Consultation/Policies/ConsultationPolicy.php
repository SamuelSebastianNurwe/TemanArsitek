<?php

namespace App\Modules\Consultation\Policies;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Auth\Access\Response;

class ConsultationPolicy
{
    public function respond(User $user, Consultation $consultation): Response
    {
        return $consultation->viewerRole($user) === MessageSenderRole::Architect ? Response::allow() : $this->denied();
    }

    public function view(User $user, Consultation $consultation): Response
    {
        return $consultation->isParticipant($user) ? Response::allow() : $this->denied();
    }

    /**
     * Hanya peserta yang boleh mencoba; status non-aktif ditolak ChatService sebagai galat form, bukan 403.
     */
    public function sendMessage(User $user, Consultation $consultation): Response
    {
        return $this->view($user, $consultation);
    }

    public function complete(User $user, Consultation $consultation): Response
    {
        return $consultation->client_id === $user->id ? Response::allow() : $this->denied();
    }

    public function cancel(User $user, Consultation $consultation): Response
    {
        return $consultation->client_id === $user->id ? Response::allow() : $this->denied();
    }

    private function denied(): Response
    {
        return Response::deny('Anda tidak memiliki akses ke fitur ini.');
    }
}
