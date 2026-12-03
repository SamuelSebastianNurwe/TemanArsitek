<?php

namespace App\Modules\Portfolio\Enums;

enum PortfolioStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu tinjauan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    /**
     * Label singkat untuk badge dan tab.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            default => $this->label(),
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
