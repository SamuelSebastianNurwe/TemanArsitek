<?php

namespace App\Modules\Shared\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Absolute path of the module folder.
     */
    abstract protected function modulePath(): string;

    /**
     * Namespace used to reference module views, e.g. view('booking::index').
     */
    abstract protected function viewNamespace(): string;

    public function boot(): void
    {
        $this->loadModuleRoutes();
        $this->loadModuleViews();
        $this->loadModuleMigrations();
    }

    protected function loadModuleRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        $web = $this->modulePath().'/routes/web.php';
        if (is_file($web)) {
            Route::middleware('web')->group($web);
        }

        $api = $this->modulePath().'/routes/api.php';
        if (is_file($api)) {
            Route::prefix('api')->middleware('api')->group($api);
        }
    }

    protected function loadModuleViews(): void
    {
        $views = $this->modulePath().'/resources/views';
        if (is_dir($views)) {
            $this->loadViewsFrom($views, $this->viewNamespace());
        }
    }

    protected function loadModuleMigrations(): void
    {
        $migrations = $this->modulePath().'/database/migrations';
        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }
    }
}
