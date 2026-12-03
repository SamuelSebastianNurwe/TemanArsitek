<?php

namespace App\Modules\Catalog;

use App\Modules\Architect\Contracts\PublicProfileSlots;
use App\Modules\Catalog\Contracts\CatalogFilterOptions;
use App\Modules\Catalog\Services\FilterOptionsService;
use App\Modules\Catalog\Services\PublicDesignService;
use App\Modules\Shared\Providers\ModuleServiceProvider;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\View;

class CatalogServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CatalogFilterOptions::class, FilterOptionsService::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->registerProfileSlots($this->app->make(PublicProfileSlots::class));
    }

    private function registerProfileSlots(PublicProfileSlots $slots): void
    {
        $slots->register(PublicProfileSlots::LAYANAN_HARGA, 'catalog::slots.services');
        $slots->register(PublicProfileSlots::LAYANAN_HARGA, 'catalog::slots.designs');
        $slots->register(PublicProfileSlots::KARTU_HARGA, 'catalog::slots.card-price');
        $slots->eagerLoad('activeServices');

        View::composer('catalog::slots.designs', function (ViewContract $view) {
            $view->with('designs', $this->app->make(PublicDesignService::class)->forProfile(
                $view->getData()['profile'],
                config('teman_arsitek.catalog.profile_designs_limit'),
            ));
        });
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
