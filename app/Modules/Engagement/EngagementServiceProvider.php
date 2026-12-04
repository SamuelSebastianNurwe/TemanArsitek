<?php

namespace App\Modules\Engagement;

use App\Modules\Architect\Contracts\PublicProfileSlots;
use App\Modules\Auth\Models\User;
use App\Modules\Engagement\Services\FavoriteService;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Providers\ModuleServiceProvider;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFactory;

class EngagementServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        $this->app->make(PublicProfileSlots::class)
            ->register(PublicProfileSlots::PROFIL_AKSI, 'engagement::slots.profile-favorite');

        ViewFactory::composer('engagement::partials.favorite-button', function (View $view) {
            $target = $view->getData()['target'];
            $user = auth()->user();
            $favorites = $this->app->make(FavoriteService::class);

            $view->with([
                'isFavorited' => $favorites->isFavorited($user, $target),
                'favoritesCount' => $favorites->countFor($target),
                'canFavorite' => $user instanceof User && $user->hasRole(UserRole::Client),
            ]);
        });
    }

    protected function modulePath(): string
    {
        return __DIR__;
    }

    protected function viewNamespace(): string
    {
        return 'engagement';
    }
}
