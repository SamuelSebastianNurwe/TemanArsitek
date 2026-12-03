<?php

namespace App\Modules\Catalog\Contracts;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Location;
use Illuminate\Support\Collection;

/**
 * Opsi dropdown lokasi dan kategori untuk modul lain (form profil, pencarian).
 */
interface CatalogFilterOptions
{
    /**
     * @return array<string, Collection<int, Location>>
     */
    public function locationsByProvince(): array;

    /**
     * @return Collection<int, Category>
     */
    public function categories(): Collection;
}
