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
        return $consultation->viewerRole($user) === MessageSenderRole::Architect
            ? Response::allow()
            : Response::deny('Anda tidak memiliki akses ke fitur ini.');
    }

    public function cancel(User $user, Consultation $consultation): Response
    {
        return $consultation->client_id === $user->id
            ? Response::allow()
            : Response::deny('Anda tidak memiliki akses ke fitur ini.');
    }
}
