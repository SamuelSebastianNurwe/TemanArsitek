<?php

namespace Tests\Feature\Architect;

use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Models\VerificationLog;
use App\Modules\Architect\Services\ArchitectProfileService;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/architect/profile';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /** Gambar palsu tanpa ekstensi GD; validasi mimes membaca tipe MIME berkas. */
    private function fakeImage(string $name, int $kilobytes = 100): UploadedFile
    {
        $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'][pathinfo($name, PATHINFO_EXTENSION)];

        return UploadedFile::fake()->create($name, $kilobytes, $mime);
    }

    private function tokenFor(User $user): string
    {
        return app(AuthService::class)->issueApiToken($user);
    }

    private function asOwner(ArchitectProfile $profile): static
    {
        return $this->withToken($this->tokenFor($profile->user));
    }

    /** Kirim multipart seperti Postman: POST + _method=PUT. */
    private function putProfile(ArchitectProfile $profile, array $data)
    {
        return $this->asOwner($profile)->post(self::URL, $data + ['_method' => 'PUT'], ['Accept' => 'application/json']);
    }

    private function locationId(string $type, string $name): int
    {
        return Location::where('type', $type)->where('name', $name)->value('id');
    }

    private function completeData(array $override = []): array
    {
        return array_merge([
            'name' => 'Galih Ramadhan',
            'bio' => 'Arsitek rumah kos.',
            'specialization' => 'Rumah kos',
            'location_id' => $this->locationId(LocationType::Regency->value, 'Sumedang'),
            'experience_years' => 7,
            'phone' => '0813-4545-6767',
        ], $override);
    }

    private function storedPhotoProfile(string $factoryState): ArchitectProfile
    {
        $path = $this->fakeImage('lama.jpg')->store('architect-photos', 'public');
        $profile = ArchitectProfile::factory()->{$factoryState}()->create();
        $profile->forceFill(['photo_url' => $path])->save();

        return $profile;
    }

    public function test_architect_sees_own_profile(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->asOwner($profile)->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.id', $profile->id)
            ->assertJsonPath('data.verification_status', 'draft')
            ->assertJsonPath('data.verification_status_label', 'Draf')
            ->assertJsonPath('data.user.email', $profile->user->email)
            ->assertJsonFragment(['Foto profil']);
    }

    public function test_saving_partial_draft_keeps_draft(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->putProfile($profile, ['name' => 'Nama Baru', 'location_id' => $this->locationId(LocationType::City->value, 'Bandung')])
            ->assertOk()
            ->assertJsonPath('message', 'Profil berhasil disimpan.')
            ->assertJsonPath('data.verification_status', 'draft');

        $this->assertSame('Kota Bandung', $profile->fresh()->city);
        $this->assertSame('Nama Baru', $profile->user->fresh()->name);
    }

    public function test_validation_errors_are_indonesian(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->putProfile($profile, ['name' => 'A', 'experience_years' => -1])
            ->assertStatus(422)->assertJsonValidationErrors('experience_years');
        $this->putProfile($profile, ['name' => 'A', 'experience_years' => 61])
            ->assertStatus(422)->assertJsonValidationErrors('experience_years');
        $this->putProfile($profile, ['name' => 'A', 'phone' => 'abc12345'])
            ->assertStatus(422)
            ->assertJsonPath('errors.phone.0', 'Nomor telepon hanya boleh berisi angka, spasi, +, dan -.');
        $this->putProfile($profile, ['name' => 'A', 'bio' => str_repeat('a', 2001)])
            ->assertStatus(422)->assertJsonPath('errors.bio.0', 'Bio maksimal 2000 karakter.');
        $this->putProfile($profile, ['name' => ''])
            ->assertStatus(422)->assertJsonPath('errors.name.0', 'Nama lengkap wajib diisi.');
    }

    public function test_photo_jpg_is_stored_and_path_saved(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $response = $this->putProfile($profile, ['name' => 'A', 'photo' => $this->fakeImage('foto.jpg')])
            ->assertOk();

        $path = $profile->fresh()->photo_url;
        $this->assertStringStartsWith('architect-photos/', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame(Storage::disk('public')->url($path), $response->json('data.photo_url'));
    }

    public function test_failed_photo_write_keeps_old_photo(): void
    {
        $profile = $this->storedPhotoProfile('draft');
        $oldPath = $profile->photo_url;
        $unwritable = new class(tempnam(sys_get_temp_dir(), 'ta'), 'x.jpg', 'image/jpeg', null, true) extends UploadedFile
        {
            public function store($path = '', $options = []): string|false
            {
                return false;
            }
        };

        try {
            app(ArchitectProfileService::class)->update($profile->load('user'), ['name' => 'A'], $unwritable);
            $this->fail('Seharusnya melempar exception.');
        } catch (ValidationException $e) {
            $this->assertSame(['Foto gagal disimpan. Coba lagi.'], $e->errors()['photo']);
        }

        $this->assertSame($oldPath, $profile->fresh()->photo_url);
        Storage::disk('public')->assertExists($oldPath);
    }

    public function test_multipart_upload_via_post_with_method_override(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->asOwner($profile)
            ->post(self::URL, ['_method' => 'PUT', 'name' => 'Lewat Postman', 'photo' => $this->fakeImage('foto.png')], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Lewat Postman');

        Storage::disk('public')->assertExists($profile->fresh()->photo_url);
    }

    public function test_photo_wrong_type_or_too_big_rejected(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        foreach ([
            UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'),
            $this->fakeImage('anim.gif'),
        ] as $file) {
            $this->putProfile($profile, ['name' => 'A', 'photo' => $file])
                ->assertStatus(422)->assertJsonPath('errors.photo.0', 'Foto harus berformat JPG atau PNG.');
        }

        $this->putProfile($profile, ['name' => 'A', 'photo' => $this->fakeImage('besar.jpg', 5121)])
            ->assertStatus(422)->assertJsonPath('errors.photo.0', 'Ukuran foto maksimal 5 MB.');

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertNull($profile->fresh()->photo_url);
    }

    public function test_replacing_photo_deletes_old_file(): void
    {
        $profile = $this->storedPhotoProfile('draft');
        $oldPath = $profile->photo_url;

        $this->putProfile($profile, ['name' => 'A', 'photo' => $this->fakeImage('baru.png')])->assertOk();

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($profile->fresh()->photo_url);
    }

    public function test_saving_pending_profile_is_forbidden(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->putProfile($profile, ['name' => 'A'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Profil sedang ditinjau admin dan belum bisa diubah.');
    }

    public function test_saving_verified_profile_returns_to_pending(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->putProfile($profile, $this->completeData(['location_id' => $this->locationId(LocationType::Regency->value, 'Cianjur')]))
            ->assertOk()
            ->assertJsonPath('data.verification_status', 'pending');

        $fresh = $profile->fresh();
        $this->assertSame(VerificationStatus::Pending, $fresh->verification_status);
        $this->assertTrue($fresh->submitted_at->isToday());
    }

    public function test_saving_verified_profile_with_missing_field_keeps_old_photo(): void
    {
        $profile = $this->storedPhotoProfile('verified');
        $oldPath = $profile->photo_url;

        $this->putProfile($profile, $this->completeData(['bio' => '', 'photo' => $this->fakeImage('baru.jpg')]))
            ->assertStatus(422)
            ->assertJsonPath('errors.bio.0', 'Bio wajib diisi sebelum mengajukan verifikasi.');

        $this->assertSame([$oldPath], Storage::disk('public')->allFiles());
        $fresh = $profile->fresh();
        $this->assertSame($oldPath, $fresh->photo_url);
        $this->assertSame(VerificationStatus::Verified, $fresh->verification_status);
        $this->assertNotNull($fresh->bio);
    }

    public function test_saving_rejected_profile_stays_rejected(): void
    {
        $profile = ArchitectProfile::factory()->rejected()->create();

        $this->putProfile($profile, $this->completeData())->assertOk()->assertJsonPath('data.verification_status', 'rejected');
    }

    public function test_submit_complete_draft_becomes_pending(): void
    {
        $profile = ArchitectProfile::factory()->complete()->create();

        $this->asOwner($profile)->postJson(self::URL.'/submit')
            ->assertOk()
            ->assertJsonPath('message', 'Profil berhasil diajukan. Admin akan meninjaunya.')
            ->assertJsonPath('data.verification_status', 'pending');

        $this->assertNotNull($profile->fresh()->submitted_at);
    }

    public function test_submit_incomplete_lists_missing_fields(): void
    {
        $profile = ArchitectProfile::factory()->complete()->create(['photo_url' => null, 'location_id' => null]);

        $this->asOwner($profile)->postJson(self::URL.'/submit')
            ->assertStatus(422)
            ->assertJsonPath('errors.photo.0', 'Foto profil wajib diisi sebelum mengajukan verifikasi.')
            ->assertJsonPath('errors.location_id.0', 'Kota/kabupaten domisili wajib diisi sebelum mengajukan verifikasi.');

        $this->assertSame(VerificationStatus::Draft, $profile->fresh()->verification_status);
    }

    public function test_submit_when_pending_or_verified_is_rejected(): void
    {
        foreach (['pending', 'verified'] as $state) {
            $profile = ArchitectProfile::factory()->{$state}()->create();

            $this->asOwner($profile)->postJson(self::URL.'/submit')
                ->assertStatus(422)
                ->assertJsonPath('errors.verification_status.0', 'Profil sudah diajukan atau sudah terverifikasi.');
        }
    }

    public function test_forbidden_fields_in_body_are_ignored(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();
        $other = ArchitectProfile::factory()->draft()->create();

        $this->putProfile($profile, [
            'name' => 'A',
            'verification_status' => 'verified',
            'user_id' => $other->user_id,
            'submitted_at' => '2020-01-01',
            'photo_url' => 'architect-photos/curian.jpg',
        ])->assertOk();

        $fresh = $profile->fresh();
        $this->assertSame(VerificationStatus::Draft, $fresh->verification_status);
        $this->assertSame($profile->user_id, $fresh->user_id);
        $this->assertNull($fresh->submitted_at);
        $this->assertNull($fresh->photo_url);
        $this->assertSame($other->user->name, $other->user->fresh()->name);
    }

    public function test_shows_latest_rejection_reason(): void
    {
        $profile = ArchitectProfile::factory()->rejected()->create();
        VerificationLog::factory()->for($profile, 'architectProfile')->rejected('Alasan lama')->create(['decided_at' => now()->subDay()]);
        VerificationLog::factory()->for($profile, 'architectProfile')->rejected('Alasan terbaru')->create();

        $this->asOwner($profile)->getJson(self::URL)->assertJsonPath('data.latest_rejection_reason', 'Alasan terbaru');
    }

    public function test_rbac(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->putJson(self::URL, ['name' => 'A'])->assertUnauthorized();
        $this->postJson(self::URL.'/submit')->assertUnauthorized();

        foreach ([User::factory()->client()->create(), User::factory()->admin()->create()] as $user) {
            $token = $this->tokenFor($user);
            $this->withToken($token)->getJson(self::URL)->assertForbidden();
            $this->withToken($token)->putJson(self::URL, ['name' => 'A'])->assertForbidden();
            $this->withToken($token)->postJson(self::URL.'/submit')->assertForbidden();
        }
    }

    public function test_response_has_no_secrets(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $content = $this->asOwner($profile)->getJson(self::URL)->assertOk()->getContent();

        $this->assertStringNotContainsString('password', $content);
        $this->assertStringNotContainsString('api_token', $content);
    }

    public function test_update_accepts_location_id(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->putProfile($profile, $this->completeData(['location_id' => $this->locationId(LocationType::City->value, 'Bandung')]))
            ->assertOk()
            ->assertJsonPath('data.location.label', 'Kota Bandung')
            ->assertJsonPath('data.city', 'Kota Bandung');
    }
}
