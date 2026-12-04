<?php

namespace Tests\Feature\Engagement;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Engagement\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicReviewApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_published_reviews_with_summary(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create();
        Review::factory()->forArchitect($architect)->rated(5)->create();
        Review::factory()->forArchitect($architect)->rated(4)->create();
        Review::factory()->forArchitect($architect)->rated(1)->hidden()->create();

        $this->getJson("/api/v1/engagement/architects/{$architect->id}/reviews")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.summary.count', 2)
            ->assertJsonPath('meta.summary.average', 4.5)
            ->assertJsonPath('meta.summary.distribution.5', 1)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonMissingPath('data.0.hidden_reason')
            ->assertJsonMissingPath('data.0.client_id');
    }

    public function test_404_for_non_visible_architect(): void
    {
        $pending = ArchitectProfile::factory()->create();

        $this->getJson("/api/v1/engagement/architects/{$pending->id}/reviews")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
        $this->getJson('/api/v1/engagement/architects/999999/reviews')->assertNotFound();
    }

    public function test_search_architects_api_has_rating_fields(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create();
        Review::factory()->forArchitect($architect)->rated(5)->create();
        Review::factory()->forArchitect($architect)->rated(4)->create();

        $this->getJson('/api/v1/search/architects')
            ->assertOk()
            ->assertJsonPath('data.0.rating_average', 4.5)
            ->assertJsonPath('data.0.rating_count', 2);
        $this->getJson('/api/v1/architect/architects')
            ->assertOk()
            ->assertJsonPath('data.0.rating_count', 2);
    }
}
