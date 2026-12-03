<?php

namespace Tests\Feature\Architect;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProfileApiTest extends TestCase
{
    use RefreshDatabase;

    private function visibleWithPortfolios(): ArchitectProfile
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $admin = User::factory()->admin()->create();
        Portfolio::factory()->approved($admin)->withImages(2)->create(['architect_id' => $profile->id, 'title' => 'Karya Setuju']);
        Portfolio::factory()->pending()->create(['architect_id' => $profile->id, 'title' => 'Karya Tunda']);
        Portfolio::factory()->rejected(reviewer: $admin)->create(['architect_id' => $profile->id, 'title' => 'Karya Tolak']);

        return $profile;
    }

    public function test_index_public_without_token(): void
    {
        $profile = $this->visibleWithPortfolios();
        ArchitectProfile::factory()->pending()->create();

        $response = $this->getJson('/api/v1/architect/architects')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('message', 'OK')
            ->assertJsonPath('data.0.id', $profile->id)
            ->assertJsonPath('data.0.approved_portfolios_count', 1);

        $this->assertArrayNotHasKey('phone', $response->json('data.0'));
    }

    public function test_show_includes_only_approved_portfolios(): void
    {
        $profile = $this->visibleWithPortfolios();

        $response = $this->getJson("/api/v1/architect/architects/{$profile->id}")
            ->assertOk()
            ->assertJsonPath('data.name', $profile->user->name)
            ->assertJsonCount(1, 'data.portfolios')
            ->assertJsonPath('data.portfolios.0.title', 'Karya Setuju')
            ->assertJsonCount(2, 'data.portfolios.0.images')
            ->assertJsonMissingPath('data.phone');

        $this->assertCount(1, $response->json('data.building_types'));
    }

    public function test_show_404_for_non_visible(): void
    {
        $pending = ArchitectProfile::factory()->pending()->create();

        $this->getJson("/api/v1/architect/architects/{$pending->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_no_rejection_reason_leaks(): void
    {
        $profile = $this->visibleWithPortfolios();

        $this->getJson("/api/v1/architect/architects/{$profile->id}")
            ->assertJsonMissingPath('data.portfolios.0.rejection_reason')
            ->assertJsonMissingPath('data.portfolios.0.status')
            ->assertJsonMissingPath('data.portfolios.0.reviewed_at');
    }
}
