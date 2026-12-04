<?php

namespace App\Modules\Booking\Policies;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Auth\Access\Response;

class BookingPolicy
{
    public function view(User $user, Booking $booking): Response
    {
        return $booking->isParticipant($user) || $user->hasRole(UserRole::Admin) ? Response::allow() : $this->denied();
    }

    public function decideOffer(User $user, Booking $booking): Response
    {
        return $this->ownedByClient($user, $booking);
    }

    public function cancel(User $user, Booking $booking): Response
    {
        return $this->ownedByClient($user, $booking);
    }

    public function confirmCompletion(User $user, Booking $booking): Response
    {
        return $this->ownedByClient($user, $booking);
    }

    public function respond(User $user, Booking $booking): Response
    {
        $profileId = $user->architectProfile?->id;

        return $profileId !== null && $booking->architect_id === $profileId ? Response::allow() : $this->denied();
    }

    public function dispute(User $user, Booking $booking): Response
    {
        return $booking->isParticipant($user) ? Response::allow() : $this->denied();
    }

    private function ownedByClient(User $user, Booking $booking): Response
    {
        return $booking->client_id === $user->id ? Response::allow() : $this->denied();
    }

    private function denied(): Response
    {
        return Response::deny('Anda tidak memiliki akses ke fitur ini.');
    }
}
