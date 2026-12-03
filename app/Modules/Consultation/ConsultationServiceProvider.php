<?php

namespace App\Modules\Consultation;

use App\Modules\Shared\Providers\ModuleServiceProvider;

class ConsultationServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'consultation';
    }
}
