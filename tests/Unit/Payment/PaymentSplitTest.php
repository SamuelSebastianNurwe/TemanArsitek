<?php

namespace Tests\Unit\Payment;

use App\Modules\Payment\Enums\PaymentStage;
use App\Modules\Payment\Support\PaymentSplit;
use InvalidArgumentException;
use Tests\TestCase;

class PaymentSplitTest extends TestCase
{
    public function test_even_total_splits_in_half(): void
    {
        $this->assertSame(9_000_000, PaymentSplit::downPayment(18_000_000));
        $this->assertSame(9_000_000, PaymentSplit::settlement(18_000_000));
    }

    public function test_odd_remainder_goes_to_settlement(): void
    {
        $this->assertSame(8_750_000, PaymentSplit::downPayment(17_500_001));
        $this->assertSame(8_750_001, PaymentSplit::settlement(17_500_001));
    }

    public function test_tiny_totals(): void
    {
        $this->assertSame(0, PaymentSplit::downPayment(1));
        $this->assertSame(1, PaymentSplit::settlement(1));
        $this->assertSame(0, PaymentSplit::downPayment(0));
        $this->assertSame(0, PaymentSplit::settlement(0));
    }

    public function test_percent_comes_from_config(): void
    {
        config(['teman_arsitek.payment.down_payment_percent' => 30]);

        $this->assertSame(300, PaymentSplit::downPayment(1000));
        $this->assertSame(700, PaymentSplit::settlement(1000));
    }

    public function test_parts_always_add_up_to_total(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $total = random_int(0, 9_000_000_000);

            $this->assertSame($total, PaymentSplit::downPayment($total) + PaymentSplit::settlement($total));
        }
    }

    public function test_amount_for_stage(): void
    {
        $this->assertSame(8_750_000, PaymentSplit::amountFor(PaymentStage::DownPayment, 17_500_001));
        $this->assertSame(8_750_001, PaymentSplit::amountFor(PaymentStage::Settlement, 17_500_001));
    }

    public function test_negative_total_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PaymentSplit::downPayment(-1);
    }

    public function test_negative_total_is_rejected_for_settlement(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PaymentSplit::settlement(-5);
    }
}
