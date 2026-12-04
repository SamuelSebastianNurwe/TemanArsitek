<?php

namespace App\Modules\ProjectProgress;

use App\Modules\ProjectProgress\Http\Composers\TimelineComposer;
use App\Modules\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\View;

class ProjectProgressServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        View::composer('project-progress::partials.timeline', TimelineComposer::class);
    }

    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'project-progress';
    }
}
