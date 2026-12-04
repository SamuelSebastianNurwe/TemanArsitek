<?php

namespace App\Modules\Payment;

use App\Modules\Payment\Contracts\PaymentLedger;
use App\Modules\Payment\Http\Composers\BookingSummaryComposer;
use App\Modules\Payment\Http\Composers\ConsultationBillComposer;
use App\Modules\Payment\Services\PaymentQueryService;
use App\Modules\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\View;

class PaymentServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentLedger::class, PaymentQueryService::class);
    }

    public function boot(): void
    {
        parent::boot();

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
