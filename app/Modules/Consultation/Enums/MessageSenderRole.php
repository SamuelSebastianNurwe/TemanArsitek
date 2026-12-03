<?php

namespace App\Modules\Consultation\Enums;

enum MessageSenderRole: string
{
    case Client = 'client';
    case Architect = 'architect';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'Klien',
            self::Architect => 'Arsitek',
            self::System => 'Sistem Teman Arsitek',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Client => 'neutral',
            self::Architect => 'success',
            self::System => 'info',
        };
    }
}
