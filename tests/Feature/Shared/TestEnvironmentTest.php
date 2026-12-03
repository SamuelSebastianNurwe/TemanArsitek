<?php

namespace Tests\Feature\Shared;

use Tests\TestCase;

class TestEnvironmentTest extends TestCase
{
    public function test_tests_use_dedicated_env_file(): void
    {
        $this->assertSame('.env.testing', $this->app->environmentFile());
    }

    public function test_tests_use_in_memory_sqlite(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }
}
