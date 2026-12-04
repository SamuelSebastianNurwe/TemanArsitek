<?php

namespace Tests\Feature\Engagement;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Engagement\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewApiTest extends TestCase
{
    use RefreshDatabase;

    private function asUser(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    private function url(int $architectId): string
    {
        return "/api/v1/engagement/reviews/architects/{$architectId}";
    }

    public function test_put_creates_201_then_updates_200(): void
    {
        $consultation = Consultation::factory()->completed()->create();
        $client = $consultation->client->forceFill(['name' => 'Budi Santoso Wijaya']);
        $client->save();

        $this->asUser($client)->putJson($this->url($consultation->architect_id), ['rating' => 4, 'comment' => 'Sangat membantu proses desain.'])
            ->assertCreated()
            ->assertJsonPath('message', 'Ulasan disimpan.')
            ->assertJsonPath('data.rating', 4)
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.reviewer_name', 'Budi W.')
            ->assertJsonPath('data.hidden_reason', null)
            ->assertJsonMissingPath('data.client');

        $this->asUser($client)->putJson($this->url($consultation->architect_id), ['rating' => 2, 'comment' => 'Ternyata kurang sesuai harapan.'])
            ->assertOk()
            ->assertJsonPath('data.rating', 2);

        $this->assertSame(1, Review::query()->count());
    }

    public function test_403_ineligible(): void
    {
        $client = User::factory()->client()->create();
        $architect = ArchitectProfile::factory()->verified()->create();

        $this->asUser($client)->putJson($this->url($architect->id), ['rating' => 5, 'comment' => 'Ulasan tanpa konsultasi.'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Ulasan hanya bisa diberikan setelah Anda menyelesaikan konsultasi berbayar atau pesanan dengan arsitek ini.');
        $this->asUser(User::factory()->admin()->create())->putJson($this->url($architect->id), [])->assertForbidden();
    }

    public function test_422(): void
    {
        $consultation = Consultation::factory()->completed()->create();

        $this->asUser($consultation->client)->putJson($this->url($consultation->architect_id), ['rating' => 9, 'comment' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rating', 'comment']);
    }

    public function test_404_for_unknown_architect(): void
    {
        $this->asUser(User::factory()->client()->create())
            ->putJson($this->url(999999), ['rating' => 5, 'comment' => 'Ulasan untuk arsitek tak ada.'])
            ->assertNotFound();
    }

    public function test_401_without_token(): void
    {
        $this->putJson($this->url(1), ['rating' => 5, 'comment' => 'Ulasan tanpa token masuk.'])->assertUnauthorized();
    }
}
