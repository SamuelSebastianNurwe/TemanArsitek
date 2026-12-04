<?php

namespace App\Modules\Engagement;

use App\Modules\Architect\Contracts\PublicProfileSlots;
use App\Modules\Auth\Models\User;
use App\Modules\Engagement\Services\FavoriteService;
use App\Modules\Engagement\Services\ReviewEligibility;
use App\Modules\Engagement\Services\ReviewService;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Providers\ModuleServiceProvider;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\View as ViewFactory;

class EngagementServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        $this->registerProfileSlots($this->app->make(PublicProfileSlots::class));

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

    private function registerProfileSlots(PublicProfileSlots $slots): void
    {
        $slots->register(PublicProfileSlots::PROFIL_AKSI, 'engagement::slots.profile-favorite');
        $slots->register(PublicProfileSlots::ULASAN, 'engagement::slots.reviews');
        $slots->register(PublicProfileSlots::KARTU_RATING, 'engagement::slots.card-rating');
        $slots->extendCardQuery(fn (Builder $query) => $query
            ->withAvg(['reviews as rating_average' => fn (Builder $reviews) => $reviews->published()], 'rating')
            ->withCount(['reviews as rating_count' => fn (Builder $reviews) => $reviews->published()]));

        ViewFactory::composer('engagement::slots.reviews', function (View $view) {
            $profile = $view->getData()['profile'];
            $user = auth()->user();
            $reviews = $this->app->make(ReviewService::class);

            $view->with([
                'summary' => $reviews->summaryFor($profile),
                'reviews' => $reviews->latestPublished($profile, config('teman_arsitek.engagement.profile_reviews_limit')),
                'canWrite' => $user instanceof User && $this->app->make(ReviewEligibility::class)->canWrite($user, $profile),
                'ownReview' => $user instanceof User ? $reviews->findFor($user, $profile) : null,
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
