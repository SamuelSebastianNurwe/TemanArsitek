<?php

namespace Tests\Feature\Search;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_designs_endpoint_filters_and_paginates(): void
    {
        config(['teman_arsitek.search.per_page' => 2]);
        $category = Category::query()->where('slug', 'minimalis')->firstOrFail();
        $profile = ArchitectProfile::factory()->verified()->create();
        Design::factory()->count(3)->create(['architect_id' => $profile->id, 'category_id' => $category->id, 'price_min' => 5_000_000, 'price_max' => 15_000_000]);
        Design::factory()->create(['architect_id' => $profile->id, 'price_min' => 90_000_000, 'price_max' => 99_000_000]);

        $this->getJson('/api/v1/search/designs?category=minimalis&max_price=20000000')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.starting_price_label', 'Mulai dari Rp 5.000.000')
            ->assertJsonPath('message', 'OK');
    }

    public function test_422_for_min_above_max(): void
    {
        $this->getJson('/api/v1/search/designs?min_price=30000000&max_price=10000000')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['min_price' => 'Harga minimum tidak boleh lebih besar dari harga maksimum.']);
    }

    public function test_422_for_unknown_sort(): void
    {
        $this->getJson('/api/v1/search/designs?sort=random')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sort' => 'Urutan tidak dikenal.']);
    }

    public function test_no_hidden_fields_leak(): void
    {
        Design::factory()->create(['architect_id' => ArchitectProfile::factory()->verified()]);
        Design::factory()->hidden()->create(['architect_id' => ArchitectProfile::factory()->verified()]);

        $response = $this->getJson('/api/v1/search/designs')->assertOk()->assertJsonPath('meta.total', 1);

        $this->assertEqualsCanonicalizing(
            ['id', 'title', 'category', 'price_min', 'price_max', 'starting_price_label', 'cover_url', 'location', 'architect', 'published_at'],
            array_keys($response->json('data.0')),
        );
        $this->assertStringNotContainsString('hidden_reason', $response->getContent());
    }

    public function test_architects_endpoint(): void
    {
        ArchitectProfile::factory()->verified()->count(2)->create();
        ArchitectProfile::factory()->create();

        $this->getJson('/api/v1/search/architects')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('message', 'OK')
            ->assertJsonMissingPath('data.0.phone');
    }
}
