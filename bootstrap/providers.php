<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Modules\Shared\SharedServiceProvider::class,
    App\Modules\Auth\AuthServiceProvider::class,
    App\Modules\Architect\ArchitectServiceProvider::class,
    App\Modules\Portfolio\PortfolioServiceProvider::class,
    App\Modules\AdminDashboard\AdminDashboardServiceProvider::class,
    App\Modules\Catalog\CatalogServiceProvider::class,
    App\Modules\Search\SearchServiceProvider::class,
    App\Modules\Consultation\ConsultationServiceProvider::class,
    App\Modules\Engagement\EngagementServiceProvider::class,
    App\Modules\Booking\BookingServiceProvider::class,
    App\Modules\Payment\PaymentServiceProvider::class,
    App\Modules\ProjectProgress\ProjectProgressServiceProvider::class,
];
