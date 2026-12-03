<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
        Carbon::setLocale(config('teman_arsitek.date_locale'));
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email');

            return Limit::perMinute(config('teman_arsitek.auth.login_max_attempts'))
                ->by(Str::lower(is_string($email) ? $email : '').'|'.$request->ip());
        });

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(config('teman_arsitek.auth.register_max_attempts'))
            ->by($request->ip()));
    }
}
