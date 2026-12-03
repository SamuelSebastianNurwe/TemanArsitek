<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Portfolio\Models\Portfolio;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederIdempotentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return [
            'designs' => Design::count(),
            'packages' => ServicePackage::count(),
            'locations' => Location::count(),
            'categories' => Category::count(),
            'portfolios' => Portfolio::count(),
        ];
    }

    public function test_running_database_seeder_twice_keeps_counts(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);
        $first = $this->counts();
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($first, $this->counts());
        $this->assertSame(11, $first['designs']);
        $this->assertSame(6, $first['packages']);
        $this->assertSame(42, $first['locations']);
        $this->assertSame(7, $first['categories']);
        $this->assertGreaterThan(0, $first['portfolios']);
    }
}
