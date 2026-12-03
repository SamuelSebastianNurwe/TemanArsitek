<?php

namespace App\Modules\Consultation\Enums;

/**
 * Tab pada kotak masuk konsultasi arsitek.
 */
enum ArchitectInboxFilter: string
{
    case Requested = 'requested';
    case AwaitingPayment = 'awaiting_payment';
    case Active = 'active';
    case Closed = 'closed';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Menunggu tanggapan',
            self::AwaitingPayment => 'Menunggu pembayaran',
            self::Active => 'Berlangsung',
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
            self::Requested => [ConsultationStatus::Requested],
            self::AwaitingPayment => [ConsultationStatus::AwaitingPayment],
            self::Active => [ConsultationStatus::Active],
            self::Closed => [ConsultationStatus::Completed, ConsultationStatus::Rejected, ConsultationStatus::Cancelled],
            self::All => null,
        };
    }
}
