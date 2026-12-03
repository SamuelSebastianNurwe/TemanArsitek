<?php

namespace App\Modules\Portfolio\Http\Resources;

use App\Modules\Portfolio\Models\PortfolioImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PortfolioImage
 */
class PortfolioImageResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->publicUrl(),
            'caption' => $this->caption,
            'sort_order' => $this->sort_order,
        ];
    }
}
