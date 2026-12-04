<?php

namespace Tests\Unit\Booking;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Enums\DisputeOutcome;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BookingStatusTest extends TestCase
{
    public function test_status_labels_and_badges(): void
    {
        $expected = [
            'pending' => ['Menunggu persetujuan', 'warning'],
            'offered' => ['Penawaran dikirim', 'info'],
            'rejected' => ['Ditolak', 'danger'],
            'awaiting_down_payment' => ['Menunggu DP', 'warning'],
            'in_progress' => ['Dikerjakan', 'success'],
            'awaiting_confirmation' => ['Menunggu konfirmasi klien', 'info'],
            'awaiting_settlement' => ['Menunggu pelunasan', 'warning'],
            'completed' => ['Selesai', 'neutral'],
            'cancelled' => ['Dibatalkan', 'neutral'],
            'disputed' => ['Sengketa', 'danger'],
        ];

        $this->assertCount(10, BookingStatus::cases());

        foreach ($expected as $value => [$label, $badge]) {
            $status = BookingStatus::from($value);

            $this->assertSame($label, $status->label());
            $this->assertSame($badge, $status->badgeVariant());
        }
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function transitionTable(): array
    {
        return [
            'pending' => ['pending', ['offered', 'rejected', 'cancelled']],
            'offered' => ['offered', ['awaiting_down_payment', 'cancelled']],
            'awaiting_down_payment' => ['awaiting_down_payment', ['in_progress', 'cancelled']],
            'in_progress' => ['in_progress', ['awaiting_settlement', 'awaiting_confirmation', 'disputed']],
            'awaiting_settlement' => ['awaiting_settlement', ['awaiting_confirmation', 'disputed']],
            'awaiting_confirmation' => ['awaiting_confirmation', ['completed', 'in_progress', 'disputed']],
            'disputed' => ['disputed', ['in_progress', 'awaiting_settlement', 'awaiting_confirmation', 'completed', 'cancelled']],
            'rejected' => ['rejected', []],
            'completed' => ['completed', []],
            'cancelled' => ['cancelled', []],
        ];
    }

    /**
     * @param  list<string>  $allowed
     */
    #[DataProvider('transitionTable')]
    public function test_transition_table(string $from, array $allowed): void
    {
        $source = BookingStatus::from($from);

        foreach (BookingStatus::cases() as $target) {
            $this->assertSame(
                in_array($target->value, $allowed, true),
                $source->canTransitionTo($target),
                "{$from} -> {$target->value}",
            );
        }

        $this->assertEqualsCanonicalizing(
            $allowed,
            array_map(fn (BookingStatus $status) => $status->value, $source->transitions()),
        );
    }

    public function test_final_statuses_have_no_transitions_and_are_not_open(): void
    {
        foreach ([BookingStatus::Rejected, BookingStatus::Completed, BookingStatus::Cancelled] as $status) {
            $this->assertSame([], $status->transitions());
            $this->assertFalse($status->isOpen());
        }

        $this->assertTrue(BookingStatus::Disputed->isOpen());
        $this->assertTrue(BookingStatus::Pending->isOpen());
    }

    public function test_can_be_disputed_only_for_three_statuses(): void
    {
        $disputable = array_filter(BookingStatus::cases(), fn (BookingStatus $status) => $status->canBeDisputed());

        $this->assertEqualsCanonicalizing(
            [BookingStatus::InProgress, BookingStatus::AwaitingSettlement, BookingStatus::AwaitingConfirmation],
            array_values($disputable),
        );
    }

    public function test_pre_down_payment_statuses(): void
    {
        $this->assertSame([BookingStatus::Pending, BookingStatus::Offered], BookingStatus::preDownPayment());
    }

    public function test_dispute_outcome_labels(): void
    {
        $this->assertSame('Lanjutkan pekerjaan', DisputeOutcome::Continue->label());
        $this->assertSame('Nyatakan pekerjaan selesai', DisputeOutcome::Complete->label());
        $this->assertSame('Batalkan pesanan', DisputeOutcome::Cancel->label());
        $this->assertSame('continue', DisputeOutcome::Continue->value);
    }
}
