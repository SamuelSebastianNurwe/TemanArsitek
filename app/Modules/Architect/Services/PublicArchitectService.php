<?php

namespace App\Modules\Architect\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Enums\BuildingType;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PublicArchitectService
{
    /**
     * @return LengthAwarePaginator<int, ArchitectProfile>
     */
    public function paginate(): LengthAwarePaginator
    {
        return ArchitectProfile::query()
            ->publiclyVisible()
            ->with(['user', 'latestApprovedPortfolio.coverImage'])
            ->withCount(['portfolios as approved_portfolios_count' => fn (Builder $query) => $query->approved()])
            ->orderByDesc('approved_portfolios_count')
            ->orderBy(User::select('name')->whereColumn('users.id', 'architect_profiles.user_id'))
            ->paginate(config('teman_arsitek.public_profile.per_page'))
            ->withQueryString();
    }

    public function findVisible(int $id): ArchitectProfile
    {
        return $this->loadForDisplay(ArchitectProfile::query()->publiclyVisible()->findOrFail($id));
    }

    public function loadForDisplay(ArchitectProfile $profile): ArchitectProfile
    {
        return $profile->load([
            'user',
            'approvedPortfolios' => fn ($query) => $query->withCount('images')->with(['images', 'coverImage']),
        ]);
    }

    /**
     * Jenis bangunan unik dari portofolio disetujui (harus sudah dimuat), urut deklarasi enum.
     *
     * @return list<BuildingType>
     */
    public function buildingTypes(ArchitectProfile $profile): array
    {
        $present = $profile->approvedPortfolios->map(fn (Portfolio $portfolio) => $portfolio->building_type);

        return array_values(array_filter(BuildingType::cases(), fn (BuildingType $type) => $present->contains($type)));
    }
}
