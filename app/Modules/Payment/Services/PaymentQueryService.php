<?php

namespace App\Modules\Payment\Services;

use App\Modules\Payment\Contracts\PaymentLedger;
use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use Illuminate\Database\Eloquent\Collection;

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
}
