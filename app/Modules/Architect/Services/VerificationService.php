<?php

namespace App\Modules\Architect\Services;

use App\Modules\Architect\Enums\VerificationDecision;
use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Events\ArchitectRejected;
use App\Modules\Architect\Events\ArchitectVerified;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerificationService
{
    public function approve(ArchitectProfile $profile, User $admin): ArchitectProfile
    {
        return $this->decide($profile, $admin, VerificationDecision::Approved, null);
    }

    public function reject(ArchitectProfile $profile, User $admin, string $reason): ArchitectProfile
    {
        return $this->decide($profile, $admin, VerificationDecision::Rejected, $reason);
    }

    /**
     * Daftar untuk admin: menunggu (terlama diajukan) dulu, lalu sisanya yang terbaru diubah.
     */
    public function paginateForAdmin(?string $search, ?VerificationStatus $status): LengthAwarePaginator
    {
        $pendingFirst = "CASE WHEN architect_profiles.verification_status = '".VerificationStatus::Pending->value."' THEN 0 ELSE 1 END";

        return $this->searchQuery($search)
            ->when($status, fn (Builder $query) => $query->where('verification_status', $status->value))
            ->with(['user', 'location', 'latestRejection'])
            ->orderByRaw($pendingFirst)
            ->orderByRaw("CASE WHEN ({$pendingFirst}) = 0 THEN architect_profiles.submitted_at END ASC")
            ->orderByDesc('architect_profiles.updated_at')
            ->orderByDesc('architect_profiles.id')
            ->paginate(config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * Jumlah profil per status (satu query GROUP BY) + "all", untuk tab filter.
     *
     * @return array<string, int>
     */
    public function countByStatus(?string $search): array
    {
        $counts = $this->searchQuery($search)
            ->toBase()
            ->selectRaw('verification_status, COUNT(*) as total')
            ->groupBy('verification_status')
            ->pluck('total', 'verification_status');

        $result = [];
        foreach (VerificationStatus::cases() as $case) {
            $result[$case->value] = (int) ($counts[$case->value] ?? 0);
        }
        $result['all'] = array_sum($result);

        return $result;
    }

    /**
     * @return Collection<int, ArchitectProfile>
     */
    public function oldestPending(int $limit): Collection
    {
        return ArchitectProfile::query()
            ->where('verification_status', VerificationStatus::Pending->value)
            ->with('user')
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Builder<ArchitectProfile>
     */
    private function searchQuery(?string $search): Builder
    {
        $search = trim((string) $search);

        return ArchitectProfile::query()->when($search !== '', function (Builder $query) use ($search) {
            $pattern = LikePattern::contains($search);
            $escape = LikePattern::ESCAPE_CHAR;

            $query->where(function (Builder $query) use ($pattern, $escape) {
                $query->whereRaw("architect_profiles.city LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('user', fn (Builder $user) => $user
                        ->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern])
                        ->orWhereRaw("users.email LIKE ? ESCAPE '{$escape}'", [$pattern]));
            });
        });
    }

    private function decide(ArchitectProfile $profile, User $admin, VerificationDecision $decision, ?string $reason): ArchitectProfile
    {
        return DB::transaction(function () use ($profile, $admin, $decision, $reason) {
            // Kunci baris dan baca ulang status, supaya dua keputusan bersamaan tidak sama-sama lolos.
            $locked = ArchitectProfile::whereKey($profile->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->verification_status !== VerificationStatus::Pending) {
                throw ValidationException::withMessages([
                    'verification_status' => 'Hanya profil yang menunggu verifikasi yang bisa diputuskan.',
                ]);
            }

            $locked->forceFill([
                'verification_status' => $decision === VerificationDecision::Approved
                    ? VerificationStatus::Verified
                    : VerificationStatus::Rejected,
            ])->save();

            $locked->verificationLogs()->make([
                'decision' => $decision,
                'reason' => $reason,
                'decided_at' => now(),
            ])->forceFill(['admin_id' => $admin->id])->save();

            $profile->refresh();
            $this->dispatchDecision($profile, $admin, $decision, $reason);

            return $profile;
        });
    }

    private function dispatchDecision(ArchitectProfile $profile, User $admin, VerificationDecision $decision, ?string $reason): void
    {
        if ($decision === VerificationDecision::Approved) {
            event(new ArchitectVerified($profile, $admin));

            return;
        }

        event(new ArchitectRejected($profile, $admin, (string) $reason));
    }
}
