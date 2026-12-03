<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Database\Seeders\ArchitectProfileSeeder;
use App\Modules\Auth\Database\Seeders\AuthSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogDemoSeeder;
use App\Modules\Catalog\Database\Seeders\CategorySeeder;
use App\Modules\Catalog\Database\Seeders\LocationSeeder;
use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\DesignImage;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function seedCatalog(): void
    {
        $this->seed([
            AuthSeeder::class,
            ArchitectProfileSeeder::class,
            LocationSeeder::class,
            CategorySeeder::class,
            CatalogDemoSeeder::class,
        ]);
    }

    public function test_seeds_demo_catalog(): void
    {
        $this->seedCatalog();

        $profile = User::where('email', 'arsitek@temanarsitek.test')->firstOrFail()->architectProfile;

        $this->assertSame(4, ServicePackage::where('architect_id', $profile->id)->count());
        $designs = Design::where('architect_id', $profile->id)->get();
        $this->assertCount(6, $designs);
        $this->assertSame(4, $designs->where('status', DesignStatus::Published)->count());
        $this->assertSame(1, $designs->where('status', DesignStatus::Draft)->count());

        $hidden = $designs->firstWhere('status', DesignStatus::Hidden);
        $this->assertSame('Gambar memuat watermark situs lain.', $hidden->hidden_reason);
        $this->assertSame(config('teman_arsitek.admin.email'), $hidden->hider->email);

        foreach (Design::with('images')->get() as $design) {
            $this->assertGreaterThanOrEqual(2, $design->images->count(), $design->title);
            $this->assertSame('Tampak depan', $design->images->first()->caption);
            foreach ($design->images as $image) {
                Storage::disk('public')->assertExists($image->image_url);
            }
        }
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seedCatalog();
        $counts = [Design::count(), DesignImage::count(), ServicePackage::count()];
        $files = count(Storage::disk('public')->allFiles());

        $this->seed(CatalogDemoSeeder::class);

        $this->assertSame($counts, [Design::count(), DesignImage::count(), ServicePackage::count()]);
        $this->assertSame($files, count(Storage::disk('public')->allFiles()));
    }

    public function test_demo_data_is_searchable(): void
    {
        $this->seedCatalog();

        $this->get('/cari?category=tropis')
            ->assertOk()
            ->assertSee('Rumah Tropis Dua Lantai Dago')
            ->assertSee('Rumah Tropis Lembang');

        $this->get('/cari?q=Jatinangor')->assertOk()->assertDontSee('Rumah Minimalis Jatinangor');
    }
}
