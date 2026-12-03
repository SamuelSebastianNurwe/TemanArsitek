<?php

namespace Tests\Feature\Shared;

use App\Modules\Shared\Providers\ModuleServiceProvider;
use Tests\TestCase;

class ModuleRegistrationTest extends TestCase
{
    private const MODULES = [
        'Shared', 'Auth', 'Architect', 'Portfolio', 'AdminDashboard', 'Catalog',
        'Search', 'Consultation', 'Engagement', 'Booking', 'Payment', 'ProjectProgress',
    ];

    public function test_every_module_provider_is_registered(): void
    {
        foreach ($this->providerClasses() as $class) {
            $this->assertNotNull($this->app->getProvider($class), $class);
        }
    }

    public function test_every_provider_extends_module_service_provider(): void
    {
        foreach ($this->providerClasses() as $class) {
            $this->assertTrue(is_subclass_of($class, ModuleServiceProvider::class), $class);
        }
    }

    /**
     * @return list<string>
     */
    private function providerClasses(): array
    {
        return array_map(
            fn (string $module): string => sprintf('App\Modules\%1$s\%1$sServiceProvider', $module),
            self::MODULES,
        );
    }
}
