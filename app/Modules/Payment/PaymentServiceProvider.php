<?php

namespace App\Modules\Payment;

use App\Modules\AdminDashboard\Contracts\DashboardExtension;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Events\BookingCompleted;
use App\Modules\Payment\Contracts\PaymentLedger;
use App\Modules\Payment\Http\Composers\BookingSummaryComposer;
use App\Modules\Payment\Http\Composers\ConsultationBillComposer;
use App\Modules\Payment\Listeners\CancelUnreleasedPayouts;
use App\Modules\Payment\Listeners\MakeHeldPayoutsReady;
use App\Modules\Payment\Services\PaymentQueryService;
use App\Modules\Payment\Support\PaymentDashboardExtension;
use App\Modules\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;

class PaymentServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentLedger::class, PaymentQueryService::class);
        $this->app->tag([PaymentDashboardExtension::class], DashboardExtension::TAG);
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(BookingCompleted::class, MakeHeldPayoutsReady::class);
        Event::listen(BookingCancelled::class, CancelUnreleasedPayouts::class);
        View::composer('payment::partials.booking-summary', BookingSummaryComposer::class);
        View::composer('consultation::chat.show', ConsultationBillComposer::class);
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
