<?php

namespace App\Modules\Consultation\Enums;

enum ConsultationStatus: string
{
    case Requested = 'requested';
    case AwaitingPayment = 'awaiting_payment';
    case Active = 'active';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Answered = 'answered';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Menunggu tanggapan',
            self::AwaitingPayment => 'Menunggu pembayaran',
            self::Active => 'Berlangsung',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
            self::Answered => 'Dijawab sistem',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Requested, self::AwaitingPayment => 'warning',
            self::Active => 'success',
            self::Completed, self::Cancelled => 'neutral',
            self::Rejected => 'danger',
            self::Answered => 'info',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, self::openStatuses(), true);
    }

    public function acceptsMessages(): bool
    {
        return $this === self::Active;
    }

    /**
     * @return list<self>
     */
    public static function openStatuses(): array
    {
        return [self::Requested, self::AwaitingPayment, self::Active];
    }
}
