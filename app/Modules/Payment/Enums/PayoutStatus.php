<?php

namespace App\Modules\Payment\Enums;

enum PayoutStatus: string
{
    case Held = 'held';
    case Pending = 'pending';
    case Released = 'released';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Held => 'Ditahan',
            self::Pending => 'Siap disalurkan',
            self::Released => 'Disalurkan',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Held => 'neutral',
            self::Pending => 'warning',
            self::Released => 'success',
            self::Cancelled => 'danger',
        };
    }
}
