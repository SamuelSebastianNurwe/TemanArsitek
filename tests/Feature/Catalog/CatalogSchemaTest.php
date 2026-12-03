<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\DesignImage;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatalogSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('services', [
            'id', 'architect_id', 'type', 'name', 'description', 'price_min', 'price_max', 'is_active', 'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumns('designs', [
            'id', 'architect_id', 'category_id', 'title', 'description', 'price_min', 'price_max', 'building_area',
            'land_area', 'floors', 'bedrooms', 'bathrooms', 'status', 'published_at', 'hidden_reason', 'hidden_at',
            'hidden_by', 'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumns('design_images', [
            'id', 'design_id', 'image_url', 'caption', 'sort_order', 'created_at', 'updated_at',
        ]));
    }

    public function test_deleting_design_cascades_images(): void
    {
        $design = Design::factory()->withImages(2)->create();

        $design->delete();

        $this->assertSame(0, DesignImage::count());
    }

    public function test_deleting_architect_profile_cascades_designs_and_packages(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        Design::factory()->create(['architect_id' => $profile->id]);
        ServicePackage::factory()->create(['architect_id' => $profile->id]);

        $profile->delete();

        $this->assertSame(0, Design::count());
        $this->assertSame(0, ServicePackage::count());
    }

    public function test_category_in_use_cannot_be_deleted_at_db_level(): void
    {
        $design = Design::factory()->create();

        $this->expectException(QueryException::class);

        $design->category->delete();
    }

    public function test_category_designs_relation(): void
    {
        $category = Category::factory()->create();
        $design = Design::factory()->create(['category_id' => $category->id]);

        $this->assertTrue($category->designs->first()->is($design));
    }

    public function test_publicly_visible_requires_published_and_visible_architect(): void
    {
        $visible = Design::factory()->create();
        Design::factory()->draft()->create();
        Design::factory()->hidden()->create();
        $pending = ArchitectProfile::factory()->pending()->create();
        Design::factory()->create(['architect_id' => $pending->id]);
        $inactiveOwner = ArchitectProfile::factory()->verified()->create([
            'user_id' => User::factory()->state(['role' => UserRole::Architect])->inactive(),
        ]);
        $inactive = Design::factory()->create(['architect_id' => $inactiveOwner->id]);

        $this->assertSame([$visible->id], Design::publiclyVisible()->pluck('id')->all());
        $this->assertTrue($visible->isPubliclyVisible());
        $this->assertFalse($inactive->isPubliclyVisible());
    }

    public function test_cover_image_is_lowest_sort_order(): void
    {
        $design = Design::factory()->create();
        DesignImage::factory()->create(['design_id' => $design->id, 'image_url' => 'design-images/b.jpg', 'sort_order' => 2]);
        DesignImage::factory()->create(['design_id' => $design->id, 'image_url' => 'design-images/a.jpg', 'sort_order' => 1]);

        $this->assertSame('design-images/a.jpg', $design->fresh()->coverImage->image_url);
        $this->assertStringEndsWith('design-images/a.jpg', $design->fresh()->coverUrl());
        $this->assertSame(['design-images/a.jpg', 'design-images/b.jpg'], $design->images->pluck('image_url')->all());
    }

    public function test_architect_relations(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $older = Design::factory()->create(['architect_id' => $profile->id, 'published_at' => now()->subDays(2)]);
        $newer = Design::factory()->create(['architect_id' => $profile->id, 'published_at' => now()]);
        Design::factory()->draft()->create(['architect_id' => $profile->id]);
        $project = ServicePackage::factory()->create(['architect_id' => $profile->id]);
        $consultation = ServicePackage::factory()->consultation()->create(['architect_id' => $profile->id]);
        ServicePackage::factory()->inactive()->create(['architect_id' => $profile->id]);

        $this->assertSame([$newer->id, $older->id], $profile->publishedDesigns->pluck('id')->all());
        $this->assertCount(3, $profile->designs);
        $this->assertSame([$consultation->id, $project->id], $profile->activeServices->pluck('id')->all());
        $this->assertCount(3, $profile->servicePackages);
    }

    public function test_price_labels(): void
    {
        $consultation = ServicePackage::factory()->consultation(250_000)->make();
        $starting = ServicePackage::factory()->make(['price_min' => 5_000_000, 'price_max' => null]);
        $ranged = ServicePackage::factory()->range(5_000_000, 15_000_000)->make();
        $design = Design::factory()->make(['price_min' => 5_000_000, 'price_max' => 15_000_000]);

        $this->assertSame('Rp 250.000', $consultation->priceLabel());
        $this->assertSame('Mulai dari Rp 5.000.000', $starting->priceLabel());
        $this->assertSame('Rp 5.000.000 – Rp 15.000.000', $ranged->priceLabel());
        $this->assertSame('Rp 5.000.000 – Rp 15.000.000', $design->priceLabel());
        $this->assertSame('Mulai dari Rp 5.000.000', $design->startingPriceLabel());
    }
}
