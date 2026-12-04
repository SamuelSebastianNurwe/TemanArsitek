<?php

namespace Tests\Feature\Engagement;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Engagement\Models\Review;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function review(ArchitectProfile $architect, int $rating, ?string $name = null): Review
    {
        $client = User::factory()->client()->create($name ? ['name' => $name] : []);

        return Review::factory()->forArchitect($architect)->forClient($client)->rated($rating)->create();
    }

    public function test_profile_shows_summary_distribution_and_latest_reviews(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create();
        $this->review($architect, 5, 'Budi Santoso');
        $this->review($architect, 4);

        $this->get("/arsitek/{$architect->id}")
            ->assertOk()
            ->assertSee('Ulasan dan Peringkat')
            ->assertSee('4,5 dari 5')
            ->assertSee('2 ulasan')
            ->assertSee('Budi S.')
            ->assertDontSee('Budi Santoso')
            ->assertSee('5 bintang: 1 ulasan', false)
            ->assertSee('3 bintang: 0 ulasan', false);
    }

    public function test_profile_without_reviews_keeps_section_with_empty_message(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create();

        $this->get("/arsitek/{$architect->id}")
            ->assertOk()
            ->assertSee('Ulasan dan Peringkat')
            ->assertSee('Belum ada ulasan untuk arsitek ini.');
    }

    public function test_hidden_review_excluded_from_average_and_list(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create();
        $this->review($architect, 5);
        Review::factory()->forArchitect($architect)->rated(1)->hidden()->create(['comment' => 'Komentar tersembunyi rahasia.']);

        $this->get("/arsitek/{$architect->id}")
            ->assertOk()
            ->assertSee('5,0 dari 5')
            ->assertSee('1 ulasan')
            ->assertDontSee('Komentar tersembunyi rahasia.');

        $this->get('/arsitek')->assertOk()->assertSee('5,0 (1)');
    }

    public function test_profile_limit_and_see_all_link(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create();
        foreach (range(1, 4) as $i) {
            Review::factory()->forArchitect($architect)->create(['comment' => "Komentar ulasan nomor {$i} lengkap."]);
        }

        $response = $this->get("/arsitek/{$architect->id}")->assertOk()->assertSee('Lihat semua ulasan');
        $response->assertSee('nomor 4')->assertSee('nomor 3')->assertSee('nomor 2')->assertDontSee('nomor 1 ');
        $response->assertSee(route('engagement.reviews.index', $architect->id), false);
    }

    public function test_architect_card_shows_rating_on_index_and_search(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create();
        $this->review($architect, 5);
        $this->review($architect, 4);

        $this->get('/arsitek')->assertOk()->assertSee('4,5 (2)');
        $this->get('/cari?type=architects')->assertOk()->assertSee('4,5 (2)');
    }

    public function test_card_without_reviews_shows_placeholder(): void
    {
        ArchitectProfile::factory()->verified()->create();

        $this->get('/arsitek')->assertOk()->assertSee('Belum ada ulasan');
    }

    public function test_write_button_only_for_eligible_client(): void
    {
        $consultation = Consultation::factory()->completed()->create();
        $architect = $consultation->architectProfile;
        $stranger = User::factory()->client()->create();

        $this->get("/arsitek/{$architect->id}")->assertDontSee('Tulis ulasan');
        $this->actingAs($stranger)->get("/arsitek/{$architect->id}")->assertDontSee('Tulis ulasan');
        $this->actingAs($consultation->client)->get("/arsitek/{$architect->id}")->assertSee('Tulis ulasan')->assertDontSee('Ubah ulasan Anda');

        Review::factory()->forArchitect($architect)->forClient($consultation->client)->create();
        $this->actingAs($consultation->client)->get("/arsitek/{$architect->id}")->assertSee('Ubah ulasan Anda');
    }

    public function test_public_reviews_page_paginates_and_404_for_non_visible_architect(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create();
        Review::factory()->count(12)->forArchitect($architect)->create();
        $pending = ArchitectProfile::factory()->create();

        $this->get("/arsitek/{$architect->id}/ulasan")
            ->assertOk()
            ->assertSee('Ulasan untuk')
            ->assertSee('12 ulasan')
            ->assertSee('Berikutnya');
        $this->get("/arsitek/{$architect->id}/ulasan?page=2")->assertOk();
        $this->get("/arsitek/{$pending->id}/ulasan")->assertNotFound();
        $this->get('/arsitek/999999/ulasan')->assertNotFound();
    }

    public function test_index_profile_and_search_have_no_n_plus_one(): void
    {
        $architects = ArchitectProfile::factory()->count(3)->verified()->create();
        foreach ($architects as $architect) {
            $this->review($architect, 5);
        }

        Model::preventLazyLoading();

        try {
            $this->get('/arsitek')->assertOk();
            $this->get('/cari?type=architects')->assertOk();
            $this->get("/arsitek/{$architects[0]->id}")->assertOk();
            $this->get("/arsitek/{$architects[0]->id}/ulasan")->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
