<?php

namespace App\Modules\Consultation\Services;

use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Daftar konsultasi berbayar untuk admin: hanya metadata, tanpa memuat isi pesan.
 */
class AdminConsultationService
{
    /**
     * Status yang menjadi tab; Answered khusus Tanya Singkat sehingga tidak ada.
     *
     * @return list<ConsultationStatus>
     */
    public function tabStatuses(): array
    {
        return array_values(array_filter(ConsultationStatus::cases(), fn (ConsultationStatus $status) => $status !== ConsultationStatus::Answered));
    }

    /**
     * @return LengthAwarePaginator<int, Consultation>
     */
    public function paginate(?string $search, ?ConsultationStatus $status): LengthAwarePaginator
    {
        return $this->searchQuery($search)
            ->when($status, fn (Builder $query) => $query->where('consultations.status', $status->value))
            ->with(['client', 'architectProfile.user'])
            ->orderByDesc('consultations.last_message_at')
            ->orderByDesc('consultations.id')
            ->paginate((int) config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * @return array<string, int> jumlah per status ditambah "all"
     */
    public function countByStatus(?string $search): array
    {
        $byStatus = $this->searchQuery($search)
            ->toBase()
            ->selectRaw('consultations.status, COUNT(*) as total')
            ->groupBy('consultations.status')
            ->pluck('total', 'status');

        $counts = [];
        foreach ($this->tabStatuses() as $status) {
            $counts[$status->value] = (int) ($byStatus[$status->value] ?? 0);
        }
        $counts['all'] = array_sum($counts);

        return $counts;
    }

    /**
     * @return Builder<Consultation>
     */
    private function searchQuery(?string $search): Builder
    {
        $search = trim((string) $search);

        return Consultation::query()->paid()->when($search !== '', function (Builder $query) use ($search) {
            $pattern = LikePattern::contains($search);
            $escape = LikePattern::ESCAPE_CHAR;

            $query->where(function (Builder $query) use ($pattern, $escape) {
                $query->whereHas('client', fn (Builder $user) => $user->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]))
                    ->orWhereHas('architectProfile.user', fn (Builder $user) => $user->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]));
            });
        });
    }
}
