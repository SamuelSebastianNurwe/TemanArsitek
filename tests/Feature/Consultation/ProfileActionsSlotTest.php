<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileActionsSlotTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT_ONLY_NOTE = 'Fitur ini untuk akun klien.';

    private function profile(bool $withPackage = true, int $price = 250_000): ArchitectProfile
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        if ($withPackage) {
            ServicePackage::factory()->consultation($price)->create(['architect_id' => $profile->id]);
        }

        return $profile;
    }

    private function consultUrl(ArchitectProfile $profile): string
    {
        return route('consultation.client.create', $profile->id);
    }

    private function quickUrl(ArchitectProfile $profile): string
    {
        return route('consultation.quick.create', ['arsitek' => $profile->id]);
    }

    public function test_client_sees_consult_and_quick_buttons_with_price(): void
    {
        $profile = $this->profile();
        $cheaper = ServicePackage::factory()->consultation(150_000)->create(['architect_id' => $profile->id]);
        $inactive = ServicePackage::factory()->consultation(50_000)->inactive()->create(['architect_id' => $profile->id]);

        $this->actingAs(User::factory()->client()->create())->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('Ajukan Konsultasi')
            ->assertSee('mulai Rp 150.000')
            ->assertDontSee('Rp 50.000')
            ->assertSee('Tanya Singkat (gratis)')
            ->assertSee($this->consultUrl($profile), false)
            ->assertSee(e($this->quickUrl($profile)), false)
            ->assertDontSee('Segera hadir');

        $this->assertNotNull($cheaper->id);
        $this->assertNotNull($inactive->id);
    }

    public function test_without_consultation_package_only_quick_button(): void
    {
        $profile = $this->profile(false);

        $this->actingAs(User::factory()->client()->create())->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertDontSee('Ajukan Konsultasi')
            ->assertDontSee($this->consultUrl($profile), false)
            ->assertSee('Tanya Singkat (gratis)')
            ->assertSee(e($this->quickUrl($profile)), false);
    }

    public function test_guest_link_leads_to_login_and_back(): void
    {
        $profile = $this->profile();

        $this->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('Ajukan Konsultasi')
            ->assertSee($this->consultUrl($profile), false);

        $this->get($this->consultUrl($profile))->assertRedirect(route('login'));

        User::factory()->client()->create(['email' => 'klien.slot@email.test']);
        $this->post('/login', ['email' => 'klien.slot@email.test', 'password' => 'password'])
            ->assertRedirect($this->consultUrl($profile));
    }

    public function test_architect_and_admin_see_client_only_note(): void
    {
        $profile = $this->profile();

        foreach ([User::factory()->architect()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get("/arsitek/{$profile->id}")
                ->assertOk()
                ->assertSee(self::CLIENT_ONLY_NOTE)
                ->assertDontSee($this->consultUrl($profile), false)
                ->assertDontSee('Tanya Singkat (gratis)');
        }
    }

    public function test_preview_buttons_disabled(): void
    {
        $profile = $this->profile();

        $this->actingAs($profile->user)->get('/arsitek/halaman-publik')
            ->assertOk()
            ->assertSee('Ajukan Konsultasi')
            ->assertSee('Tanya Singkat (gratis)')
            ->assertSee('disabled', false)
            ->assertDontSee($this->consultUrl($profile), false)
            ->assertDontSee(self::CLIENT_ONLY_NOTE);
    }

    public function test_profile_has_no_n_plus_one(): void
    {
        $profile = $this->profile();
        $client = User::factory()->client()->create();

        Model::preventLazyLoading();

        try {
            $this->actingAs($client)->get("/arsitek/{$profile->id}")->assertOk()->assertSee('Ajukan Konsultasi');
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
