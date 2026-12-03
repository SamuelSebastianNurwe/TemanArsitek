<?php

namespace App\Modules\Architect\Database\Seeders;

use App\Modules\Architect\Enums\VerificationDecision;
use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use Illuminate\Database\Seeder;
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

            $profile = $user->architectProfile()->firstOrCreate([]);

            if ($this->isUntouchedDraft($profile)) {
                $this->fill($profile, $admin, ...$demo);
            }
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
        Storage::disk('public')->put($path, $this->gradientPng(240, 240, $seed));

        return $path;
    }

    private function gradientPng(int $width, int $height, int $seed): string
    {
        $hueShift = ($seed * 37) % 60;
        $rows = '';
        for ($y = 0; $y < $height; $y++) {
            $t = $y / ($height - 1);
            $channel = fn (float $value) => chr(max(0, min(255, (int) $value)));
            $pixel = $channel(220 - 120 * $t).$channel(240 - 60 * $t + $hueShift / 3).$channel(195 - 100 * $t + $hueShift);
            $rows .= "\0".str_repeat($pixel, $width);
        }

        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', gzcompress($rows))
            .$chunk('IEND', '');
    }
}
