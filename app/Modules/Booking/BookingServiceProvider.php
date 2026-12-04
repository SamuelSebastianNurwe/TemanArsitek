<?php

namespace App\Modules\Booking;

use App\Modules\AdminDashboard\Contracts\DashboardExtension;
use App\Modules\Architect\Contracts\PublicProfileSlots;
use App\Modules\Booking\Contracts\BookingBilling;
use App\Modules\Booking\Services\BookingBillingService;
use App\Modules\Booking\Support\BookingDashboardExtension;
use App\Modules\Booking\Support\CompletedBookingReviewCheck;
use App\Modules\Engagement\Contracts\ReviewEligibilityCheck;
use App\Modules\Shared\Providers\ModuleServiceProvider;

class BookingServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BookingBilling::class, BookingBillingService::class);
        $this->app->tag([CompletedBookingReviewCheck::class], ReviewEligibilityCheck::TAG);
        $this->app->tag([BookingDashboardExtension::class], DashboardExtension::TAG);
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
