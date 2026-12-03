<?php

namespace App\Modules\Architect\Services;

use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Models\Location;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ArchitectProfileService
{
    private const DISK = 'public';

    /**
     * Simpan profil milik arsitek. Profil verified yang diubah kembali ke pending.
     *
     * @param  array{name: string, bio?: ?string, specialization?: ?string, location_id?: ?int, experience_years?: ?int, phone?: ?string}  $data
     *
     * @throws ValidationException profil verified yang disimpan dalam keadaan tidak lengkap
     */
    public function update(ArchitectProfile $profile, array $data, ?UploadedFile $photo): ArchitectProfile
    {
        $oldPhoto = $profile->photo_url;
        $newPhoto = $this->storePhoto($photo);

        try {
            DB::transaction(function () use ($profile, $data, $newPhoto) {
                $profile->user->forceFill(['name' => $data['name']])->save();
                $profile->fill(collect($data)->except('name')->all());
                $this->syncCityLabel($profile, $data);

                if ($newPhoto !== null) {
                    $profile->forceFill(['photo_url' => $newPhoto]);
                }

                if ($profile->verification_status === VerificationStatus::Verified) {
                    $this->ensureComplete($profile);
                    $this->markPending($profile);
                }

                $profile->save();
            });
        } catch (Throwable $e) {
            $this->deletePhoto($newPhoto);
            $profile->refresh();
            throw $e;
        }

        if ($newPhoto !== null) {
            $this->deletePhoto($oldPhoto);
        }

        return $profile->refresh()->load('location');
    }

    /**
     * P-09: kolom city menyalin label lokasi yang dipilih (null jika lokasi dikosongkan).
     *
     * @param  array<string, mixed>  $data
     */
    private function syncCityLabel(ArchitectProfile $profile, array $data): void
    {
        if (array_key_exists('location_id', $data)) {
            $profile->city = $data['location_id'] === null ? null : Location::find($data['location_id'])?->label();
        }
    }

    /**
     * @throws ValidationException berkas gagal ditulis ke disk (store() mengembalikan false)
     */
    private function storePhoto(?UploadedFile $photo): ?string
    {
        if ($photo === null) {
            return null;
        }

        $path = $photo->store(config('teman_arsitek.uploads.architect_photo_dir'), self::DISK);

        if ($path === false) {
            throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Coba lagi.']);
        }

        return $path;
    }

    /**
     * @throws ValidationException status tidak bisa diajukan atau profil belum lengkap
     */
    public function submit(ArchitectProfile $profile): ArchitectProfile
    {
        if (! $profile->verification_status->canBeSubmitted()) {
            throw ValidationException::withMessages([
                'verification_status' => 'Profil sudah diajukan atau sudah terverifikasi.',
            ]);
        }

        $this->ensureComplete($profile);
        $this->markPending($profile);
        $profile->save();

        return $profile;
    }

    /**
     * @return array<string, string> nama field form => label, untuk kolom yang masih kosong
     */
    public function missingRequiredFields(ArchitectProfile $profile): array
    {
        $values = [
            'name' => $profile->user->name,
            'photo' => $profile->photo_url,
            'bio' => $profile->bio,
            'specialization' => $profile->specialization,
            'location_id' => $profile->location_id,
            'experience_years' => $profile->experience_years,
            'phone' => $profile->phone,
        ];

        return array_filter(
            ArchitectProfile::REQUIRED_FOR_SUBMISSION,
            fn (string $field) => $values[$field] === null || trim((string) $values[$field]) === '',
            ARRAY_FILTER_USE_KEY,
        );
    }

    private function ensureComplete(ArchitectProfile $profile): void
    {
        $missing = $this->missingRequiredFields($profile);

        if ($missing !== []) {
            throw ValidationException::withMessages(array_map(
                fn (string $label) => "{$label} wajib diisi sebelum mengajukan verifikasi.",
                $missing,
            ));
        }
    }

    private function markPending(ArchitectProfile $profile): void
    {
        $profile->forceFill([
            'verification_status' => VerificationStatus::Pending,
            'submitted_at' => now(),
        ]);
    }

    private function deletePhoto(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
