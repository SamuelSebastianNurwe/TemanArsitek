<?php

namespace App\Modules\Architect\Models;

use App\Modules\Architect\Database\Factories\VerificationLogFactory;
use App\Modules\Architect\Enums\VerificationDecision;
use App\Modules\Auth\Models\User;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(VerificationLogFactory::class)]
class VerificationLog extends Model
{
    /** @use HasFactory<VerificationLogFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'decision',
        'reason',
        'decided_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decision' => VerificationDecision::class,
            'decided_at' => 'datetime',
        ];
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
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
