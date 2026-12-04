<?php

namespace App\Modules\Booking\Models;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Database\Factories\BookingFactory;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Enums\DisputeOutcome;
use App\Modules\Booking\Policies\BookingPolicy;
use App\Modules\Booking\Support\BookingCode;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Catalog\Support\Rupiah;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Semua kolom diisi service lewat forceFill (tidak ada mass assignment).
 */
#[UseFactory(BookingFactory::class)]
#[UsePolicy(BookingPolicy::class)]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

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
            'status' => BookingStatus::class,
            'status_before_dispute' => BookingStatus::class,
            'dispute_outcome' => DisputeOutcome::class,
            'client_id' => 'integer',
            'architect_id' => 'integer',
            'service_id' => 'integer',
            'design_id' => 'integer',
            'land_area' => 'integer',
            'building_area' => 'integer',
            'budget' => 'integer',
            'offer_amount' => 'integer',
            'offer_duration_days' => 'integer',
            'responded_at' => 'datetime',
            'offer_accepted_at' => 'datetime',
            'started_at' => 'datetime',
            'completion_requested_at' => 'datetime',
            'settlement_paid_at' => 'datetime',
            'completion_confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'disputed_at' => 'datetime',
            'dispute_resolved_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function disputer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disputed_by');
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
     * @return BelongsTo<Design, $this>
     */
    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class, 'design_id');
    }

    /**
     * @param  Builder<Booking>  $query
     */
    public function scopeForClient(Builder $query, User $client): void
    {
        $query->where('client_id', $client->id);
    }

    /**
     * @param  Builder<Booking>  $query
     */
    public function scopeForArchitect(Builder $query, ArchitectProfile $profile): void
    {
        $query->where('architect_id', $profile->id);
    }

    /**
     * @param  Builder<Booking>  $query
     */
    public function scopeWithStatus(Builder $query, BookingStatus ...$statuses): void
    {
        $query->whereIn('status', array_map(fn (BookingStatus $status) => $status->value, $statuses));
    }

    /**
     * @param  Builder<Booking>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNotIn('status', [BookingStatus::Rejected, BookingStatus::Completed, BookingStatus::Cancelled]);
    }

    public function code(): string
    {
        return BookingCode::for($this->id);
    }

    public function isParticipant(User $user): bool
    {
        if ($this->client_id === $user->id) {
            return true;
        }

        $profileId = $user->architectProfile?->id;

        return $profileId !== null && $this->architect_id === $profileId;
    }

    /**
     * Hanya mengisi kolom status; stempel waktu dan kolom lain diisi service pemanggil.
     */
    public function moveTo(BookingStatus $to): void
    {
        if (! $this->status->canTransitionTo($to)) {
            throw new LogicException("Transisi pesanan {$this->status->value} ke {$to->value} tidak sah.");
        }

        $this->forceFill(['status' => $to]);
    }

    public function offerLabel(): ?string
    {
        return $this->offer_amount === null ? null : Rupiah::format($this->offer_amount);
    }
}
