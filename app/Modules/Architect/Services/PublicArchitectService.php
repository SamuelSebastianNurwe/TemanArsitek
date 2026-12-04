<?php

namespace App\Modules\Architect\Services;

use App\Modules\Architect\Contracts\PublicProfileSlots;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Enums\BuildingType;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PublicArchitectService
{
    public function __construct(private readonly PublicProfileSlots $slots) {}

    /**
     * Dasar kartu arsitek publik (relasi kartu + hitungan karya). Dipakai daftar dan Search.
     *
     * @return Builder<ArchitectProfile>
     */
    public function cardQuery(): Builder
    {
        $query = ArchitectProfile::query()
            ->publiclyVisible()
            ->with(['user', 'latestApprovedPortfolio.coverImage', 'location', ...$this->slots->eagerLoads()])
            ->withCount(['portfolios as approved_portfolios_count' => fn (Builder $query) => $query->approved()]);

        foreach ($this->slots->cardQueryExtensions() as $extension) {
            $extension($query);
        }

        return $query;
    }

    /**
     * @return LengthAwarePaginator<int, ArchitectProfile>
     */
    public function paginate(): LengthAwarePaginator
    {
        return $this->cardQuery()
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
        $profile->load([
            'user',
            'approvedPortfolios' => fn ($query) => $query->withCount('images')->with(['images', 'coverImage']),
        ]);

        return $profile->loadMissing(['location', ...$this->slots->eagerLoads()]);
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
