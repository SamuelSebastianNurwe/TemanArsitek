<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Http\Resources\LocationResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Location;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReferenceDataController extends Controller
{
    public function locations(): AnonymousResourceCollection
    {
        return LocationResource::collection(Location::ordered()->get())
            ->additional(['message' => 'OK']);
    }

    public function categories(): AnonymousResourceCollection
    {
        return CategoryResource::collection(Category::orderBy('name')->get())
            ->additional(['message' => 'OK']);
    }
}
