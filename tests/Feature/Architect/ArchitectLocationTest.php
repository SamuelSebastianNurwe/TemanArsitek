<?php

namespace Tests\Feature\Architect;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Models\Location;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArchitectLocationTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'app/Modules/Architect/database/migrations/2026_12_03_300003_add_location_id_to_architect_profiles.php';

    private function bandung(): Location
    {
        return Location::where('type', LocationType::City->value)->where('name', 'Bandung')->firstOrFail();
    }

    public function test_column_and_relation(): void
    {
        $this->assertTrue(Schema::hasColumn('architect_profiles', 'location_id'));

        $profile = ArchitectProfile::factory()->complete()->create(['location_id' => $this->bandung()->id]);

        $this->assertSame('Kota Bandung', $profile->location->label());
    }

    public function test_location_in_use_cannot_be_deleted_at_db_level(): void
    {
        $location = $this->bandung();
        ArchitectProfile::factory()->complete()->create(['location_id' => $location->id]);

        $this->expectException(QueryException::class);

        $location->delete();
    }

    public function test_migration_is_reversible(): void
    {
        $migration = require base_path(self::MIGRATION);

        $migration->down();
        $this->assertFalse(Schema::hasColumn('architect_profiles', 'location_id'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('architect_profiles', 'location_id'));
    }
}
