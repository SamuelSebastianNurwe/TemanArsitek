<?php

namespace App\Modules\Booking\Enums;

/**
 * Tab pada "Pesanan Saya" milik klien.
 */
enum BookingFilter: string
{
    case Open = 'open';
    case Closed = 'closed';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Berjalan',
            self::Closed => 'Selesai',
            self::All => 'Semua',
        };
    }

    /**
     * @return list<BookingStatus>|null null berarti semua status
     */
    public function statuses(): ?array
    {
        $open = array_values(array_filter(BookingStatus::cases(), fn (BookingStatus $status) => $status->isOpen()));
        $closed = array_values(array_filter(BookingStatus::cases(), fn (BookingStatus $status) => ! $status->isOpen()));

        return match ($this) {
            self::Open => $open,
            self::Closed => $closed,
            self::All => null,
        };
    }
}
