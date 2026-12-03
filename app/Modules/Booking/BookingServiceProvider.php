<?php

namespace App\Modules\Booking;

use App\Modules\Shared\Providers\ModuleServiceProvider;

class BookingServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'booking';
    }
}
