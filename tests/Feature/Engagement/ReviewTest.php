<?php

namespace Tests\Feature\Engagement;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Engagement\Enums\ReviewStatus;
use App\Modules\Engagement\Models\Review;
use App\Modules\Engagement\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private const COMMENT = 'Arsitek sangat membantu dan komunikatif.';

    private function eligible(): Consultation
    {
        return Consultation::factory()->completed()->create();
    }

    private function url(Consultation|ArchitectProfile $target, string $suffix = ''): string
    {
        $id = $target instanceof Consultation ? $target->architect_id : $target->id;

        return "/arsitek/{$id}/ulasan{$suffix}";
    }

    public function test_service_save_twice_keeps_single_row(): void
    {
        $consultation = $this->eligible();
        $service = app(ReviewService::class);

        $service->save($consultation->client, $consultation->architectProfile, 4, self::COMMENT);
        $service->save($consultation->client, $consultation->architectProfile, 5, self::COMMENT);

        $this->assertSame(1, Review::query()->count());
        $this->assertSame(5, Review::query()->firstOrFail()->rating);
    }

    public function test_completed_chat_shows_review_link_to_architect_profile_id(): void
    {
        $consultation = $this->eligible();

        $this->actingAs($consultation->client)->get("/konsultasi/{$consultation->id}")
            ->assertOk()
            ->assertSee('Beri ulasan')
            ->assertSee($this->url($consultation, '/tulis'), false);
    }

    public function test_eligible_client_writes_review(): void
    {
        $consultation = $this->eligible();

        $this->actingAs($consultation->client)->get($this->url($consultation, '/tulis'))
            ->assertOk()
            ->assertSee('Ulasan untuk '.$consultation->architectProfile->user->name)
            ->assertSee('5 bintang');

        $this->actingAs($consultation->client)->put($this->url($consultation), ['rating' => 4, 'comment' => self::COMMENT])
            ->assertRedirect(route('architect.public.show', $consultation->architect_id))
            ->assertSessionHas('status', 'Ulasan disimpan. Terima kasih!');

        $review = Review::query()->sole();
        $this->assertSame($consultation->client_id, $review->client_id);
        $this->assertSame($consultation->architect_id, $review->architect_id);
        $this->assertSame(4, $review->rating);
        $this->assertSame(ReviewStatus::Published, $review->status);
    }

    public function test_second_save_updates_same_review_and_prefills_form(): void
    {
        $consultation = $this->eligible();
        $this->actingAs($consultation->client)->put($this->url($consultation), ['rating' => 3, 'comment' => self::COMMENT]);
        $this->actingAs($consultation->client)->put($this->url($consultation), ['rating' => 5, 'comment' => 'Setelah dipikir lagi, luar biasa.']);

        $this->assertSame(1, Review::query()->count());
        $this->assertSame(5, Review::query()->sole()->rating);

        $this->actingAs($consultation->client)->get($this->url($consultation, '/tulis'))
            ->assertOk()
            ->assertSee('Setelah dipikir lagi, luar biasa.');
    }

    public function test_ineligible_client_gets_403_with_message(): void
    {
        $client = User::factory()->client()->create();
        $architect = ArchitectProfile::factory()->verified()->create();
        $message = 'Ulasan hanya bisa diberikan setelah Anda menyelesaikan konsultasi berbayar atau pesanan dengan arsitek ini.';

        $this->actingAs($client)->get($this->url($architect, '/tulis'))->assertForbidden()->assertSee($message);
        $this->actingAs($client)->put($this->url($architect), ['rating' => 5, 'comment' => self::COMMENT])
            ->assertForbidden()->assertSee($message);
        $this->assertSame(0, Review::query()->count());
    }

    public function test_rating_out_of_range_and_short_comment_rejected(): void
    {
        $consultation = $this->eligible();
        $form = $this->actingAs($consultation->client)->from($this->url($consultation, '/tulis'));

        $form->put($this->url($consultation), ['rating' => 0, 'comment' => self::COMMENT])
            ->assertSessionHasErrors(['rating' => 'Pilih peringkat 1 sampai 5.']);
        $form->put($this->url($consultation), ['rating' => 6, 'comment' => self::COMMENT])
            ->assertSessionHasErrors(['rating' => 'Pilih peringkat 1 sampai 5.']);
        $form->put($this->url($consultation), ['rating' => 5, 'comment' => 'abc'])
            ->assertSessionHasErrors(['comment' => 'Ulasan minimal 10 karakter.']);
        $form->put($this->url($consultation), ['rating' => 5, 'comment' => str_repeat('a', 1001)])
            ->assertSessionHasErrors(['comment' => 'Ulasan maksimal 1000 karakter.']);
        $form->put($this->url($consultation), [])->assertSessionHasErrors(['rating', 'comment']);

        $this->assertSame(0, Review::query()->count());
    }

    public function test_editing_hidden_review_keeps_it_hidden(): void
    {
        $consultation = $this->eligible();
        Review::factory()->forClient($consultation->client)->forArchitect($consultation->architectProfile)
            ->hidden('Kata kasar.')->create();

        $this->actingAs($consultation->client)->get($this->url($consultation, '/tulis'))
            ->assertOk()
            ->assertSee('Ulasan Anda disembunyikan admin: Kata kasar. Perubahan tetap disimpan, tetapi ulasan tidak tampil.');

        $this->actingAs($consultation->client)->put($this->url($consultation), ['rating' => 2, 'comment' => 'Sudah saya perbaiki kalimatnya.'])
            ->assertRedirect();

        $review = Review::query()->sole();
        $this->assertSame(ReviewStatus::Hidden, $review->status);
        $this->assertSame('Kata kasar.', $review->hidden_reason);
        $this->assertSame(2, $review->rating);
    }

    public function test_non_visible_architect_404(): void
    {
        $consultation = $this->eligible();
        $consultation->architectProfile->user->forceFill(['status' => 'inactive'])->save();

        $this->actingAs($consultation->client)->get($this->url($consultation, '/tulis'))->assertNotFound();
        $this->actingAs($consultation->client)->put($this->url($consultation), ['rating' => 5, 'comment' => self::COMMENT])->assertNotFound();
        $this->actingAs($consultation->client)->get('/arsitek/999999/ulasan/tulis')->assertNotFound();
    }

    public function test_guest_redirected_architect_admin_403(): void
    {
        $consultation = $this->eligible();
        $url = $this->url($consultation, '/tulis');

        $this->get($url)->assertRedirect(route('login'));
        $this->put($this->url($consultation), [])->assertRedirect(route('login'));
        $this->actingAs($consultation->architectProfile->user)->get($url)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertForbidden();
    }
}
