<?php

namespace App\Modules\Architect;

use App\Modules\Architect\Contracts\PublicProfileSlots;
use App\Modules\Architect\Support\PublicProfileSlotRegistry;
use App\Modules\Shared\Providers\ModuleServiceProvider;

class ArchitectServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PublicProfileSlots::class, PublicProfileSlotRegistry::class);
    }

    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'architect';
    }
}
