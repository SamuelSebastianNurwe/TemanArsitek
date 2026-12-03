<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\DesignImage;
use App\Modules\Catalog\Services\DesignService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class DesignServiceTest extends TestCase
{
    use RefreshDatabase;

    private DesignService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->service = app(DesignService::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(array $override = []): array
    {
        return array_merge([
            'category_id' => Category::factory()->create()->id,
            'title' => 'Rumah Tropis',
            'description' => 'Deskripsi rumah tropis.',
            'price_min' => 10_000_000,
            'price_max' => 20_000_000,
            'building_area' => 90,
            'land_area' => 120,
            'floors' => 2,
            'bedrooms' => 3,
            'bathrooms' => 2,
            'status' => DesignStatus::Draft,
        ], $override);
    }

    private function image(string $name = 'a.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 10, 'image/jpeg');
    }

    private function designWithFiles(int $count, array $attributes = [], ?ArchitectProfile $owner = null): Design
    {
        $design = Design::factory()->create(array_merge(
            ['architect_id' => $owner ?? ArchitectProfile::factory()->verified()],
            $attributes,
        ));
        for ($i = 0; $i < $count; $i++) {
            $path = $this->image("old{$i}.jpg")->store('design-images', 'public');
            DesignImage::factory()->create(['design_id' => $design->id, 'image_url' => $path, 'sort_order' => $i]);
        }

        return $design->load('images');
    }

    public function test_create_published_sets_published_at_and_stores_files(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();

        $design = $this->service->create(
            $owner,
            $this->data(['status' => DesignStatus::Published]),
            [$this->image('a.jpg'), $this->image('b.jpg')],
            ['Fasad'],
        );

        $this->assertSame(DesignStatus::Published, $design->status);
        $this->assertNotNull($design->published_at);
        $this->assertSame($owner->id, $design->architect_id);
        $this->assertCount(2, $design->images);
        $this->assertSame([0, 1], $design->images->pluck('sort_order')->all());
        $this->assertSame('Fasad', $design->images[0]->caption);
        $this->assertNull($design->images[1]->caption);
        foreach ($design->images as $image) {
            Storage::disk('public')->assertExists($image->image_url);
        }
    }

    public function test_create_draft_has_no_published_at(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();

        $design = $this->service->create($owner, $this->data(), [$this->image()]);

        $this->assertSame(DesignStatus::Draft, $design->status);
        $this->assertNull($design->published_at);
    }

    public function test_create_rejects_zero_and_too_many_images(): void
    {
        config(['teman_arsitek.catalog.max_design_images' => 2]);
        $owner = ArchitectProfile::factory()->verified()->create();

        try {
            $this->service->create($owner, $this->data(), []);
            $this->fail('ValidationException tidak dilempar.');
        } catch (ValidationException $e) {
            $this->assertSame('Desain harus memiliki minimal 1 foto.', $e->errors()['images'][0]);
        }

        try {
            $this->service->create($owner, $this->data(), [$this->image('1.jpg'), $this->image('2.jpg'), $this->image('3.jpg')]);
            $this->fail('ValidationException tidak dilempar.');
        } catch (ValidationException $e) {
            $this->assertSame('Maksimal 2 foto per desain.', $e->errors()['images'][0]);
        }

        $this->assertSame(0, Design::count());
        $this->assertSame([], Storage::disk('public')->allFiles('design-images'));
    }

    public function test_publishing_draft_sets_published_at(): void
    {
        $design = $this->designWithFiles(1, ['status' => DesignStatus::Draft, 'published_at' => null]);

        $updated = $this->service->update($design, $this->data(['status' => DesignStatus::Published]));

        $this->assertSame(DesignStatus::Published, $updated->status);
        $this->assertNotNull($updated->published_at);
    }

    public function test_hidden_design_stays_hidden_on_update(): void
    {
        $design = $this->designWithFiles(1);
        $design->forceFill([
            'status' => DesignStatus::Hidden,
            'hidden_reason' => 'Melanggar',
            'hidden_at' => now(),
        ])->save();

        $updated = $this->service->update($design, $this->data(['status' => DesignStatus::Published, 'title' => 'Judul Baru']));

        $this->assertSame(DesignStatus::Hidden, $updated->status);
        $this->assertSame('Judul Baru', $updated->title);
        $this->assertSame('Melanggar', $updated->hidden_reason);
    }

    public function test_update_adds_and_removes_images(): void
    {
        $design = $this->designWithFiles(2);
        $removed = $design->images[0];
        $kept = $design->images[1];

        $updated = $this->service->update($design, $this->data(), [$this->image('new.jpg')], ['Baru'], [$removed->id]);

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
        $design = $this->designWithFiles(1);
        $foreign = $this->designWithFiles(1)->images[0];

        $this->service->update($design, $this->data(), [], [], [$foreign->id]);

        $this->assertDatabaseHas('design_images', ['id' => $foreign->id]);
        Storage::disk('public')->assertExists($foreign->image_url);
    }

    public function test_update_cannot_remove_all_images(): void
    {
        $design = $this->designWithFiles(1);
        $image = $design->images[0];

        try {
            $this->service->update($design, $this->data(['title' => 'Ubah']), [], [], [$image->id]);
            $this->fail('ValidationException tidak dilempar.');
        } catch (ValidationException $e) {
            $this->assertSame('Desain harus memiliki minimal 1 foto.', $e->errors()['images'][0]);
        }

        $this->assertDatabaseHas('design_images', ['id' => $image->id]);
        Storage::disk('public')->assertExists($image->image_url);
        $this->assertNotSame('Ubah', $design->fresh()->title);
    }

    public function test_update_rejects_more_than_max_images(): void
    {
        config(['teman_arsitek.catalog.max_design_images' => 2]);
        $design = $this->designWithFiles(2);
        $before = Storage::disk('public')->allFiles('design-images');

        try {
            $this->service->update($design, $this->data(), [$this->image('x.jpg')]);
            $this->fail('ValidationException tidak dilempar.');
        } catch (ValidationException $e) {
            $this->assertSame('Maksimal 2 foto per desain.', $e->errors()['images'][0]);
        }

        $this->assertEqualsCanonicalizing($before, Storage::disk('public')->allFiles('design-images'));
    }

    public function test_failed_transaction_removes_new_files(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        Design::saving(fn () => throw new RuntimeException('gagal'));

        try {
            $this->service->create($owner, $this->data(), [$this->image()]);
            $this->fail('RuntimeException tidak dilempar.');
        } catch (RuntimeException $e) {
            $this->assertSame('gagal', $e->getMessage());
        }

        $this->assertSame([], Storage::disk('public')->allFiles('design-images'));
        $this->assertSame(0, Design::count());
    }

    public function test_failed_update_transaction_removes_new_files_and_keeps_old(): void
    {
        $design = $this->designWithFiles(1);
        $old = $design->images[0];
        Design::saving(fn () => throw new RuntimeException('gagal'));

        try {
            $this->service->update($design, $this->data(['title' => 'Ubah']), [$this->image('new.jpg')], [], [$old->id]);
            $this->fail('RuntimeException tidak dilempar.');
        } catch (RuntimeException $e) {
            $this->assertSame('gagal', $e->getMessage());
        }

        $this->assertSame([$old->image_url], Storage::disk('public')->allFiles('design-images'));
        $this->assertDatabaseHas('design_images', ['id' => $old->id]);
        $this->assertNotSame('Ubah', Design::find($design->id)->title);
    }

    public function test_delete_removes_rows_and_files(): void
    {
        $design = $this->designWithFiles(2);
        $paths = $design->images->pluck('image_url');

        $this->service->delete($design);

        $this->assertSame(0, Design::count());
        $this->assertSame(0, DesignImage::count());
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_paginate_and_count_for_owner_only_include_own(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $other = ArchitectProfile::factory()->verified()->create();
        Design::factory()->withImages(2)->create(['architect_id' => $owner->id]);
        Design::factory()->create(['architect_id' => $owner->id]);
        Design::factory()->draft()->create(['architect_id' => $owner->id]);
        Design::factory()->hidden()->create(['architect_id' => $owner->id]);
        Design::factory()->create(['architect_id' => $other->id]);

        $page = $this->service->paginateForOwner($owner, null);
        $this->assertSame(4, $page->total());
        $this->assertTrue($page->every(fn (Design $d) => $d->architect_id === $owner->id));
        $this->assertTrue($page->first()->relationLoaded('coverImage'));
        $this->assertTrue($page->first()->relationLoaded('category'));
        $this->assertNotNull($page->first()->images_count);
        $this->assertSame(2, $this->service->paginateForOwner($owner, DesignStatus::Published)->total());

        $this->assertSame(
            ['draft' => 1, 'published' => 2, 'hidden' => 1, 'all' => 4],
            $this->service->countForOwner($owner),
        );
    }
}
