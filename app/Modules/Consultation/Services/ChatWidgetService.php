<?php

namespace App\Modules\Consultation\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\ConsultationType;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Obrolan yang tampil sebagai bubble chat mengambang: konsultasi berbayar yang masih berjalan milik penonton.
 */
class ChatWidgetService
{
    /**
     * @return Collection<int, Consultation>
     */
    public function conversationsFor(User $viewer): Collection
    {
        return Consultation::query()
            ->where('type', ConsultationType::Paid)
            ->where(fn (Builder $query) => $this->ownedBy($query, $viewer))
            ->whereIn('status', ConsultationStatus::openStatuses())
            ->with(['client', 'architectProfile.user', 'latestMessage'])
            ->withUnreadFor($viewer)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit((int) config('teman_arsitek.consultation.widget_limit'))
            ->get();
    }

    /**
     * @param  Builder<Consultation>  $query
     */
    private function ownedBy(Builder $query, User $viewer): void
    {
        if ($viewer->hasRole(UserRole::Architect)) {
            $query->where('architect_id', $viewer->architectProfile?->id ?? 0);

            return;
        }

        $query->where('client_id', $viewer->id);
    }
}
