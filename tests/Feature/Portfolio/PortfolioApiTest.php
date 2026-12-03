<?php

namespace Tests\Feature\Portfolio;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Models\PortfolioImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/portfolio/portfolios';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function jpg(string $name = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 10, 'image/jpeg');
    }

    private function asUser(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function validData(array $override = []): array
    {
        return array_merge([
            'title' => 'Rumah Tropis Antapani',
            'building_type' => 'residential',
            'year' => 2025,
            'location' => 'Antapani, Bandung',
            'images' => [$this->jpg('a.jpg'), $this->jpg('b.jpg')],
        ], $override);
    }

    private function storedPortfolio(ArchitectProfile $owner): Portfolio
    {
        $portfolio = Portfolio::factory()->approved()->create(['architect_id' => $owner->id]);
        $path = 'portfolio-images/lama.jpg';
        Storage::disk('public')->put($path, 'x');
        PortfolioImage::factory()->create(['portfolio_id' => $portfolio->id, 'image_url' => $path, 'sort_order' => 1]);

        return $portfolio;
    }

    public function test_index_returns_own_paginated_with_filter(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        Portfolio::factory()->pending()->create(['architect_id' => $owner->id]);
        Portfolio::factory()->approved()->create(['architect_id' => $owner->id]);
        Portfolio::factory()->pending()->create();

        $this->asUser($owner->user)->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('message', 'OK')
            ->assertJsonStructure(['data' => [['id', 'title', 'status', 'status_label', 'images_count', 'cover_url']]]);

        $this->asUser($owner->user)->getJson(self::URL.'?status=approved')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.status', 'approved');
    }

    public function test_store_multipart_returns_201(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $response = $this->asUser($owner->user)->postJson(self::URL, $this->validData())
            ->assertCreated()
            ->assertJsonPath('message', 'Portofolio disimpan dan menunggu tinjauan admin.')
            ->assertJsonPath('data.status', 'pending');

        $this->assertCount(2, $response->json('data.images'));
        $this->assertStringContainsString('/storage/portfolio-images/', $response->json('data.images.0.url'));
    }

    public function test_store_validation_returns_422_in_indonesian(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->asUser($owner->user)->postJson(self::URL, $this->validData(['images' => []]))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Data yang diberikan tidak valid.')
            ->assertJsonPath('errors.images.0', 'Pilih minimal satu foto karya.');
    }

    public function test_show_returns_own_portfolio_with_images(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $portfolio = $this->storedPortfolio($owner);

        $this->asUser($owner->user)->getJson(self::URL.'/'.$portfolio->id)
            ->assertOk()
            ->assertJsonPath('data.id', $portfolio->id)
            ->assertJsonCount(1, 'data.images');
    }

    public function test_update_via_post_method_override(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $portfolio = $this->storedPortfolio($owner);

        $this->asUser($owner->user)
            ->post(self::URL.'/'.$portfolio->id, $this->validData(['images' => [], 'title' => 'Judul Baru', '_method' => 'PUT']), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('message', 'Portofolio diperbarui dan dikirim untuk ditinjau ulang.')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.title', 'Judul Baru');

        $this->assertSame(PortfolioStatus::Pending, $portfolio->fresh()->status);
    }

    public function test_destroy_returns_message(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $portfolio = $this->storedPortfolio($owner);

        $this->asUser($owner->user)->deleteJson(self::URL.'/'.$portfolio->id)
            ->assertOk()
            ->assertExactJson(['message' => 'Portofolio dihapus.']);

        $this->assertModelMissing($portfolio);
        Storage::disk('public')->assertMissing('portfolio-images/lama.jpg');
    }

    public function test_post_too_large_returns_413_json(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();
        $token = app(AuthService::class)->issueApiToken($owner->user);

        $this->call('POST', self::URL, [], [], [], [
            'CONTENT_LENGTH' => 1024 ** 4,
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ])
            ->assertStatus(413)
            ->assertJson(['message' => 'Ukuran total berkas terlalu besar. Kurangi jumlah atau ukuran foto.']);
    }

    public function test_requires_token_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized()->assertJsonPath('message', 'Anda belum masuk.');
        $this->postJson(self::URL, [])->assertUnauthorized();
    }

    public function test_client_and_admin_get_403(): void
    {
        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $user) {
            $this->asUser($user)->getJson(self::URL)->assertForbidden();
            $this->asUser($user)->postJson(self::URL, $this->validData())->assertForbidden();
        }
    }

    public function test_other_architect_gets_403_on_show_update_destroy(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $other = ArchitectProfile::factory()->verified()->create();
        $portfolio = $this->storedPortfolio($owner);
        $url = self::URL.'/'.$portfolio->id;

        $this->asUser($other->user)->getJson($url)->assertForbidden();
        $this->asUser($other->user)
            ->post($url, $this->validData(['_method' => 'PUT']), ['Accept' => 'application/json'])
            ->assertForbidden();
        $this->asUser($other->user)->deleteJson($url)->assertForbidden();

        $this->assertModelExists($portfolio);
        Storage::disk('public')->assertExists('portfolio-images/lama.jpg');
    }
}
