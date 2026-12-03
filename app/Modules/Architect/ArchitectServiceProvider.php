<?php

namespace App\Modules\Architect;

use App\Modules\Shared\Providers\ModuleServiceProvider;

class ArchitectServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'architect';
    }
}
