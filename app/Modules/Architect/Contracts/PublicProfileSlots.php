<?php

namespace App\Modules\Architect\Contracts;

use App\Modules\Architect\Models\ArchitectProfile;
use Closure;
use Illuminate\Database\Eloquent\Builder;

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

    /** Ringkasan rating pada kartu arsitek di daftar (Engagement). */
    public const KARTU_RATING = 'kartu-rating';

    public function register(string $slot, string $view): void;

    /**
     * Minta kolom/hitungan tambahan (withCount, withAvg, dst.) pada kueri kartu arsitek publik.
     *
     * @param  Closure(Builder<ArchitectProfile>): void  $callback
     */
    public function extendCardQuery(Closure $callback): void;

    /**
     * @return list<Closure(Builder<ArchitectProfile>): void> ekstensi kueri kartu, urut pendaftaran
     */
    public function cardQueryExtensions(): array;

    /**
     * Minta relasi ArchitectProfile ikut dimuat pada kartu dan halaman profil (hindari N+1 pada slot).
     */
    public function eagerLoad(string $relation): void;

    /**
     * @return list<string> relasi unik, urut pendaftaran
     */
    public function eagerLoads(): array;

    /**
     * @return list<string> nama view terdaftar untuk slot, urut pendaftaran
     */
    public function viewsFor(string $slot): array;
}
