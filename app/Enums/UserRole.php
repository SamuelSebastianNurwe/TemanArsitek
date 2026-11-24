<?php

namespace App\Enums;

enum UserRole: string
{
    case Client = 'client';
    case Architect = 'architect';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'Klien',
            self::Architect => 'Arsitek',
            self::Admin => 'Admin',
        };
    }

    /**
     * Peran yang boleh dipilih saat registrasi (admin tidak termasuk).
     *
     * @return list<self>
     */
    public static function registrable(): array
    {
        return [self::Client, self::Architect];
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Client => 'home',
            self::Architect => 'architect.dashboard',
            self::Admin => 'admin.dashboard',
        };
    }
}
