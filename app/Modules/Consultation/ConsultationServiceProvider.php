<?php

namespace App\Modules\Consultation;

use App\Modules\Consultation\Contracts\ConsultationBilling;
use App\Modules\Consultation\Services\ConsultationBillingService;
use App\Modules\Shared\Providers\ModuleServiceProvider;

class ConsultationServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ConsultationBilling::class, ConsultationBillingService::class);
    }

    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'consultation';
    }
}
