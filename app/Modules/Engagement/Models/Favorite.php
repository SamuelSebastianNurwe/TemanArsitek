<?php

namespace App\Modules\Engagement\Models;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Design;
use App\Modules\Engagement\Database\Factories\FavoriteFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tepat satu dari design_id / architect_id terisi. Kolom diisi service lewat forceFill.
 */
#[UseFactory(FavoriteFactory::class)]
class Favorite extends Model
{
    /** @use HasFactory<FavoriteFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Design, $this>
     */
    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }

    /**
     * @return BelongsTo<ArchitectProfile, $this>
     */
    public function architectProfile(): BelongsTo
    {
        return $this->belongsTo(ArchitectProfile::class, 'architect_id');
    }
}
