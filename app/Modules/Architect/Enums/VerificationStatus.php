<?php

namespace App\Modules\Architect\Enums;

enum VerificationStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Pending => 'Menunggu verifikasi',
            self::Verified => 'Terverifikasi',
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
            self::Draft => 'neutral',
            self::Pending => 'warning',
            self::Verified => 'success',
            self::Rejected => 'danger',
        };
    }

    public function canBeEditedByOwner(): bool
    {
        return $this !== self::Pending;
    }

    public function canBeSubmitted(): bool
    {
        return in_array($this, [self::Draft, self::Rejected], true);
    }
}
