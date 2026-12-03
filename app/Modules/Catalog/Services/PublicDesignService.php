<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Models\Design;
use Illuminate\Database\Eloquent\Collection;

class PublicDesignService
{
    public function findVisible(int $id): Design
    {
        return Design::query()
            ->publiclyVisible()
            ->with(['images', 'category', 'architectProfile.user', 'architectProfile.location'])
            ->findOrFail($id);
    }

    /**
     * @return Collection<int, Design>
     */
    public function otherDesigns(Design $design, int $limit): Collection
    {
        return Design::query()
            ->publiclyVisible()
            ->where('architect_id', $design->architect_id)
            ->whereKeyNot($design->id)
            ->with($this->cardRelations())
            ->latest('published_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Profil sudah diperiksa visibilitasnya oleh pemanggil; pratinjau menampilkan desain terbit milik sendiri.
     *
     * @return Collection<int, Design>
     */
    public function forProfile(ArchitectProfile $profile, int $limit): Collection
    {
        return $profile->publishedDesigns()
            ->with($this->cardRelations())
            ->limit($limit)
            ->get();
    }

    /**
     * Relasi yang dibaca komponen design-card (dipakai juga Search dan beranda).
     *
     * @return list<string>
     */
    public function cardRelations(): array
    {
        return ['coverImage', 'category', 'architectProfile.user', 'architectProfile.location'];
    }
}
