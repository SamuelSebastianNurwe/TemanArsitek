<?php

namespace App\Modules\ProjectProgress\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\ProjectProgress\Database\Factories\ProjectProgressFactory;
use App\Modules\ProjectProgress\Policies\ProjectProgressPolicy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Semua kolom diisi service lewat forceFill (tidak ada mass assignment).
 */
#[UseFactory(ProjectProgressFactory::class)]
#[UsePolicy(ProjectProgressPolicy::class)]
class ProjectProgress extends Model
{
    /** @use HasFactory<ProjectProgressFactory> */
    use HasFactory;

    protected $table = 'project_progress';

    /**
     * @var list<string>
     */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attachments' => 'array',
            'percent' => 'integer',
            'booking_id' => 'integer',
            'author_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return array{path: string, name: string, mime: string, size: int}|null
     */
    public function attachment(int $index): ?array
    {
        return ($this->attachments ?? [])[$index] ?? null;
    }
}
