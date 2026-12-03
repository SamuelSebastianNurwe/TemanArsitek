<?php

namespace App\Modules\Catalog\Database\Seeders;

use App\Modules\Catalog\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        'Minimalis',
        'Modern',
        'Tropis',
        'Klasik',
        'Industrial',
        'Skandinavia',
        'Kontemporer',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $name) {
            Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
