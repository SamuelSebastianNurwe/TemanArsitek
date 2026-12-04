<?php

namespace App\Modules\Booking\Enums;

/**
 * Tab pada "Pesanan Masuk" milik arsitek.
 */
enum ArchitectBookingFilter: string
{
    case Pending = 'pending';
    case Offered = 'offered';
    case Active = 'active';
    case Closed = 'closed';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu tanggapan',
            self::Offered => 'Penawaran dikirim',
            self::Active => 'Berjalan',
            self::Closed => 'Selesai',
            self::All => 'Semua',
        };
    }

    /**
     * @return list<BookingStatus>|null null berarti semua status
     */
    public function statuses(): ?array
    {
        return match ($this) {
            self::Pending => [BookingStatus::Pending],
            self::Offered => [BookingStatus::Offered],
            self::Active => [
                BookingStatus::AwaitingDownPayment,
                BookingStatus::InProgress,
                BookingStatus::AwaitingConfirmation,
                BookingStatus::AwaitingSettlement,
                BookingStatus::Disputed,
            ],
            self::Closed => [BookingStatus::Rejected, BookingStatus::Completed, BookingStatus::Cancelled],
            self::All => null,
        };
    }
}
