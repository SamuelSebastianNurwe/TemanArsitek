<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Database\Factories\DesignImageFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[UseFactory(DesignImageFactory::class)]
class DesignImage extends Model
{
    /** @use HasFactory<DesignImageFactory> */
    use HasFactory;

    /**
     * design_id, image_url, dan sort_order hanya diisi oleh service.
     *
     * @var list<string>
     */
    protected $fillable = ['caption'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /**
     * @return BelongsTo<Design, $this>
     */
    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }

    public function publicUrl(): string
    {
        return Storage::disk('public')->url($this->image_url);
    }
}
