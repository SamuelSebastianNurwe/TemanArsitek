<?php

use App\Modules\Catalog\Database\Seeders\CategorySeeder;
use App\Modules\Catalog\Database\Seeders\LocationSeeder;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Location;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

/**
 * Data acuan dimasukkan lewat migrasi karena db:seed dilarang di database bersama.
 * Kota dan kabupaten bisa bernama sama, jadi down() mencocokkan pasangan (type, name).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LocationSeeder)->run();
        (new CategorySeeder)->run();
    }

    public function down(): void
    {
        foreach (LocationSeeder::LOCATIONS as $places) {
            foreach ($places as [$type, $name]) {
                Location::where('type', $type)->where('name', $name)->delete();
            }
        }

        $slugs = array_map(Str::slug(...), CategorySeeder::CATEGORIES);
        Category::whereIn('slug', $slugs)->delete();
    }
};
