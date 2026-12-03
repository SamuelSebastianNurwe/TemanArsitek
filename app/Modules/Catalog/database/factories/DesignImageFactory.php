<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\DesignImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DesignImage>
 */
class DesignImageFactory extends Factory
{
    protected $model = DesignImage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'design_id' => Design::factory(),
            'image_url' => 'design-images/fake-0.jpg',
            'caption' => null,
            'sort_order' => 0,
        ];
    }
}
