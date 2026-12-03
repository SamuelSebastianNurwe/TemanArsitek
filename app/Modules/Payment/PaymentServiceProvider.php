<?php

namespace App\Modules\Payment;

use App\Modules\Shared\Providers\ModuleServiceProvider;

class PaymentServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'payment';
    }
}
