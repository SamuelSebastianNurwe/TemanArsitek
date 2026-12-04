<?php

namespace App\Modules\Payment;

use App\Modules\Payment\Contracts\PaymentLedger;
use App\Modules\Payment\Services\PaymentQueryService;
use App\Modules\Shared\Providers\ModuleServiceProvider;

class PaymentServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentLedger::class, PaymentQueryService::class);
    }

    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'payment';
    }
}
