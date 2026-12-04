<?php

namespace App\Modules\Payment\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Payment\Contracts\PaymentLedger;
use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStage;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Support\Payable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PaymentQueryService implements PaymentLedger
{
    public function hasPendingSubmission(PayableType $type, int $sourceId): bool
    {
        return Payment::query()
            ->forSource($type, $sourceId)
            ->withStatus(PaymentStatus::Submitted)
            ->exists();
    }

    public function forSource(PayableType $type, int $sourceId): Collection
    {
        return Payment::query()
            ->forSource($type, $sourceId)
            ->with('payout')
            ->orderBy('id')
            ->get();
    }

    /**
     * Riwayat bukti satu sumber, terbaru lebih dulu.
     *
     * @return Collection<int, Payment>
     */
    public function historyForSource(PayableType $type, int $sourceId): Collection
    {
        return Payment::query()
            ->forSource($type, $sourceId)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return LengthAwarePaginator<int, Payment>
     */
    public function paginateForClient(User $client): LengthAwarePaginator
    {
        return Payment::query()
            ->where('client_id', $client->id)
            ->orderByDesc('id')
            ->paginate(config('teman_arsitek.pagination.per_page'));
    }

    /**
     * Tahap milik klien yang buktinya sedang menunggu verifikasi, dalam satu query.
     *
     * @return array<string, true>
     */
    public function pendingKeysForClient(User $client): array
    {
        return Payment::query()
            ->where('client_id', $client->id)
            ->withStatus(PaymentStatus::Submitted)
            ->get(['booking_id', 'consultation_id', 'stage'])
            ->mapWithKeys(fn (Payment $payment) => [self::key($payment->payableType(), $payment->sourceId(), $payment->stage) => true])
            ->all();
    }

    public static function pendingKey(Payable $payable): ?string
    {
        return $payable->dueStage === null ? null : self::key($payable->type, $payable->id, $payable->dueStage);
    }

    private static function key(PayableType $type, int $id, PaymentStage $stage): string
    {
        return "{$type->value}:{$id}:{$stage->value}";
    }
}
