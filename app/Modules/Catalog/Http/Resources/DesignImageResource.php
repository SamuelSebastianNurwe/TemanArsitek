<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\DesignImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DesignImage
 */
class DesignImageResource extends JsonResource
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
