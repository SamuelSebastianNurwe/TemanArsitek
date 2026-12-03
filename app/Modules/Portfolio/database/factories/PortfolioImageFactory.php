<?php

namespace App\Modules\Portfolio\Database\Factories;

use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Models\PortfolioImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortfolioImage>
 */
class PortfolioImageFactory extends Factory
{
    protected $model = PortfolioImage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'portfolio_id' => Portfolio::factory(),
            'image_url' => 'portfolio-images/fake-0.jpg',
            'caption' => null,
            'sort_order' => 0,
        ];
    }
}
