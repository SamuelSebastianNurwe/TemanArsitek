<?php

namespace Database\Seeders;

use App\Modules\Architect\Database\Seeders\ArchitectProfileSeeder;
use App\Modules\Auth\Database\Seeders\AuthSeeder;
use App\Modules\Catalog\Database\Seeders\CatalogDemoSeeder;
use App\Modules\Catalog\Database\Seeders\CategorySeeder;
use App\Modules\Catalog\Database\Seeders\LocationSeeder;
use App\Modules\Consultation\Database\Seeders\ConsultationDemoSeeder;
use App\Modules\Engagement\Database\Seeders\EngagementDemoSeeder;
use App\Modules\Portfolio\Database\Seeders\PortfolioSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan mengikuti CLAUDE.md §3a; lokasi dan kategori sudah terisi oleh migrasi data acuan
     * (seeder-nya hanya menjamin keberadaan), sehingga aman dipanggil setelah Architect.
     */
    public function run(): void
    {
        $this->call([
            AuthSeeder::class,
            ArchitectProfileSeeder::class,
            LocationSeeder::class,
            CategorySeeder::class,
            CatalogDemoSeeder::class,
            PortfolioSeeder::class,
            ConsultationDemoSeeder::class,
            EngagementDemoSeeder::class,
        ]);
    }
}
