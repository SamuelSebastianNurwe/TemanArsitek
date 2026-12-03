<?php

namespace App\Modules\Consultation\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Database\Factories\ConsultationMessageFactory;
use App\Modules\Consultation\Enums\MessageSenderRole;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * consultation_id, sender_id, dan sender_role hanya diisi oleh service (forceFill).
 */
#[UseFactory(ConsultationMessageFactory::class)]
class ConsultationMessage extends Model
{
    /** @use HasFactory<ConsultationMessageFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['body'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sender_role' => MessageSenderRole::class,
            'consultation_id' => 'integer',
            'sender_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function isFrom(User $user): bool
    {
        return $this->sender_id !== null && $this->sender_id === $user->id;
    }
}
