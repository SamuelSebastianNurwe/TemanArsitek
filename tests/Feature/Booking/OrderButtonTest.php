<?php

namespace Tests\Feature\Booking;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderButtonTest extends TestCase
{
    use RefreshDatabase;

    private function profile(bool $withProject = true): ArchitectProfile
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        if ($withProject) {
            ServicePackage::factory()->create(['architect_id' => $profile->id]);
        }

        return $profile;
    }

    public function test_profile_shows_order_button_with_project_package(): void
    {
        $profile = $this->profile();

        $this->actingAs(User::factory()->client()->create())->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('Pesan Jasa Arsitek')
            ->assertSee(route('booking.client.create', $profile->id), false);
    }

    public function test_no_button_without_project_package(): void
    {
        $profile = $this->profile(false);
        ServicePackage::factory()->consultation()->create(['architect_id' => $profile->id]);
        ServicePackage::factory()->inactive()->create(['architect_id' => $profile->id]);

        $this->actingAs(User::factory()->client()->create())->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertDontSee('Pesan Jasa Arsitek');
    }

    public function test_guest_link_leads_to_login(): void
    {
        $profile = $this->profile();
        $url = route('booking.client.create', $profile->id);

        $this->get("/arsitek/{$profile->id}")->assertOk()->assertSee('Pesan Jasa Arsitek')->assertSee($url, false);
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_architect_sees_no_order_button(): void
    {
        $profile = $this->profile();

        $this->actingAs(User::factory()->architect()->create())->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertDontSee('Pesan Jasa Arsitek');
    }

    public function test_preview_button_disabled(): void
    {
        $profile = $this->profile();

        $this->actingAs($profile->user)->get(route('architect.public.preview'))
            ->assertOk()
            ->assertSee('Pesan Jasa Arsitek')
            ->assertDontSee(route('booking.client.create', $profile->id), false)
            ->assertSee('disabled', false);
    }

    public function test_design_detail_has_order_button_with_design_param(): void
    {
        $profile = $this->profile();
        $design = Design::factory()->create(['architect_id' => $profile->id]);
        $url = route('booking.client.create', ['architectProfile' => $profile->id, 'desain' => $design->id]);

        $this->actingAs(User::factory()->client()->create())->get(route('catalog.public.designs.show', $design))
            ->assertOk()
            ->assertSee('Pesan desain ini')
            ->assertSee(e($url), false);

        $this->actingAs($profile->user)->get(route('catalog.public.designs.show', $design))
            ->assertDontSee('Pesan desain ini');
    }

    public function test_profile_has_no_n_plus_one(): void
    {
        $profile = $this->profile();
        $client = User::factory()->client()->create();

        Model::preventLazyLoading();

        try {
            $this->actingAs($client)->get("/arsitek/{$profile->id}")->assertOk()->assertSee('Pesan Jasa Arsitek');
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
