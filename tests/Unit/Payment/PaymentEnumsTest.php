<?php

namespace Tests\Unit\Payment;

use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStage;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Enums\PayoutStatus;
use Tests\TestCase;

class PaymentEnumsTest extends TestCase
{
    public function test_stage_labels_use_configured_percent(): void
    {
        $this->assertSame('DP 50%', PaymentStage::DownPayment->label());
        $this->assertSame('Pelunasan 50%', PaymentStage::Settlement->label());

        config(['teman_arsitek.payment.down_payment_percent' => 30]);

        $this->assertSame('DP 30%', PaymentStage::DownPayment->label());
        $this->assertSame('Pelunasan 70%', PaymentStage::Settlement->label());
    }

    public function test_status_labels_and_badges(): void
    {
        $expected = [
            'submitted' => ['Menunggu verifikasi', 'warning'],
            'verified' => ['Terverifikasi', 'success'],
            'rejected' => ['Ditolak', 'danger'],
        ];

        $this->assertCount(count($expected), PaymentStatus::cases());

        foreach (PaymentStatus::cases() as $status) {
            $this->assertSame($expected[$status->value][0], $status->label());
            $this->assertSame($expected[$status->value][1], $status->badgeVariant());
        }
    }

    public function test_payout_status_labels_and_badges(): void
    {
        $expected = [
            'held' => ['Ditahan', 'neutral'],
            'pending' => ['Siap disalurkan', 'warning'],
            'released' => ['Disalurkan', 'success'],
            'cancelled' => ['Dibatalkan', 'danger'],
        ];

        $this->assertCount(count($expected), PayoutStatus::cases());

        foreach (PayoutStatus::cases() as $status) {
            $this->assertSame($expected[$status->value][0], $status->label());
            $this->assertSame($expected[$status->value][1], $status->badgeVariant());
        }
    }

    public function test_payable_type_labels(): void
    {
        $this->assertSame('Pesanan', PayableType::Booking->label());
        $this->assertSame('Konsultasi', PayableType::Consultation->label());
    }
}
