<?php

namespace Tests\Feature\ProjectProgress;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProgressSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_progress_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('project_progress'));
        $this->assertTrue(Schema::hasColumns('project_progress', [
            'id', 'booking_id', 'author_id', 'title', 'description', 'percent', 'attachments', 'created_at', 'updated_at',
        ]));
    }

    public function test_migration_is_reversible(): void
    {
        $migration = require base_path('app/Modules/ProjectProgress/database/migrations/2026_12_04_200003_create_project_progress_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasTable('project_progress'));

        $migration->up();
        $this->assertTrue(Schema::hasTable('project_progress'));
    }
}
