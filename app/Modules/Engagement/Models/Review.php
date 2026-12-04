<?php

namespace App\Modules\Engagement\Models;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Engagement\Database\Factories\ReviewFactory;
use App\Modules\Engagement\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kolom relasi dan moderasi diisi service lewat forceFill; hanya rating dan komentar yang boleh mass assignment.
 */
#[UseFactory(ReviewFactory::class)]
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['rating', 'comment'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => 'published'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'client_id' => 'integer',
            'architect_id' => 'integer',
            'hidden_by' => 'integer',
            'status' => ReviewStatus::class,
            'hidden_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /**
     * @return BelongsTo<ArchitectProfile, $this>
     */
    public function architectProfile(): BelongsTo
    {
        return $this->belongsTo(ArchitectProfile::class, 'architect_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function hider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }

    /**
     * @param  Builder<Review>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('reviews.status', ReviewStatus::Published);
    }

    /**
     * @param  Builder<Review>  $query
     */
    public function scopeWithStatus(Builder $query, ReviewStatus $status): void
    {
        $query->where('reviews.status', $status);
    }
}
