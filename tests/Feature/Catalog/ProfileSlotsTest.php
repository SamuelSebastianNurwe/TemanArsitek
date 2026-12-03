<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileSlotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_shows_active_packages_and_published_designs(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        ServicePackage::factory()->consultation(250_000)->create(['architect_id' => $profile->id, 'name' => 'Konsultasi Cepat']);
        ServicePackage::factory()->inactive()->create(['architect_id' => $profile->id, 'name' => 'Paket Mati']);
        Design::factory()->create(['architect_id' => $profile->id, 'title' => 'Desain Terbit']);
        Design::factory()->draft()->create(['architect_id' => $profile->id, 'title' => 'Desain Draf']);
        Design::factory()->hidden()->create(['architect_id' => $profile->id, 'title' => 'Desain Sembunyi']);

        $this->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('Layanan dan Harga')
            ->assertSee('Konsultasi Cepat')
            ->assertSee('Rp 250.000')
            ->assertSee('Harga paket proyek adalah acuan')
            ->assertDontSee('Paket Mati')
            ->assertSee('Desain Rumah')
            ->assertSee('Desain Terbit')
            ->assertDontSee('Desain Draf')
            ->assertDontSee('Desain Sembunyi');
    }

    public function test_profile_without_packages_shows_empty_message(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('Arsitek ini belum menambahkan layanan.')
            ->assertDontSee('Desain Rumah');
    }

    public function test_architect_list_card_shows_starting_price(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        ServicePackage::factory()->consultation(250_000)->create(['architect_id' => $profile->id]);
        ServicePackage::factory()->create(['architect_id' => $profile->id, 'price_min' => 3_500_000]);
        ArchitectProfile::factory()->verified()->create();

        $this->get('/arsitek')->assertOk()->assertSee('Mulai dari Rp 250.000');
    }

    public function test_index_and_show_have_no_n_plus_one_with_catalog_slots(): void
    {
        $profiles = ArchitectProfile::factory()->verified()->count(3)->create();
        foreach ($profiles as $profile) {
            ServicePackage::factory()->count(2)->create(['architect_id' => $profile->id]);
            Design::factory()->withImages()->count(2)->create(['architect_id' => $profile->id]);
        }

        Model::preventLazyLoading();

        try {
            $this->get('/arsitek')->assertOk();
            $this->get("/arsitek/{$profiles->first()->id}")->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_preview_shows_own_published_designs(): void
    {
        $profile = ArchitectProfile::factory()->complete()->create();
        Design::factory()->create(['architect_id' => $profile->id, 'title' => 'Desain Terbit Saya']);
        Design::factory()->draft()->create(['architect_id' => $profile->id, 'title' => 'Draf Saya']);

        $this->actingAs($profile->user)
            ->get('/arsitek/halaman-publik')
            ->assertOk()
            ->assertSee('Desain Terbit Saya')
            ->assertDontSee('Draf Saya');
    }
}
