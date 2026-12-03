<?php

namespace Tests\Feature\Portfolio;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Enums\BuildingType;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Models\PortfolioImage;
use App\Modules\Portfolio\Services\PortfolioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class PortfolioServiceTest extends TestCase
{
    use RefreshDatabase;

    private PortfolioService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->service = app(PortfolioService::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(array $override = []): array
    {
        return array_merge([
            'title' => 'Rumah Tropis',
            'description' => 'Deskripsi rumah tropis.',
            'building_type' => BuildingType::cases()[0]->value,
            'year' => 2022,
            'location' => 'Bandung',
        ], $override);
    }

    private function image(string $name = 'a.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 10, 'image/jpeg');
    }

    /**
     * Portofolio dengan berkas nyata di disk fake.
     */
    private function portfolioWithFiles(int $count, ?ArchitectProfile $owner = null): Portfolio
    {
        $portfolio = Portfolio::factory()->create(['architect_id' => $owner ?? ArchitectProfile::factory()->verified()]);
        for ($i = 0; $i < $count; $i++) {
            $path = $this->image("old{$i}.jpg")->store('portfolio-images', 'public');
            PortfolioImage::factory()->create(['portfolio_id' => $portfolio->id, 'image_url' => $path, 'sort_order' => $i]);
        }

        return $portfolio->load('images');
    }

    public function test_create_stores_files_and_pending_status(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();

        $portfolio = $this->service->create($owner, $this->data(), [$this->image('a.jpg'), $this->image('b.jpg')], ['Fasad depan']);

        $this->assertSame(PortfolioStatus::Pending, $portfolio->status);
        $this->assertNotNull($portfolio->submitted_at);
        $this->assertSame($owner->id, $portfolio->architect_id);
        $this->assertCount(2, $portfolio->images);
        $this->assertSame([0, 1], $portfolio->images->pluck('sort_order')->all());
        $this->assertSame('Fasad depan', $portfolio->images[0]->caption);
        $this->assertNull($portfolio->images[1]->caption);
        foreach ($portfolio->images as $image) {
            Storage::disk('public')->assertExists($image->image_url);
        }
    }

    public function test_update_resets_approved_to_pending_and_clears_review(): void
    {
        $portfolio = $this->portfolioWithFiles(1);
        $portfolio->forceFill(['status' => PortfolioStatus::Approved, 'reviewed_at' => now(), 'reviewed_by' => User::factory()->admin()->create()->id])->save();

        $updated = $this->service->update($portfolio, $this->data(['title' => 'Baru']));

        $this->assertSame('Baru', $updated->title);
        $this->assertSame(PortfolioStatus::Pending, $updated->status);
        $this->assertNull($updated->rejection_reason);
        $this->assertNull($updated->reviewed_at);
        $this->assertNull($updated->reviewed_by);
    }

    public function test_update_rejected_clears_reason(): void
    {
        $portfolio = $this->portfolioWithFiles(1);
        $portfolio->forceFill([
            'status' => PortfolioStatus::Rejected,
            'rejection_reason' => 'Buram',
            'reviewed_at' => now(),
            'reviewed_by' => User::factory()->admin()->create()->id,
        ])->save();

        $updated = $this->service->update($portfolio, $this->data());

        $this->assertSame(PortfolioStatus::Pending, $updated->status);
        $this->assertNull($updated->rejection_reason);
    }

    public function test_update_adds_and_removes_images(): void
    {
        $portfolio = $this->portfolioWithFiles(2);
        $removed = $portfolio->images[0];
        $kept = $portfolio->images[1];

        $updated = $this->service->update($portfolio, $this->data(), [$this->image('new.jpg')], ['Baru'], [$removed->id]);

        $this->assertCount(2, $updated->images);
        Storage::disk('public')->assertMissing($removed->image_url);
        Storage::disk('public')->assertExists($kept->image_url);
        $new = $updated->images->last();
        Storage::disk('public')->assertExists($new->image_url);
        $this->assertGreaterThan($kept->sort_order, $new->sort_order);
        $this->assertSame('Baru', $new->caption);
    }

    public function test_update_ignores_foreign_image_ids(): void
    {
        $portfolio = $this->portfolioWithFiles(1);
        $other = $this->portfolioWithFiles(1);
        $foreign = $other->images[0];

        $this->service->update($portfolio, $this->data(), [], [], [$foreign->id]);

        $this->assertDatabaseHas('portfolio_images', ['id' => $foreign->id]);
        Storage::disk('public')->assertExists($foreign->image_url);
    }

    public function test_update_cannot_remove_all_images(): void
    {
        $portfolio = $this->portfolioWithFiles(1);
        $image = $portfolio->images[0];

        try {
            $this->service->update($portfolio, $this->data(['title' => 'Ubah']), [], [], [$image->id]);
            $this->fail('ValidationException tidak dilempar.');
        } catch (ValidationException $e) {
            $this->assertSame('Portofolio harus memiliki minimal 1 foto.', $e->errors()['images'][0]);
        }

        $this->assertDatabaseHas('portfolio_images', ['id' => $image->id]);
        Storage::disk('public')->assertExists($image->image_url);
        $this->assertNotSame('Ubah', $portfolio->fresh()->title);
        $this->assertSame(PortfolioStatus::Pending, $portfolio->fresh()->status);
    }

    public function test_update_rejects_more_than_max_images(): void
    {
        config(['teman_arsitek.portfolio.max_images' => 2]);
        $portfolio = $this->portfolioWithFiles(2);
        $before = Storage::disk('public')->allFiles('portfolio-images');

        try {
            $this->service->update($portfolio, $this->data(), [$this->image('x.jpg')]);
            $this->fail('ValidationException tidak dilempar.');
        } catch (ValidationException $e) {
            $this->assertSame('Maksimal 2 foto per portofolio.', $e->errors()['images'][0]);
        }

        $this->assertEqualsCanonicalizing($before, Storage::disk('public')->allFiles('portfolio-images'));
    }

    public function test_failed_transaction_removes_new_files(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        Portfolio::saving(fn () => throw new RuntimeException('gagal'));

        try {
            $this->service->create($owner, $this->data(), [$this->image()]);
            $this->fail('RuntimeException tidak dilempar.');
        } catch (RuntimeException $e) {
            $this->assertSame('gagal', $e->getMessage());
        }

        $this->assertSame([], Storage::disk('public')->allFiles('portfolio-images'));
        $this->assertSame(0, Portfolio::count());
    }

    public function test_create_rejects_zero_images(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();

        try {
            $this->service->create($owner, $this->data(), []);
            $this->fail('ValidationException tidak dilempar.');
        } catch (ValidationException $e) {
            $this->assertSame('Portofolio harus memiliki minimal 1 foto.', $e->errors()['images'][0]);
        }

        $this->assertSame(0, Portfolio::count());
    }

    public function test_create_rejects_more_than_max_images(): void
    {
        config(['teman_arsitek.portfolio.max_images' => 2]);
        $owner = ArchitectProfile::factory()->verified()->create();

        try {
            $this->service->create($owner, $this->data(), [$this->image('1.jpg'), $this->image('2.jpg'), $this->image('3.jpg')]);
            $this->fail('ValidationException tidak dilempar.');
        } catch (ValidationException $e) {
            $this->assertSame('Maksimal 2 foto per portofolio.', $e->errors()['images'][0]);
        }

        $this->assertSame(0, Portfolio::count());
        $this->assertSame([], Storage::disk('public')->allFiles('portfolio-images'));
    }

    public function test_failed_update_transaction_removes_new_files_and_keeps_old(): void
    {
        $portfolio = $this->portfolioWithFiles(1);
        $portfolio->forceFill(['status' => PortfolioStatus::Rejected, 'rejection_reason' => 'Buram'])->save();
        $old = $portfolio->images[0];
        Portfolio::saving(fn () => throw new RuntimeException('gagal'));

        try {
            $this->service->update($portfolio, $this->data(['title' => 'Ubah']), [$this->image('new.jpg')], [], [$old->id]);
            $this->fail('RuntimeException tidak dilempar.');
        } catch (RuntimeException $e) {
            $this->assertSame('gagal', $e->getMessage());
        }

        $this->assertSame([$old->image_url], Storage::disk('public')->allFiles('portfolio-images'));
        $this->assertDatabaseHas('portfolio_images', ['id' => $old->id]);
        $fresh = Portfolio::find($portfolio->id);
        $this->assertSame(PortfolioStatus::Rejected, $fresh->status);
        $this->assertNotSame('Ubah', $fresh->title);
    }

    public function test_delete_removes_rows_and_files(): void
    {
        $portfolio = $this->portfolioWithFiles(2);
        $paths = $portfolio->images->pluck('image_url');

        $this->service->delete($portfolio);

        $this->assertSame(0, Portfolio::count());
        $this->assertSame(0, PortfolioImage::count());
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_paginate_and_count_for_owner_only_include_own(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $other = ArchitectProfile::factory()->verified()->create();
        Portfolio::factory()->withImages(2)->create(['architect_id' => $owner->id]);
        Portfolio::factory()->approved()->create(['architect_id' => $owner->id]);
        Portfolio::factory()->approved()->create(['architect_id' => $owner->id]);
        Portfolio::factory()->rejected()->create(['architect_id' => $owner->id]);
        Portfolio::factory()->create(['architect_id' => $other->id]);

        $page = $this->service->paginateForOwner($owner, null);
        $this->assertSame(4, $page->total());
        $this->assertTrue($page->every(fn (Portfolio $p) => $p->architect_id === $owner->id));
        $this->assertTrue($page->first()->relationLoaded('coverImage'));
        $this->assertSame(2, $this->service->paginateForOwner($owner, PortfolioStatus::Approved)->total());

        $this->assertSame(
            ['pending' => 1, 'approved' => 2, 'rejected' => 1, 'all' => 4],
            $this->service->countForOwner($owner),
        );
    }
}
