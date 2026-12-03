<?php

namespace App\Modules\Catalog;

use App\Modules\Catalog\Contracts\CatalogFilterOptions;
use App\Modules\Catalog\Services\FilterOptionsService;
use App\Modules\Shared\Providers\ModuleServiceProvider;

class CatalogServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CatalogFilterOptions::class, FilterOptionsService::class);
    }

    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'catalog';
    }
}
