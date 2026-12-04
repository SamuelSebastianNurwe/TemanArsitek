<?php

namespace App\Modules\Booking\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Offered = 'offered';
    case Rejected = 'rejected';
    case AwaitingDownPayment = 'awaiting_down_payment';
    case InProgress = 'in_progress';
    case AwaitingConfirmation = 'awaiting_confirmation';
    case AwaitingSettlement = 'awaiting_settlement';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Disputed = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu persetujuan',
            self::Offered => 'Penawaran dikirim',
            self::Rejected => 'Ditolak',
            self::AwaitingDownPayment => 'Menunggu DP',
            self::InProgress => 'Dikerjakan',
            self::AwaitingConfirmation => 'Menunggu konfirmasi klien',
            self::AwaitingSettlement => 'Menunggu pelunasan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Disputed => 'Sengketa',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Pending, self::AwaitingDownPayment, self::AwaitingSettlement => 'warning',
            self::Offered, self::AwaitingConfirmation => 'info',
            self::InProgress => 'success',
            self::Rejected, self::Disputed => 'danger',
            self::Completed, self::Cancelled => 'neutral',
        };
    }

    /**
     * Status tujuan yang sah dari status ini. Syarat tambahan (mis. settlement_paid_at)
     * diperiksa oleh service yang menjalankan transisinya.
     *
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Pending => [self::Offered, self::Rejected, self::Cancelled],
            self::Offered => [self::AwaitingDownPayment, self::Cancelled],
            self::AwaitingDownPayment => [self::InProgress, self::Cancelled],
            self::InProgress => [self::AwaitingSettlement, self::AwaitingConfirmation, self::Disputed],
            self::AwaitingSettlement => [self::AwaitingConfirmation, self::Disputed],
            self::AwaitingConfirmation => [self::Completed, self::InProgress, self::Disputed],
            self::Disputed => [
                self::InProgress,
                self::AwaitingSettlement,
                self::AwaitingConfirmation,
                self::Completed,
                self::Cancelled,
            ],
            self::Rejected, self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->transitions(), true);
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Rejected, self::Completed, self::Cancelled], true);
    }

    public function canBeDisputed(): bool
    {
        return in_array($this, [self::InProgress, self::AwaitingSettlement, self::AwaitingConfirmation], true);
    }

    public function needsClientAction(): bool
    {
        return in_array($this, [self::Offered, self::AwaitingDownPayment, self::AwaitingConfirmation, self::AwaitingSettlement], true);
    }

    /**
     * @return list<self>
     */
    public static function preDownPayment(): array
    {
        return [self::Pending, self::Offered];
    }
}
