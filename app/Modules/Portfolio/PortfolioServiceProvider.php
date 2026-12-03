<?php

namespace App\Modules\Portfolio;

use App\Modules\Shared\Providers\ModuleServiceProvider;

class PortfolioServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'portfolio';
    }
}
