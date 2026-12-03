<?php

namespace App\Modules\AdminDashboard;

use App\Modules\Shared\Providers\ModuleServiceProvider;

class AdminDashboardServiceProvider extends ModuleServiceProvider
{
    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'admin-dashboard';
    }
}
