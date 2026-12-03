<?php

namespace Tests\Feature\Architect;

use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Models\VerificationLog;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function bandungId(): int
    {
        return Location::where('type', LocationType::City->value)->where('name', 'Bandung')->value('id');
    }

    private function completeData(array $override = []): array
    {
        return array_merge([
            'name' => 'Dimas Ardiansyah',
            'bio' => 'Arsitek rumah tropis.',
            'specialization' => 'Rumah modern tropis',
            'location_id' => $this->bandungId(),
            'experience_years' => 5,
            'phone' => '0812-7777-1212',
        ], $override);
    }

    public function test_dashboard_redirects_to_profile(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($profile->user)->get('/arsitek/dasbor')->assertRedirect('/arsitek/profil');
    }

    public function test_login_lands_architect_on_profile(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->followingRedirects()
            ->post('/login', ['email' => $profile->user->email, 'password' => 'password'])
            ->assertOk()
            ->assertSee('Profil Saya');
    }

    public function test_draft_profile_page_shows_info_and_buttons(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($profile->user)->get('/arsitek/profil')
            ->assertOk()
            ->assertSee('style/panel.css', false)
            ->assertSee('Profil Saya')
            ->assertSee('Data ini yang dilihat calon klien di halaman profilmu.')
            ->assertSee('Draf')
            ->assertSee('Simpan perubahan')
            ->assertSee('name="intent" value="submit"', false)
            ->assertSee('Langkah verifikasi')
            ->assertSee('Foto profil')
            ->assertSee('autocomplete="tel"', false)
            ->assertSee(route('architect.public.preview'))
            ->assertDontSee('Segera hadir')
            ->assertDontSee('Nama studio');
    }

    public function test_architect_menu_lists_catalog_pages(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($profile->user)->get('/arsitek/profil')
            ->assertOk()
            ->assertSee(route('catalog.designs.index'))
            ->assertSee('Desain Saya');
    }

    public function test_pending_profile_is_read_only(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->actingAs($profile->user)->get('/arsitek/profil')
            ->assertOk()
            ->assertSee('Profil sedang ditinjau admin')
            ->assertSee('disabled', false)
            ->assertDontSee('Simpan perubahan')
            ->assertDontSee('name="intent" value="submit"', false);
    }

    public function test_verified_profile_shows_review_warning(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($profile->user)->get('/arsitek/profil')
            ->assertSee('Terverifikasi')
            ->assertSee('Menyimpan perubahan akan mengirim profil untuk ditinjau ulang dan menyembunyikannya dari publik sampai disetujui.')
            ->assertDontSee('name="intent" value="submit"', false);
    }

    public function test_rejected_profile_shows_reason(): void
    {
        $profile = ArchitectProfile::factory()->rejected()->create();
        VerificationLog::factory()->for($profile, 'architectProfile')->rejected('Foto profil buram.')->create();

        $this->actingAs($profile->user)->get('/arsitek/profil')
            ->assertSee('Ditolak')
            ->assertSee('Foto profil buram.')
            ->assertSee('name="intent" value="submit"', false);
    }

    public function test_update_via_web_saves_photo(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();
        $photo = UploadedFile::fake()->create('foto.png', 50, 'image/png');

        $this->actingAs($profile->user)
            ->put('/arsitek/profil', $this->completeData(['photo' => $photo]))
            ->assertRedirect('/arsitek/profil')
            ->assertSessionHas('status', 'Profil berhasil disimpan.');

        $fresh = $profile->fresh();
        $this->assertSame('Kota Bandung', $fresh->city);
        Storage::disk('public')->assertExists($fresh->photo_url);
        $this->assertSame(VerificationStatus::Draft, $fresh->verification_status);
    }

    public function test_save_and_submit_with_intent(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($profile->user)
            ->put('/arsitek/profil', $this->completeData([
                'photo' => UploadedFile::fake()->create('foto.jpg', 50, 'image/jpeg'),
                'intent' => 'submit',
            ]))
            ->assertRedirect('/arsitek/profil')
            ->assertSessionHas('status', 'Profil berhasil diajukan. Admin akan meninjaunya.');

        $this->assertSame(VerificationStatus::Pending, $profile->fresh()->verification_status);
    }

    public function test_submit_route_submits_saved_profile(): void
    {
        $profile = ArchitectProfile::factory()->complete()->create();

        $this->actingAs($profile->user)->post('/arsitek/profil/ajukan')->assertRedirect('/arsitek/profil');

        $this->assertSame(VerificationStatus::Pending, $profile->fresh()->verification_status);
    }

    public function test_submit_incomplete_saves_draft_and_shows_field_errors(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($profile->user)
            ->from('/arsitek/profil')
            ->put('/arsitek/profil', ['name' => 'Dimas', 'location_id' => $this->bandungId(), 'intent' => 'submit'])
            ->assertRedirect('/arsitek/profil')
            ->assertSessionHasErrors(['photo' => 'Foto profil wajib diisi sebelum mengajukan verifikasi.']);

        $fresh = $profile->fresh();
        $this->assertSame($this->bandungId(), $fresh->location_id);
        $this->assertSame(VerificationStatus::Draft, $fresh->verification_status);
    }

    public function test_submit_intent_on_incomplete_form_saves_and_explains(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($profile->user)
            ->from('/arsitek/profil')
            ->put('/arsitek/profil', $this->completeData(['name' => 'Nama Baru', 'intent' => 'submit']))
            ->assertRedirect('/arsitek/profil')
            ->assertSessionHas('status', 'Perubahan disimpan, tetapi profil belum bisa diajukan. Lengkapi kolom yang ditandai.')
            ->assertSessionHasErrors('photo');

        $this->assertSame('Nama Baru', $profile->user->fresh()->name);
        $this->assertSame(VerificationStatus::Draft, $profile->fresh()->verification_status);
    }

    public function test_validation_error_returns_to_form(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($profile->user)
            ->from('/arsitek/profil')
            ->put('/arsitek/profil', ['name' => 'Dimas', 'phone' => 'abcdefgh'])
            ->assertRedirect('/arsitek/profil')
            ->assertSessionHasErrors('phone');
    }

    public function test_update_while_pending_is_forbidden(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->actingAs($profile->user)->put('/arsitek/profil', $this->completeData())->assertForbidden();
    }

    public function test_guest_and_wrong_roles(): void
    {
        $this->get('/arsitek/profil')->assertRedirect(route('login'));

        foreach ([User::factory()->client()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get('/arsitek/profil')->assertForbidden();
            $this->actingAs($user)->put('/arsitek/profil', $this->completeData())->assertForbidden();
            $this->actingAs($user)->get('/arsitek/dasbor')->assertForbidden();
        }
    }

    public function test_update_saves_location_and_copies_label_to_city(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($profile->user)
            ->put('/arsitek/profil', $this->completeData())
            ->assertRedirect('/arsitek/profil');

        $fresh = $profile->fresh();
        $this->assertSame($this->bandungId(), $fresh->location_id);
        $this->assertSame('Kota Bandung', $fresh->city);
    }

    public function test_unknown_location_is_rejected(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($profile->user)
            ->from('/arsitek/profil')
            ->put('/arsitek/profil', $this->completeData(['location_id' => 999999]))
            ->assertSessionHasErrors(['location_id' => 'Pilih kota/kabupaten dari daftar.']);
    }

    public function test_submit_requires_location(): void
    {
        $profile = ArchitectProfile::factory()->complete()->create(['location_id' => null]);

        $this->actingAs($profile->user)
            ->from('/arsitek/profil')
            ->post('/arsitek/profil/ajukan')
            ->assertSessionHasErrors(['location_id' => 'Kota/kabupaten domisili wajib diisi sebelum mengajukan verifikasi.']);
    }

    public function test_form_shows_location_select_grouped_by_province(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($profile->user)->get('/arsitek/profil')
            ->assertOk()
            ->assertSee('<optgroup label="Jawa Barat">', false)
            ->assertSee('Pilih kota/kabupaten')
            ->assertSee('Kota Bandung');
    }
}
