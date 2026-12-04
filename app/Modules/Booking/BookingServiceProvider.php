<?php

namespace App\Modules\Booking;

use App\Modules\Architect\Contracts\PublicProfileSlots;
use App\Modules\Booking\Contracts\BookingBilling;
use App\Modules\Booking\Services\BookingBillingService;
use App\Modules\Shared\Providers\ModuleServiceProvider;

class BookingServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BookingBilling::class, BookingBillingService::class);
    }

    public function boot(): void
    {
        parent::boot();

        $slots = $this->app->make(PublicProfileSlots::class);
        $slots->register(PublicProfileSlots::PROFIL_AKSI, 'booking::slots.profile-order');
        $slots->eagerLoad('activeServices');
    }

    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'booking';
    }
}
