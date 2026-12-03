<?php

namespace App\Modules\Auth;

use App\Modules\Shared\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        $this->configureRateLimiting();
    }

    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'auth';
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
