<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Payment\Contracts\PaymentLedger;
use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Services\PayableResolver;
use App\Modules\Payment\Support\Payable;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use App\Modules\ProjectProgress\Services\ProgressService;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Pembacaan pesanan untuk admin (daftar, hitungan, antrean sengketa) dan ringkasan lengkap untuk API.
 */
class BookingQueryService
{
    private const REFERENCE_PATTERN = '/^([A-Za-z]+)-(\d{1,18})$/';

    private const API_PROGRESS_UPDATES = 5;

    public function __construct(
        private readonly PaymentLedger $ledger,
        private readonly PayableResolver $resolver,
        private readonly ProgressService $progress,
    ) {}

    /**
     * Status yang punya tab sendiri pada daftar admin, berurutan.
     *
     * @return list<BookingStatus>
     */
    public function adminTabStatuses(): array
    {
        return [
            BookingStatus::Disputed,
            BookingStatus::AwaitingDownPayment,
            BookingStatus::InProgress,
            BookingStatus::AwaitingSettlement,
            BookingStatus::Completed,
            BookingStatus::Cancelled,
        ];
    }

    /**
     * Sengketa terlama dahulu, lalu pesanan terbaru diperbarui.
     *
     * @return LengthAwarePaginator<int, Booking>
     */
    public function paginateForAdmin(?BookingStatus $status, ?string $search): LengthAwarePaginator
    {
        $term = trim((string) $search);

        return Booking::query()
            ->when($status, fn (Builder $query) => $query->withStatus($status))
            ->when($term !== '', fn (Builder $query) => $this->applySearch($query, $term))
            ->with(['client', 'architectProfile.user'])
            ->orderByRaw("CASE WHEN status = 'disputed' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN status = 'disputed' THEN disputed_at END ASC")
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate((int) config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * @return array<string, int> jumlah per status ditambah "all"
     */
    public function countByStatus(): array
    {
        $byStatus = Booking::query()
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [];
        foreach (BookingStatus::cases() as $status) {
            $counts[$status->value] = (int) ($byStatus[$status->value] ?? 0);
        }
        $counts['all'] = array_sum($counts);

        return $counts;
    }

    /**
     * @return Collection<int, Booking>
     */
    public function openDisputes(int $limit): Collection
    {
        return Booking::query()
            ->withStatus(BookingStatus::Disputed)
            ->with(['client', 'architectProfile.user'])
            ->orderBy('disputed_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Pembayaran, tagihan, dan progres terbaru untuk respons API detail pesanan.
     *
     * @return array{payments: Collection<int, Payment>, bill: Payable, latestPercent: int, updates: Collection<int, ProjectProgress>}
     */
    public function apiSummary(Booking $booking): array
    {
        return [
            'payments' => $this->ledger->forSource(PayableType::Booking, $booking->id),
            'bill' => $this->resolver->forBooking($booking->id),
            'latestPercent' => $this->progress->latestPercent($booking),
            'updates' => $this->progress->timeline($booking)->take(self::API_PROGRESS_UPDATES)->values(),
        ];
    }

    /**
     * @param  Builder<Booking>  $query
     */
    private function applySearch(Builder $query, string $term): void
    {
        $pattern = LikePattern::contains($term);
        $escape = LikePattern::ESCAPE_CHAR;
        $id = $this->codeTarget($term);

        $query->where(function (Builder $query) use ($pattern, $escape, $id) {
            $query->whereRaw("package_name LIKE ? ESCAPE '{$escape}'", [$pattern])
                ->orWhereHas('client', fn (Builder $user) => $user->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]))
                ->orWhereHas('architectProfile.user', fn (Builder $user) => $user->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]))
                ->when($id !== null, fn (Builder $query) => $query->orWhere('id', $id));
        });
    }

    /**
     * Mengurai kode seperti PSN-000012 menjadi id pesanan.
     */
    private function codeTarget(string $term): ?int
    {
        if (preg_match(self::REFERENCE_PATTERN, $term, $matches) !== 1) {
            return null;
        }

        $prefix = strtoupper((string) config('teman_arsitek.booking.code_prefix'));

        return strtoupper($matches[1]) === $prefix ? (int) $matches[2] : null;
    }
}
