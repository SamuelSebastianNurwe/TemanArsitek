<?php

namespace App\Modules\Engagement;

use App\Modules\Shared\Providers\ModuleServiceProvider;

class EngagementServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'engagement';
    }
}
