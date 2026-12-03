<?php

namespace App\Modules\Consultation\Enums;

/**
 * Tab pada "Konsultasi Saya" milik klien.
 */
enum ConsultationFilter: string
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
     * @return list<ConsultationStatus>|null null berarti semua status
     */
    public function statuses(): ?array
    {
        return match ($this) {
            self::Open => ConsultationStatus::openStatuses(),
            self::Closed => [
                ConsultationStatus::Completed,
                ConsultationStatus::Rejected,
                ConsultationStatus::Cancelled,
                ConsultationStatus::Answered,
            ],
            self::All => null,
        };
    }
}
