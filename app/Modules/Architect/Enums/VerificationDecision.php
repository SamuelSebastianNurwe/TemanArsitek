<?php

namespace App\Modules\Architect\Enums;

enum VerificationDecision: string
{
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
