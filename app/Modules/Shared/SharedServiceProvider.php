<?php

namespace App\Modules\Shared;

use App\Modules\Shared\Providers\ModuleServiceProvider;

class SharedServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'shared';
    }
}
