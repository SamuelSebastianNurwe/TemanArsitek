<?php

namespace App\Modules\Portfolio\Models;

use App\Modules\Portfolio\Database\Factories\PortfolioImageFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[UseFactory(PortfolioImageFactory::class)]
class PortfolioImage extends Model
{
    /** @use HasFactory<PortfolioImageFactory> */
    use HasFactory;

    /**
     * portfolio_id, image_url, dan sort_order hanya diisi oleh service.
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
     * @return BelongsTo<Portfolio, $this>
     */
    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    public function publicUrl(): string
    {
        return Storage::disk('public')->url($this->image_url);
    }
}
