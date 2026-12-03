<?php

namespace App\Modules\Consultation\Models;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Catalog\Support\Rupiah;
use App\Modules\Consultation\Database\Factories\ConsultationFactory;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\ConsultationType;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Enums\QuickTopic;
use App\Modules\Consultation\Policies\ConsultationPolicy;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Semua kolom diisi service lewat forceFill (tidak ada mass assignment).
 */
#[UseFactory(ConsultationFactory::class)]
#[UsePolicy(ConsultationPolicy::class)]
class Consultation extends Model
{
    /** @use HasFactory<ConsultationFactory> */
    use HasFactory;

    /** Persentase DP sementara, sampai Payment menyediakan payment.down_payment_percent. */
    public const DOWN_PAYMENT_PERCENT = 50;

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
            'type' => ConsultationType::class,
            'status' => ConsultationStatus::class,
            'quick_topic' => QuickTopic::class,
            'price' => 'integer',
            'client_id' => 'integer',
            'architect_id' => 'integer',
            'service_id' => 'integer',
            'responded_at' => 'datetime',
            'paid_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'last_message_at' => 'datetime',
            'client_last_read_message_id' => 'integer',
            'architect_last_read_message_id' => 'integer',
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
     * @return BelongsTo<ServicePackage, $this>
     */
    public function servicePackage(): BelongsTo
    {
        return $this->belongsTo(ServicePackage::class, 'service_id');
    }

    /**
     * @return HasMany<ConsultationMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ConsultationMessage::class)->orderBy('id');
    }

    /**
     * @return HasOne<ConsultationMessage, $this>
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(ConsultationMessage::class)->latestOfMany('id');
    }

    /**
     * @return HasOne<ConsultationMessage, $this>
     */
    public function firstMessage(): HasOne
    {
        return $this->hasOne(ConsultationMessage::class)->oldestOfMany('id');
    }

    /**
     * @param  Builder<Consultation>  $query
     */
    public function scopePaid(Builder $query): void
    {
        $query->where('type', ConsultationType::Paid);
    }

    /**
     * @param  Builder<Consultation>  $query
     */
    public function scopeQuick(Builder $query): void
    {
        $query->where('type', ConsultationType::Quick);
    }

    /**
     * @param  Builder<Consultation>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', ConsultationStatus::openStatuses());
    }

    /**
     * @param  Builder<Consultation>  $query
     */
    public function scopeForClient(Builder $query, User $client): void
    {
        $query->where('client_id', $client->id);
    }

    /**
     * Hanya konsultasi berbayar yang masuk ke arsitek.
     *
     * @param  Builder<Consultation>  $query
     */
    public function scopeForArchitect(Builder $query, ArchitectProfile $profile): void
    {
        $query->where('type', ConsultationType::Paid)->where('architect_id', $profile->id);
    }

    /**
     * Pesan belum dibaca = pesan dari pihak lain (termasuk sistem) setelah penanda baca peran penonton.
     *
     * @param  Builder<Consultation>  $query
     */
    public function scopeWithUnreadFor(Builder $query, User $viewer): void
    {
        $role = $viewer->hasRole(UserRole::Architect) ? MessageSenderRole::Architect : MessageSenderRole::Client;
        $readColumn = $role->value.'_last_read_message_id';

        $query->withCount(['messages as unread_count' => function (Builder $messages) use ($role, $readColumn) {
            $messages->where('sender_role', '!=', $role->value)
                ->whereColumn('consultation_messages.id', '>', 'consultations.'.$readColumn);
        }]);
    }

    /**
     * Menyimpan satu pesan; pengirim diisi lewat forceFill karena bukan kolom yang boleh di-fill.
     */
    public function appendMessage(MessageSenderRole $role, ?int $senderId, string $body): ConsultationMessage
    {
        $message = $this->messages()->make(['body' => $body]);
        $message->forceFill(['sender_id' => $senderId, 'sender_role' => $role])->save();

        return $message;
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [ConsultationStatus::Requested, ConsultationStatus::AwaitingPayment], true);
    }

    public function isParticipant(User $user): bool
    {
        return $this->viewerRole($user) !== null;
    }

    public function viewerRole(User $user): ?MessageSenderRole
    {
        if ($this->client_id === $user->id) {
            return MessageSenderRole::Client;
        }

        $profileId = $user->architectProfile?->id;

        if ($profileId !== null && $this->architect_id === $profileId && $this->type === ConsultationType::Paid) {
            return MessageSenderRole::Architect;
        }

        return null;
    }

    public function priceLabel(): ?string
    {
        return $this->price === null ? null : Rupiah::format($this->price);
    }

    public function downPayment(): ?int
    {
        return $this->price === null ? null : intdiv($this->price * self::DOWN_PAYMENT_PERCENT, 100);
    }
}
