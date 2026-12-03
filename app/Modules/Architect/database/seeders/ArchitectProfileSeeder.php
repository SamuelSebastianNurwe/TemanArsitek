<?php

namespace App\Modules\Architect\Database\Seeders;

use App\Modules\Architect\Enums\VerificationDecision;
use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Models\Location;
use App\Modules\Shared\Support\DemoPng;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Profil arsitek demo dengan status beragam. Hanya mengisi profil yang masih draf kosong,
 * sehingga isian manual (mis. akun yang didaftarkan sendiri) tidak pernah ditimpa.
 */
class ArchitectProfileSeeder extends Seeder
{
    private const COMPLETE = 'complete';

    private const PARTIAL = 'partial';

    private const EMPTY = 'empty';

    /**
     * Kota demo => [tipe, nama] lokasi acuan di tabel locations.
     *
     * @var array<string, array{0: LocationType, 1: string}>
     */
    private const DEMO_LOCATIONS = [
        'Bandung' => [LocationType::City, 'Bandung'],
        'Jatinangor' => [LocationType::Regency, 'Sumedang'],
        'Cianjur' => [LocationType::Regency, 'Cianjur'],
        'Bogor' => [LocationType::City, 'Bogor'],
        'Jakarta Selatan' => [LocationType::City, 'Jakarta Selatan'],
    ];

    /**
     * email => [status, kelengkapan, data profil, alasan penolakan]
     *
     * @var array<string, array{0: VerificationStatus, 1: string, 2: array<string, mixed>, 3?: string}>
     */
    private const DEMO_PROFILES = [
        'arsitek@temanarsitek.test' => [VerificationStatus::Verified, self::COMPLETE, [
            'specialization' => 'Rumah tinggal dan renovasi',
            'city' => 'Bandung',
            'experience_years' => 10,
            'phone' => '0812-3456-7890',
            'bio' => 'Akun arsitek standar tim untuk demo dan pengembangan modul lain. Berpengalaman merancang rumah tinggal, renovasi, dan interior.',
        ]],
        'arsitek1@temanarsitek.test' => [VerificationStatus::Verified, self::COMPLETE, [
            'specialization' => 'Rumah modern tropis',
            'city' => 'Bandung',
            'experience_years' => 8,
            'phone' => '0812-7777-1212',
            'bio' => 'Arsitek dengan pengalaman 8 tahun yang berfokus pada rumah modern tropis. Senang bekerja sama dengan klien sejak tahap konsep hingga gambar kerja.',
        ]],
        'arsitek2@temanarsitek.test' => [VerificationStatus::Pending, self::COMPLETE, [
            'specialization' => 'Rumah kos & hunian sewa',
            'city' => 'Jatinangor',
            'experience_years' => 7,
            'phone' => '0813-4545-6767',
            'bio' => 'Merancang rumah kos dan hunian sewa yang fungsional, hemat lahan, dan sesuai anggaran.',
        ]],
        'arsitek3@temanarsitek.test' => [VerificationStatus::Rejected, self::COMPLETE, [
            'specialization' => 'Interior minimalis',
            'city' => 'Cianjur',
            'experience_years' => 3,
            'phone' => '0857-1234-5678',
            'bio' => 'Arsitek muda yang menyukai desain interior minimalis.',
        ], 'Foto profil belum jelas dan pengalaman belum dijelaskan di bio.'],
        'arsitek4@temanarsitek.test' => [VerificationStatus::Draft, self::PARTIAL, [
            'specialization' => 'Renovasi rumah',
            'city' => 'Bogor',
        ]],
        'arsitek5@temanarsitek.test' => [VerificationStatus::Draft, self::EMPTY, []],
        'arsitek.nonaktif@temanarsitek.test' => [VerificationStatus::Verified, self::COMPLETE, [
            'specialization' => 'Bangunan komersial',
            'city' => 'Jakarta Selatan',
            'experience_years' => 12,
            'phone' => '0811-2222-3333',
            'bio' => 'Akun demo arsitek terverifikasi yang dinonaktifkan admin.',
        ]],
    ];

    public function run(): void
    {
        $admin = User::where('email', config('teman_arsitek.admin.email'))->first();

        foreach (self::DEMO_PROFILES as $email => $demo) {
            $user = User::where('email', $email)->first();

            if ($user === null) {
                continue;
            }

            DB::transaction(function () use ($user, $admin, $demo) {
                $profile = $user->architectProfile()->firstOrCreate([]);

                if ($this->isUntouchedDraft($profile)) {
                    $this->fill($profile, $admin, ...$demo);
                }

                $this->assignLocation($profile, $demo[2]['city'] ?? null);
            });
        }
    }

    private function assignLocation(ArchitectProfile $profile, ?string $demoCity): void
    {
        if ($demoCity === null || $profile->location_id !== null || ! isset(self::DEMO_LOCATIONS[$demoCity])) {
            return;
        }

        [$type, $name] = self::DEMO_LOCATIONS[$demoCity];
        $location = Location::where('type', $type->value)->where('name', $name)->first();

        if ($location !== null) {
            $profile->forceFill(['location_id' => $location->id, 'city' => $location->label()])->save();
        }
    }

    private function isUntouchedDraft(ArchitectProfile $profile): bool
    {
        return $profile->verification_status === VerificationStatus::Draft
            && $profile->verificationLogs()->doesntExist()
            && collect($profile->only(['bio', 'specialization', 'city', 'experience_years', 'phone', 'photo_url']))
                ->filter(fn ($value) => filled($value))
                ->isEmpty();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fill(ArchitectProfile $profile, ?User $admin, VerificationStatus $status, string $completeness, array $data, ?string $rejectionReason = null): void
    {
        if ($completeness === self::EMPTY) {
            return;
        }

        $profile->fill($data);

        if ($completeness === self::COMPLETE) {
            $profile->forceFill([
                'photo_url' => $this->storeDemoPhoto($profile->id),
                'verification_status' => $status,
                'submitted_at' => now()->subDays(2),
            ]);
        }

        $profile->save();

        $decision = match ($status) {
            VerificationStatus::Verified => VerificationDecision::Approved,
            VerificationStatus::Rejected => VerificationDecision::Rejected,
            default => null,
        };

        if ($decision !== null && $admin !== null) {
            $profile->verificationLogs()->make([
                'decision' => $decision,
                'reason' => $rejectionReason,
                'decided_at' => now()->subDay(),
            ])->forceFill(['admin_id' => $admin->id])->save();
        }
    }

    /**
     * Foto demo PNG gradasi hijau, dibuat tanpa ekstensi GD.
     */
    private function storeDemoPhoto(int $seed): string
    {
        $path = config('teman_arsitek.uploads.architect_photo_dir')."/demo-{$seed}.png";
        Storage::disk('public')->put($path, DemoPng::gradient(240, 240, $seed));

        return $path;
    }
}
