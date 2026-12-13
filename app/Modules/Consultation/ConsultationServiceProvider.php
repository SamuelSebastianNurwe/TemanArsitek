<?php

namespace App\Modules\Consultation;

use App\Modules\Architect\Contracts\PublicProfileSlots;
use App\Modules\Consultation\Contracts\ConsultationBilling;
use App\Modules\Consultation\Http\ViewComposers\ChatWidgetComposer;
use App\Modules\Consultation\Services\ConsultationBillingService;
use App\Modules\Consultation\Support\CompletedConsultationReviewCheck;
use App\Modules\Engagement\Contracts\ReviewEligibilityCheck;
use App\Modules\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\View;

class ConsultationServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ConsultationBilling::class, ConsultationBillingService::class);
        $this->app->tag([CompletedConsultationReviewCheck::class], ReviewEligibilityCheck::TAG);
    }

    public function boot(): void
    {
        parent::boot();

        $slots = $this->app->make(PublicProfileSlots::class);
        $slots->register(PublicProfileSlots::PROFIL_AKSI, 'consultation::slots.profile-actions');
        $slots->eagerLoad('activeServices');

        View::composer(['shared::layouts.public', 'shared::layouts.architect'], ChatWidgetComposer::class);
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
