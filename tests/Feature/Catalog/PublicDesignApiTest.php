<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicDesignApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_visible_design_without_moderation_fields(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $profile->user->update(['name' => 'Budi Santoso']);
        $design = Design::factory()->withImages(2)->create(['architect_id' => $profile->id, 'title' => 'Rumah Tropis']);

        $this->getJson("/api/v1/catalog/designs/{$design->id}")
            ->assertOk()
            ->assertJsonPath('message', 'OK')
            ->assertJsonPath('data.title', 'Rumah Tropis')
            ->assertJsonPath('data.architect.id', $profile->id)
            ->assertJsonPath('data.architect.name', 'Budi Santoso')
            ->assertJsonCount(2, 'data.images')
            ->assertJsonMissingPath('data.hidden_reason')
            ->assertJsonMissingPath('data.status');
    }

    public function test_show_404_for_hidden(): void
    {
        $design = Design::factory()->hidden()->create();
        $draft = Design::factory()->draft()->create();

        $this->getJson("/api/v1/catalog/designs/{$design->id}")
            ->assertNotFound()
            ->assertJson(['message' => 'Data tidak ditemukan.']);
        $this->getJson("/api/v1/catalog/designs/{$draft->id}")->assertNotFound();
    }

    public function test_packages_for_visible_architect_only_active(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        ServicePackage::factory()->create(['architect_id' => $profile->id, 'name' => 'Paket Aktif']);
        ServicePackage::factory()->inactive()->create(['architect_id' => $profile->id, 'name' => 'Paket Mati']);

        $this->getJson("/api/v1/catalog/architects/{$profile->id}/packages")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Paket Aktif')
            ->assertJsonPath('data.0.price_label', 'Mulai dari Rp 5.000.000');
    }

    public function test_packages_404_for_non_visible_architect(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();
        ServicePackage::factory()->create(['architect_id' => $profile->id]);

        $this->getJson("/api/v1/catalog/architects/{$profile->id}/packages")->assertNotFound();
    }
}
