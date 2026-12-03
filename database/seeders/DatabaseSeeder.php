<?php

namespace Database\Seeders;

use App\Modules\Architect\Database\Seeders\ArchitectProfileSeeder;
use App\Modules\Auth\Database\Seeders\AuthSeeder;
use App\Modules\Catalog\Database\Seeders\CategorySeeder;
use App\Modules\Catalog\Database\Seeders\LocationSeeder;
use App\Modules\Portfolio\Database\Seeders\PortfolioSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan mengikuti CLAUDE.md §3a; seeder modul lain ditambahkan pemiliknya.
     */
    public function run(): void
    {
        $this->call([
            AuthSeeder::class,
            LocationSeeder::class,
            CategorySeeder::class,
            ArchitectProfileSeeder::class,
            PortfolioSeeder::class,
        ]);
    }
}
