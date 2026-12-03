<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Contracts\CatalogFilterOptions;
use App\Modules\Catalog\Database\Seeders\CategorySeeder;
use App\Modules\Catalog\Database\Seeders\LocationSeeder;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferenceDataTest extends TestCase
{
    use RefreshDatabase;

    private const LOCATION_COUNT = 42;

    private const CATEGORY_COUNT = 7;

    private const WEST_JAVA_COUNT = 27;

    public function test_reference_data_is_inserted_by_migration(): void
    {
        $this->assertSame(self::LOCATION_COUNT, Location::count());
        $this->assertTrue(Location::where(['type' => 'kota', 'name' => 'Bandung'])->exists());
        $this->assertTrue(Location::where(['type' => 'kabupaten', 'name' => 'Bandung'])->exists());
        $this->assertSame(self::CATEGORY_COUNT, Category::count());
        $slugs = Category::pluck('slug')->all();
        $this->assertContains('minimalis', $slugs);
        $this->assertContains('tropis', $slugs);
        $this->assertContains('industrial', $slugs);
    }

    public function test_seeders_are_idempotent(): void
    {
        (new LocationSeeder)->run();
        (new CategorySeeder)->run();

        $this->assertSame(self::LOCATION_COUNT, Location::count());
        $this->assertSame(self::CATEGORY_COUNT, Category::count());
    }

    public function test_reference_migration_down_removes_only_seeded_rows(): void
    {
        Location::factory()->create();
        $migration = require base_path('app/Modules/Catalog/database/migrations/2026_12_03_300002_insert_reference_locations_and_categories.php');

        $migration->down();

        $this->assertSame(1, Location::count());
        $this->assertSame(0, Category::count());

        $migration->up();

        $this->assertSame(self::LOCATION_COUNT + 1, Location::count());
        $this->assertSame(self::CATEGORY_COUNT, Category::count());
    }

    public function test_location_label_and_order(): void
    {
        $this->assertSame('Jawa Barat', Location::ordered()->first()->province);
        $city = Location::where(['type' => 'kota', 'name' => 'Bandung'])->firstOrFail();
        $this->assertSame('Kota Bandung', $city->label());
    }

    public function test_api_lists_locations_and_categories_publicly(): void
    {
        $locations = $this->getJson('/api/v1/catalog/locations');

        $locations->assertOk()->assertJsonCount(self::LOCATION_COUNT, 'data');
        $this->assertSame('Jawa Barat', $locations->json('data.0.province'));
        $locations->assertJsonStructure(['data' => [['id', 'name', 'type', 'type_label', 'province', 'label']]]);

        $this->getJson('/api/v1/catalog/categories')
            ->assertOk()
            ->assertJsonCount(self::CATEGORY_COUNT, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'description']]]);
    }

    public function test_filter_options_contract(): void
    {
        $options = app(CatalogFilterOptions::class);
        $grouped = $options->locationsByProvince();

        $this->assertSame('Jawa Barat', array_key_first($grouped));
        $this->assertCount(self::WEST_JAVA_COUNT, $grouped['Jawa Barat']);
        $this->assertCount(self::CATEGORY_COUNT, $options->categories());
    }
}
