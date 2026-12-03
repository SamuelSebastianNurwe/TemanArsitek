<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\DesignImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DesignApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/catalog/me/designs';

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
            'title' => 'Rumah Tropis Minimalis',
            'category_id' => Category::query()->value('id'),
            'description' => 'Desain dua lantai.',
            'price_min' => 'Rp 5.000.000',
            'price_max' => '15.000.000',
            'status' => 'published',
            'images' => [$this->jpg('a.jpg'), $this->jpg('b.jpg')],
            'captions' => ['Fasad', 'Dapur'],
        ], $override);
    }

    private function storedDesign(ArchitectProfile $owner, array $attributes = [], int $images = 1): Design
    {
        $design = Design::factory()->create(array_merge(['architect_id' => $owner->id], $attributes));
        foreach (range(1, $images) as $i) {
            $path = "design-images/lama-{$design->id}-{$i}.jpg";
            Storage::disk('public')->put($path, 'x');
            DesignImage::factory()->create(['design_id' => $design->id, 'image_url' => $path, 'sort_order' => $i]);
        }

        return $design;
    }

    public function test_index_lists_only_own_designs_with_status_filter(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $this->storedDesign($owner, ['status' => DesignStatus::Published]);
        $this->storedDesign($owner, ['status' => DesignStatus::Draft]);
        $this->storedDesign(ArchitectProfile::factory()->verified()->create());

        $this->asUser($owner->user)->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('message', 'OK')
            ->assertJsonStructure(['data' => [['id', 'title', 'price_label', 'status', 'status_label', 'images_count', 'cover_url', 'category']]]);

        $this->asUser($owner->user)->getJson(self::URL.'?status=draft')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.status', 'draft');

        $this->asUser($owner->user)->getJson(self::URL.'?status=xyz')->assertUnprocessable();
    }

    public function test_store_returns_201_with_images(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $response = $this->asUser($owner->user)->postJson(self::URL, $this->validData())
            ->assertCreated()
            ->assertJsonPath('message', 'Desain disimpan.')
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.price_min', 5_000_000)
            ->assertJsonPath('data.price_max', 15_000_000);

        $this->assertCount(2, $response->json('data.images'));
        $this->assertStringContainsString('/storage/design-images/', $response->json('data.images.0.url'));
        $this->assertSame($owner->id, Design::firstOrFail()->architect_id);
    }

    public function test_store_validation_422_in_indonesian(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->asUser($owner->user)
            ->postJson(self::URL, $this->validData(['price_min' => '20.000.000', 'price_max' => '10.000.000']))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Data yang diberikan tidak valid.')
            ->assertJsonValidationErrors(['price_max' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.']);

        $this->assertSame(0, Design::count());
    }

    public function test_show_returns_own_design_with_images(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $design = $this->storedDesign($owner, [], 2);

        $this->asUser($owner->user)->getJson(self::URL.'/'.$design->id)
            ->assertOk()
            ->assertJsonPath('data.id', $design->id)
            ->assertJsonCount(2, 'data.images');
    }

    public function test_update_via_post_method_put_multipart(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $design = $this->storedDesign($owner);

        $this->asUser($owner->user)
            ->post(self::URL.'/'.$design->id, $this->validData(['images' => [], 'title' => 'Judul Baru', '_method' => 'PUT']), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('message', 'Desain diperbarui.')
            ->assertJsonPath('data.title', 'Judul Baru');

        $this->assertSame('Judul Baru', $design->fresh()->title);
    }

    public function test_destroy_removes_files(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $design = $this->storedDesign($owner);
        $path = $design->images()->firstOrFail()->image_url;

        $this->asUser($owner->user)->deleteJson(self::URL.'/'.$design->id)
            ->assertOk()
            ->assertExactJson(['message' => 'Desain dihapus.']);

        $this->assertModelMissing($design);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_401_without_token(): void
    {
        $this->getJson(self::URL)->assertUnauthorized()->assertJsonPath('message', 'Anda belum masuk.');
        $this->postJson(self::URL, [])->assertUnauthorized();
    }

    public function test_403_for_other_architect_client_and_admin(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $other = ArchitectProfile::factory()->verified()->create();
        $design = $this->storedDesign($owner);
        $url = self::URL.'/'.$design->id;

        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $user) {
            $this->asUser($user)->getJson(self::URL)->assertForbidden();
            $this->asUser($user)->postJson(self::URL, $this->validData())->assertForbidden();
        }

        $this->asUser($other->user)->getJson($url)->assertForbidden();
        $this->asUser($other->user)
            ->post($url, $this->validData(['_method' => 'PUT']), ['Accept' => 'application/json'])
            ->assertForbidden();
        $this->asUser($other->user)->deleteJson($url)->assertForbidden();

        $this->assertModelExists($design);
        $this->assertSame($design->title, $design->fresh()->title);
        Storage::disk('public')->assertExists($design->images()->firstOrFail()->image_url);
    }

    public function test_list_has_no_n_plus_one(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        foreach (range(1, 3) as $ignored) {
            $this->storedDesign($owner, [], 2);
        }

        Model::preventLazyLoading();

        try {
            $this->asUser($owner->user)->getJson(self::URL)->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
