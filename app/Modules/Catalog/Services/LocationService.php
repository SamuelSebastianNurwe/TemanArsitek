<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Location;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class LocationService
{
    private const PER_PAGE = 15;

    /**
     * @param  array{name: string, type: mixed, province: string}  $data
     */
    public function create(array $data): Location
    {
        return Location::create($data);
    }

    /**
     * @param  array{name: string, type: mixed, province: string}  $data
     */
    public function update(Location $location, array $data): Location
    {
        $location->update($data);

        return $location;
    }

    /**
     * @throws ValidationException lokasi masih dipakai profil arsitek
     */
    public function delete(Location $location): void
    {
        $usedBy = $location->architectProfiles()->count();

        if ($usedBy > 0) {
            throw ValidationException::withMessages([
                'location' => "Lokasi \"{$location->label()}\" masih dipakai oleh {$usedBy} arsitek dan tidak bisa dihapus.",
            ]);
        }

        $location->delete();
    }

    /**
     * @return LengthAwarePaginator<int, Location>
     */
    public function paginateForAdmin(?string $search, ?string $province): LengthAwarePaginator
    {
        $escape = LikePattern::ESCAPE_CHAR;

        return Location::query()
            ->withCount('architectProfiles')
            ->when(filled($search), fn (Builder $query) => $query
                ->whereRaw("name LIKE ? ESCAPE '{$escape}'", [LikePattern::contains($search)]))
            ->when(filled($province), fn (Builder $query) => $query->where('province', $province))
            ->ordered()
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * @return list<string>
     */
    public function provinces(): array
    {
        return Location::query()->distinct()->orderBy('province')->pluck('province')->all();
    }
}
