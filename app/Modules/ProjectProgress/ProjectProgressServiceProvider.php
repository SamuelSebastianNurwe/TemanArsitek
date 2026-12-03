<?php

namespace App\Modules\ProjectProgress;

use App\Modules\Shared\Providers\ModuleServiceProvider;

class ProjectProgressServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'project-progress';
    }
}
