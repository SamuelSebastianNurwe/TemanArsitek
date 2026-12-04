<?php

namespace App\Modules\Engagement\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\PublicArchitectService;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Services\PublicDesignService;
use App\Modules\Engagement\Models\Favorite;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;

class FavoriteService
{
    private const DESIGN_KEY = 'design_id';

    private const ARCHITECT_KEY = 'architect_id';

    public function findDesign(int $id): Design
    {
        return Design::query()->findOrFail($id);
    }

    public function findArchitect(int $id): ArchitectProfile
    {
        return ArchitectProfile::query()->findOrFail($id);
    }

    /**
     * @throws ModelNotFoundException bila desain tidak publik
     */
    public function addDesign(User $client, Design $design): void
    {
        if (! $design->isPubliclyVisible()) {
            throw (new ModelNotFoundException)->setModel(Design::class, [$design->id]);
        }

        $this->add($client, self::DESIGN_KEY, $design->id);
    }

    public function removeDesign(User $client, Design $design): void
    {
        $this->remove($client, self::DESIGN_KEY, $design->id);
    }

    /**
     * @throws ModelNotFoundException bila arsitek tidak publik
     */
    public function addArchitect(User $client, ArchitectProfile $architect): void
    {
        if (! $architect->loadMissing('user')->isPubliclyVisible()) {
            throw (new ModelNotFoundException)->setModel(ArchitectProfile::class, [$architect->id]);
        }

        $this->add($client, self::ARCHITECT_KEY, $architect->id);
    }

    public function removeArchitect(User $client, ArchitectProfile $architect): void
    {
        $this->remove($client, self::ARCHITECT_KEY, $architect->id);
    }

    public function isFavorited(?User $user, Design|ArchitectProfile $target): bool
    {
        if ($user === null) {
            return false;
        }

        return Favorite::query()
            ->where('user_id', $user->id)
            ->where($this->keyFor($target), $target->id)
            ->exists();
    }

    public function countFor(Design|ArchitectProfile $target): int
    {
        return Favorite::query()->where($this->keyFor($target), $target->id)->count();
    }

    /**
     * @return LengthAwarePaginator<int, Design>
     */
    public function paginateDesigns(User $client): LengthAwarePaginator
    {
        return $this->newestFirst(
            Design::query()
                ->publiclyVisible()
                ->with(app(PublicDesignService::class)->cardRelations())
                ->whereIn('designs.id', $this->savedIds($client, self::DESIGN_KEY)),
            $client,
            self::DESIGN_KEY,
            'designs.id',
        )->paginate(config('teman_arsitek.engagement.favorites_per_page'))->withQueryString();
    }

    /**
     * @return LengthAwarePaginator<int, ArchitectProfile>
     */
    public function paginateArchitects(User $client): LengthAwarePaginator
    {
        return $this->newestFirst(
            app(PublicArchitectService::class)->cardQuery()
                ->whereIn('architect_profiles.id', $this->savedIds($client, self::ARCHITECT_KEY)),
            $client,
            self::ARCHITECT_KEY,
            'architect_profiles.id',
        )->paginate(config('teman_arsitek.engagement.favorites_per_page'))->withQueryString();
    }

    /**
     * @return array{designs: int, architects: int, unavailable: int}
     */
    public function counts(User $client): array
    {
        $designs = Design::query()->publiclyVisible()
            ->whereIn('designs.id', $this->savedIds($client, self::DESIGN_KEY))->count();
        $architects = ArchitectProfile::query()->publiclyVisible()
            ->whereIn('architect_profiles.id', $this->savedIds($client, self::ARCHITECT_KEY))->count();
        $saved = Favorite::query()->where('user_id', $client->id)->count();

        return ['designs' => $designs, 'architects' => $architects, 'unavailable' => $saved - $designs - $architects];
    }

    private function add(User $client, string $key, int $targetId): void
    {
        if (Favorite::query()->where('user_id', $client->id)->where($key, $targetId)->exists()) {
            return;
        }

        try {
            (new Favorite)->forceFill(['user_id' => $client->id, $key => $targetId])->save();
        } catch (UniqueConstraintViolationException) {
            // Permintaan ganda yang berbarengan: favorit sudah ada, hasil akhirnya sama.
        }
    }

    private function remove(User $client, string $key, int $targetId): void
    {
        Favorite::query()->where('user_id', $client->id)->where($key, $targetId)->delete();
    }

    private function keyFor(Design|ArchitectProfile $target): string
    {
        return $target instanceof Design ? self::DESIGN_KEY : self::ARCHITECT_KEY;
    }

    /**
     * @return Builder<Favorite>
     */
    private function savedIds(User $client, string $key): Builder
    {
        return Favorite::query()->where('user_id', $client->id)->whereNotNull($key)->select($key);
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function newestFirst(Builder $query, User $client, string $key, string $targetColumn): Builder
    {
        $saved = fn (string $column) => Favorite::query()
            ->select($column)
            ->where('user_id', $client->id)
            ->whereColumn("favorites.{$key}", $targetColumn);

        return $query->orderByDesc($saved('created_at'))->orderByDesc($saved('id'));
    }
}
