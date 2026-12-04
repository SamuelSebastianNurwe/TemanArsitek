<?php

namespace App\Modules\Payment\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Enums\PayoutStatus;
use App\Modules\Payment\Events\PaymentRejected;
use App\Modules\Payment\Events\PaymentVerified;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Payout;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin memverifikasi atau menolak bukti pembayaran. Verifikasi meneruskan efeknya ke modul sumber dan membuat penyaluran dana.
 */
class PaymentVerificationService
{
    private const REFERENCE_PATTERN = '/^([A-Za-z]+)-(\d{1,18})$/';

    public function __construct(private readonly PayableResolver $resolver) {}

    /**
     * @throws ValidationException key `status` bila sudah diproses atau sumbernya berubah
     */
    public function verify(Payment $payment, User $admin): Payment
    {
        return DB::transaction(function () use ($payment, $admin) {
            $locked = $this->lockSubmitted($payment);
            $this->applyToSource($locked);
            $this->markReviewed($locked, $admin, PaymentStatus::Verified);
            $this->createPayout($locked);

            event(new PaymentVerified($locked));

            return $locked;
        });
    }

    /**
     * @throws ValidationException key `status` bila sudah diproses
     */
    public function reject(Payment $payment, User $admin, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason) {
            $locked = $this->lockSubmitted($payment);
            $locked->forceFill(['rejection_reason' => $reason]);
            $this->markReviewed($locked, $admin, PaymentStatus::Rejected);

            event(new PaymentRejected($locked));

            return $locked;
        });
    }

    /**
     * @return LengthAwarePaginator<int, Payment>
     */
    public function paginateForAdmin(?PaymentStatus $status, ?PayableType $type, ?string $search): LengthAwarePaginator
    {
        return Payment::query()
            ->when($status, fn (Builder $query) => $query->withStatus($status))
            ->when($type, fn (Builder $query) => $query->whereNotNull($type->value.'_id'))
            ->when(trim((string) $search) !== '', fn (Builder $query) => $this->applySearch($query, trim((string) $search)))
            ->with(['client', 'architectProfile.user', 'payout'])
            ->orderByRaw("CASE WHEN status = 'submitted' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN status = 'submitted' THEN id END ASC")
            ->orderByDesc('id')
            ->paginate((int) config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * @return array<string, int> jumlah per status ditambah "all"
     */
    public function countByStatus(): array
    {
        $byStatus = Payment::query()
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [];
        foreach (PaymentStatus::cases() as $status) {
            $counts[$status->value] = (int) ($byStatus[$status->value] ?? 0);
        }
        $counts['all'] = array_sum($counts);

        return $counts;
    }

    /**
     * @return Collection<int, Payment>
     */
    public function oldestSubmitted(int $limit): Collection
    {
        return Payment::query()
            ->withStatus(PaymentStatus::Submitted)
            ->with(['client', 'architectProfile.user'])
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @throws ValidationException
     */
    private function lockSubmitted(Payment $payment): Payment
    {
        $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

        if ($locked->status !== PaymentStatus::Submitted) {
            throw ValidationException::withMessages(['status' => 'Pembayaran ini sudah diproses.']);
        }

        return $locked;
    }

    /**
     * @throws ValidationException
     */
    private function applyToSource(Payment $payment): void
    {
        try {
            $this->resolver->markStagePaid($payment);
        } catch (ValidationException $failure) {
            $message = collect($failure->errors())->flatten()->first();

            throw ValidationException::withMessages(['status' => "{$message} Tolak bukti ini bila pesanan sudah berubah."]);
        }
    }

    private function markReviewed(Payment $payment, User $admin, PaymentStatus $status): void
    {
        $payment->forceFill([
            'status' => $status,
            'reviewed_at' => now(),
            'reviewed_by' => $admin->id,
        ])->save();
    }

    /**
     * @throws ValidationException
     */
    private function createPayout(Payment $payment): void
    {
        $status = $this->resolver->initialPayoutStatus($payment);

        try {
            (new Payout)->forceFill([
                'payment_id' => $payment->id,
                'architect_id' => $payment->architect_id,
                'amount' => $payment->amount,
                'status' => $status,
                'ready_at' => $status === PayoutStatus::Pending ? now() : null,
            ])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['status' => 'Pembayaran ini sudah diproses.']);
        }
    }

    /**
     * @param  Builder<Payment>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        $pattern = LikePattern::contains($search);
        $escape = LikePattern::ESCAPE_CHAR;
        $reference = $this->referenceTarget($search);

        $query->where(function (Builder $query) use ($pattern, $escape, $reference) {
            $query->whereHas('client', fn (Builder $user) => $user->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]))
                ->orWhereHas('architectProfile.user', fn (Builder $user) => $user->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]))
                ->when($reference, fn (Builder $query) => $query->orWhere($reference[0], $reference[1]));
        });
    }

    /**
     * Mengurai kode seperti PSN-000012 atau KSL-000045 menjadi kolom sumber dan id.
     *
     * @return array{0: string, 1: int}|null
     */
    private function referenceTarget(string $search): ?array
    {
        if (preg_match(self::REFERENCE_PATTERN, $search, $matches) !== 1) {
            return null;
        }

        $prefix = strtoupper($matches[1]);

        return match ($prefix) {
            strtoupper((string) config('teman_arsitek.booking.code_prefix')) => [PayableType::Booking->value.'_id', (int) $matches[2]],
            strtoupper((string) config('teman_arsitek.payment.consultation_code_prefix')) => [PayableType::Consultation->value.'_id', (int) $matches[2]],
            default => null,
        };
    }
}
