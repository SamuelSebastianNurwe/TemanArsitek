<?php

namespace App\Modules\Shared\Enums;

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

    /**
     * Penjelasan singkat pada kartu pilihan peran di halaman daftar.
     */
    public function registrationHint(): string
    {
        return match ($this) {
            self::Client => 'Saya mencari arsitek untuk proyek saya',
            self::Architect => 'Saya ingin menampilkan profil & karya',
            self::Admin => '',
        };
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
