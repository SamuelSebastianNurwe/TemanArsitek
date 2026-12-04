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
}
