<?php

namespace App\Modules\Portfolio\Services;

use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Database\Eloquent\Collection;

class PublicPortfolioService
{
    public function findVisible(int $id): Portfolio
    {
        return Portfolio::query()
            ->publiclyVisible()
            ->with(['images', 'architectProfile.user'])
            ->findOrFail($id);
    }

    /**
     * @return Collection<int, Portfolio>
     */
    public function otherWorks(Portfolio $portfolio, int $limit): Collection
    {
        return Portfolio::query()
            ->approved()
            ->where('architect_id', $portfolio->architect_id)
            ->whereKeyNot($portfolio->getKey())
            ->latest('reviewed_at')
            ->latest('id')
            ->with('coverImage')
            ->withCount('images')
            ->limit($limit)
            ->get();
    }
}
