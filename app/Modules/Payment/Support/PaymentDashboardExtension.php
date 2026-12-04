<?php

namespace App\Modules\Payment\Support;

use App\Modules\AdminDashboard\Contracts\DashboardExtension;
use App\Modules\AdminDashboard\Services\DashboardQueueItem;
use App\Modules\AdminDashboard\Services\DashboardStat;
use App\Modules\Catalog\Support\Rupiah;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Services\PaymentVerificationService;
use App\Modules\Payment\Services\PayoutService;

class PaymentDashboardExtension implements DashboardExtension
{
    public const QUEUE_TYPE = 'payment';

    public function __construct(
        private readonly PaymentVerificationService $payments,
        private readonly PayoutService $payouts,
    ) {}

    public function queueItems(int $limit): array
    {
        return $this->payments->oldestSubmitted($limit)
            ->map(fn (Payment $payment) => new DashboardQueueItem(
                id: $payment->id,
                type: self::QUEUE_TYPE,
                typeLabel: 'Bukti '.$payment->stage->label().': '.$payment->reference(),
                name: $payment->client->name,
                city: null,
                photoUrl: null,
                submittedAt: $payment->created_at,
                url: route('payment.admin.payments.show', $payment),
            ))
            ->values()
            ->all();
    }

    public function stats(): array
    {
        $totals = $this->payouts->totals();

        return [
            new DashboardStat(
                'Bukti menunggu verifikasi',
                (string) $this->payments->countByStatus()[PaymentStatus::Submitted->value],
                'Bukti transfer DP dan pelunasan',
                route('payment.admin.payments.index', ['status' => PaymentStatus::Submitted->value]),
            ),
            new DashboardStat('Dana siap disalurkan', Rupiah::format($totals['pending']), 'Menunggu transfer ke arsitek', route('payment.admin.payouts.index')),
            new DashboardStat('Dana ditahan', Rupiah::format($totals['held']), 'Pelunasan menunggu konfirmasi klien', null),
        ];
    }
}
