<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\DesignImage;
use App\Modules\Catalog\Models\Location;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicDesignWebTest extends TestCase
{
    use RefreshDatabase;

    private function visibleArchitect(string $name = 'Budi Santoso'): ArchitectProfile
    {
        $profile = ArchitectProfile::factory()->verified()->create([
            'location_id' => Location::query()->where('type', LocationType::City)->where('name', 'Bandung')->value('id'),
        ]);
        $profile->user->update(['name' => $name]);

        return $profile;
    }

    private function design(ArchitectProfile $profile, array $attributes = []): Design
    {
        return Design::factory()->create(array_merge(['architect_id' => $profile->id], $attributes));
    }

    public function test_shows_visible_design_with_gallery_price_and_architect(): void
    {
        $profile = $this->visibleArchitect();
        $design = $this->design($profile, ['title' => 'Rumah Tropis Asri', 'price_min' => 5_000_000, 'price_max' => 15_000_000]);
        DesignImage::factory()->create(['design_id' => $design->id, 'caption' => 'Fasad depan', 'sort_order' => 0]);

        $this->get("/desain/{$design->id}")
            ->assertOk()
            ->assertSee('Rumah Tropis Asri')
            ->assertSee('Fasad depan')
            ->assertSee('Rp 5.000.000 – Rp 15.000.000', false)
            ->assertSee('Harga bersifat indikatif')
            ->assertSee('Budi Santoso')
            ->assertSee('Kota Bandung')
            ->assertSee(route('architect.public.show', $profile->id), false);
    }

    public function test_hides_empty_spec_rows(): void
    {
        $design = $this->design($this->visibleArchitect(), ['floors' => 2]);

        $this->get("/desain/{$design->id}")
            ->assertOk()
            ->assertSee('Jumlah lantai')
            ->assertDontSee('Luas tanah')
            ->assertDontSee('Kamar mandi');
    }

    public function test_hides_spec_section_when_all_null(): void
    {
        $design = $this->design($this->visibleArchitect());

        $this->get("/desain/{$design->id}")->assertOk()->assertDontSee('Spesifikasi');
    }

    public function test_other_designs_limited_to_config(): void
    {
        config(['teman_arsitek.catalog.other_designs_limit' => 2]);
        $profile = $this->visibleArchitect();
        $design = $this->design($profile);
        foreach (['Lain Satu', 'Lain Dua', 'Lain Tiga'] as $i => $title) {
            $this->design($profile, ['title' => $title, 'published_at' => now()->subDays($i + 1)]);
        }
        Design::factory()->draft()->create(['architect_id' => $profile->id, 'title' => 'Lain Draf']);

        $this->get("/desain/{$design->id}")
            ->assertOk()
            ->assertSee('Desain lain dari Budi Santoso')
            ->assertSee('Lain Satu')
            ->assertSee('Lain Dua')
            ->assertDontSee('Lain Tiga')
            ->assertDontSee('Lain Draf');
    }

    public function test_404_for_draft_hidden_and_non_visible_architect(): void
    {
        $profile = $this->visibleArchitect();
        $drafted = Design::factory()->draft()->create(['architect_id' => $profile->id]);
        $hidden = Design::factory()->hidden()->create(['architect_id' => $profile->id]);
        $pending = Design::factory()->create(['architect_id' => ArchitectProfile::factory()->pending()]);
        $deactivated = $this->design($this->visibleArchitect());
        $deactivated->architectProfile->user->forceFill(['status' => UserStatus::Inactive])->save();

        foreach ([$drafted, $hidden, $pending, $deactivated] as $design) {
            $this->get("/desain/{$design->id}")->assertNotFound();
        }
        $this->get('/desain/999999')->assertNotFound();
    }

    public function test_guest_can_view(): void
    {
        $design = $this->design($this->visibleArchitect());

        $this->assertGuest();
        $this->get("/desain/{$design->id}")->assertOk();
    }

    public function test_no_n_plus_one(): void
    {
        $profile = $this->visibleArchitect();
        $design = $this->design($profile);
        DesignImage::factory()->count(2)->create(['design_id' => $design->id]);
        Design::factory()->count(3)->withImages(2)->create(['architect_id' => $profile->id]);

        Model::preventLazyLoading();

        try {
            $this->get("/desain/{$design->id}")->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
