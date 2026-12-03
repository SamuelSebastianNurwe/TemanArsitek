<?php

namespace App\Modules\Architect\Contracts;

/**
 * Titik perluasan halaman publik arsitek. Modul lain mendaftarkan view Blade untuk sebuah slot
 * (mis. di boot() provider-nya); view menerima variabel $profile (ArchitectProfile).
 */
interface PublicProfileSlots
{
    /** Layanan dan rentang harga pada profil (Catalog). */
    public const LAYANAN_HARGA = 'layanan-harga';

    /** Ulasan dan peringkat pada profil (Engagement). */
    public const ULASAN = 'ulasan';

    /** Tombol aksi utama pada kartu ringkasan (Consultation / Booking). */
    public const PROFIL_AKSI = 'profil-aksi';

    /** Harga "Mulai dari" pada kartu arsitek di daftar. */
    public const KARTU_HARGA = 'kartu-harga';

    public function register(string $slot, string $view): void;

    /**
     * @return list<string> nama view terdaftar untuk slot, urut pendaftaran
     */
    public function viewsFor(string $slot): array;
}
