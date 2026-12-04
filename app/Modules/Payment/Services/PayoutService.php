<?php

namespace App\Modules\Payment\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Contracts\BookingBilling;
use App\Modules\Payment\Enums\PayoutStatus;
use App\Modules\Payment\Events\PayoutReleased;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Payout;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penyaluran dana ke arsitek: admin mencatat transfer; pesanan menahan atau membatalkan dana yang belum disalurkan.
 */
class PayoutService
{
    private const UNRELEASED = [PayoutStatus::Held, PayoutStatus::Pending];

    public function __construct(private readonly BookingBilling $bookings) {}

    /**
     * @throws ValidationException key `status` bila dana ditahan, sudah diproses, atau pesanan bersengketa
     */
    public function release(Payout $payout, User $admin, string $reference, ?string $note): Payout
    {
        return DB::transaction(function () use ($payout, $admin, $reference, $note) {
            $locked = Payout::query()->lockForUpdate()->findOrFail($payout->id);
            $this->assertReleasable($locked);

            $locked->forceFill([
                'status' => PayoutStatus::Released,
                'transfer_reference' => $reference,
                'note' => $note,
                'released_at' => now(),
                'released_by' => $admin->id,
            ])->save();

            event(new PayoutReleased($locked));

            return $locked;
        });
    }

    /**
     * Membatalkan dana pesanan yang belum disalurkan; dana yang sudah disalurkan tidak disentuh.
     */
    public function cancelUnreleasedForBooking(int $bookingId, string $note): int
    {
        return DB::transaction(function () use ($bookingId, $note) {
            $payouts = $this->lockedForBooking($bookingId, self::UNRELEASED);

            foreach ($payouts as $payout) {
                $payout->forceFill([
                    'status' => PayoutStatus::Cancelled,
                    'cancelled_at' => now(),
                    'note' => $note,
                ])->save();
            }

            return $payouts->count();
        });
    }

    /**
     * Dana pelunasan yang ditahan menjadi siap disalurkan setelah klien mengonfirmasi pekerjaan selesai.
     */
    public function makeHeldReadyForBooking(int $bookingId): int
    {
        return DB::transaction(function () use ($bookingId) {
            $payouts = $this->lockedForBooking($bookingId, [PayoutStatus::Held]);

            foreach ($payouts as $payout) {
                $payout->forceFill(['status' => PayoutStatus::Pending, 'ready_at' => now()])->save();
            }

            return $payouts->count();
        });
    }

    /**
     * @return LengthAwarePaginator<int, Payout>
     */
    public function paginateForAdmin(?PayoutStatus $status, ?string $search): LengthAwarePaginator
    {
        $oldestFirst = in_array($status, self::UNRELEASED, true);

        return Payout::query()
            ->when($status, fn (Builder $query) => $query->withStatus($status))
            ->when(trim((string) $search) !== '', fn (Builder $query) => $this->applySearch($query, trim((string) $search)))
            ->with(['payment.booking', 'architectProfile.user'])
            ->orderBy('id', $oldestFirst ? 'asc' : 'desc')
            ->paginate((int) config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * @return array<string, int> jumlah baris per status
     */
    public function countByStatus(): array
    {
        $byStatus = Payout::query()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return $this->perStatus(fn (PayoutStatus $status) => (int) ($byStatus[$status->value] ?? 0));
    }

    /**
     * @return array{held: int, pending: int, released: int} jumlah rupiah
     */
    public function totals(): array
    {
        return $this->sumByStatus(Payout::query());
    }

    /**
     * @return LengthAwarePaginator<int, Payout>
     */
    public function paginateForArchitect(ArchitectProfile $architect): LengthAwarePaginator
    {
        return Payout::query()
            ->where('architect_id', $architect->id)
            ->with('payment')
            ->orderByDesc('id')
            ->paginate((int) config('teman_arsitek.pagination.per_page'));
    }

    /**
     * @return array{held: int, pending: int, released: int} jumlah rupiah
     */
    public function totalsForArchitect(ArchitectProfile $architect): array
    {
        return $this->sumByStatus(Payout::query()->where('architect_id', $architect->id));
    }

    /**
     * @throws ValidationException
     */
    private function assertReleasable(Payout $payout): void
    {
        if ($payout->status === PayoutStatus::Held) {
            throw ValidationException::withMessages(['status' => 'Dana pelunasan masih ditahan sampai klien mengonfirmasi pekerjaan selesai.']);
        }

        if ($payout->status !== PayoutStatus::Pending) {
            throw ValidationException::withMessages(['status' => 'Dana ini sudah disalurkan atau dibatalkan.']);
        }

        $bookingId = Payment::query()->whereKey($payout->payment_id)->value('booking_id');

        if ($bookingId !== null && $this->bookings->isOnHold($bookingId)) {
            throw ValidationException::withMessages(['status' => 'Pesanan sedang dalam sengketa; penyaluran ditunda.']);
        }
    }

    /**
     * @param  list<PayoutStatus>  $statuses
     * @return Collection<int, Payout>
     */
    private function lockedForBooking(int $bookingId, array $statuses): Collection
    {
        return Payout::query()
            ->whereIn('payment_id', Payment::query()->where('booking_id', $bookingId)->select('id'))
            ->withStatus(...$statuses)
            ->lockForUpdate()
            ->get();
    }

    /**
     * @param  Builder<Payout>  $query
     * @return array{held: int, pending: int, released: int}
     */
    private function sumByStatus(Builder $query): array
    {
        $sums = $query->toBase()->selectRaw('status, SUM(amount) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'held' => (int) ($sums[PayoutStatus::Held->value] ?? 0),
            'pending' => (int) ($sums[PayoutStatus::Pending->value] ?? 0),
            'released' => (int) ($sums[PayoutStatus::Released->value] ?? 0),
        ];
    }

    /**
     * @param  callable(PayoutStatus): int  $value
     * @return array<string, int>
     */
    private function perStatus(callable $value): array
    {
        $result = [];
        foreach (PayoutStatus::cases() as $status) {
            $result[$status->value] = $value($status);
        }

        return $result;
    }

    /**
     * @param  Builder<Payout>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        $pattern = LikePattern::contains($search);
        $escape = LikePattern::ESCAPE_CHAR;

        $query->whereHas('architectProfile.user', fn (Builder $user) => $user->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]));
    }
}
