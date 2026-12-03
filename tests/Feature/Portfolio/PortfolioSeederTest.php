<?php

namespace Tests\Feature\Portfolio;

use App\Modules\Architect\Database\Seeders\ArchitectProfileSeeder;
use App\Modules\Auth\Database\Seeders\AuthSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Database\Seeders\PortfolioSeeder;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Models\PortfolioImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([AuthSeeder::class, ArchitectProfileSeeder::class, PortfolioSeeder::class]);
    }

    private function profileId(string $email): int
    {
        return User::where('email', $email)->firstOrFail()->architectProfile->id;
    }

    public function test_seeds_demo_portfolios_for_standard_architect(): void
    {
        $portfolios = Portfolio::with('images')->where('architect_id', $this->profileId('arsitek@temanarsitek.test'))->get();

        $this->assertCount(3, $portfolios->where('status', PortfolioStatus::Approved));
        $this->assertCount(1, $portfolios->where('status', PortfolioStatus::Pending));
        $rejected = $portfolios->where('status', PortfolioStatus::Rejected);
        $this->assertCount(1, $rejected);
        $this->assertStringContainsString('Foto kurang jelas', $rejected->first()->rejection_reason);

        foreach ($portfolios as $portfolio) {
            $this->assertGreaterThanOrEqual(2, $portfolio->images->count(), $portfolio->title);
            foreach ($portfolio->images as $image) {
                Storage::disk('public')->assertExists($image->image_url);
            }
        }
    }

    public function test_seeds_second_and_pending_architects(): void
    {
        $this->assertSame(2, Portfolio::where('architect_id', $this->profileId('arsitek1@temanarsitek.test'))->approved()->count());
        $pending = Portfolio::where('architect_id', $this->profileId('arsitek2@temanarsitek.test'))->get();
        $this->assertCount(1, $pending);
        $this->assertSame(PortfolioStatus::Pending, $pending->first()->status);
    }

    public function test_seeder_is_idempotent(): void
    {
        $portfolios = Portfolio::count();
        $images = PortfolioImage::count();
        $files = count(Storage::disk('public')->allFiles());

        $this->seed(PortfolioSeeder::class);

        $this->assertSame($portfolios, Portfolio::count());
        $this->assertSame($images, PortfolioImage::count());
        $this->assertSame($files, count(Storage::disk('public')->allFiles()));
    }

    public function test_standard_architect_is_publicly_visible_with_portfolios(): void
    {
        $id = $this->profileId('arsitek@temanarsitek.test');

        $this->get("/arsitek/{$id}")
            ->assertOk()
            ->assertSee('Rumah Tropis Antapani')
            ->assertDontSee('Rumah Dua Lantai Cicaheum');
    }
}
