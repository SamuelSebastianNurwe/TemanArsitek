<?php

namespace App\Modules\Shared;

use App\Modules\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\Blade;

class SharedServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Blade::anonymousComponentPath($this->modulePath().'/resources/views/components');
    }

    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'shared';
    }
}
