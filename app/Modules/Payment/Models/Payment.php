<?php

namespace App\Modules\Payment\Models;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Support\BookingCode;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Payment\Database\Factories\PaymentFactory;
use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStage;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Policies\PaymentPolicy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * Semua kolom diisi service lewat forceFill (tidak ada mass assignment).
 */
#[UseFactory(PaymentFactory::class)]
#[UsePolicy(PaymentPolicy::class)]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    private const REFERENCE_DIGITS = 6;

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
            'stage' => PaymentStage::class,
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'booking_id' => 'integer',
            'consultation_id' => 'integer',
            'client_id' => 'integer',
            'architect_id' => 'integer',
            'transferred_on' => 'date',
            'reviewed_at' => 'datetime',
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
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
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
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasOne<Payout, $this>
     */
    public function payout(): HasOne
    {
        return $this->hasOne(Payout::class);
    }

    /**
     * @param  Builder<Payment>  $query
     */
    public function scopeWithStatus(Builder $query, PaymentStatus ...$statuses): void
    {
        $query->whereIn('status', array_map(fn (PaymentStatus $status) => $status->value, $statuses));
    }

    /**
     * @param  Builder<Payment>  $query
     */
    public function scopeForSource(Builder $query, PayableType $type, int $id): void
    {
        $query->where($type->value.'_id', $id);
    }

    /**
     * @param  Builder<Payment>  $query
     */
    public function scopeStage(Builder $query, PaymentStage $stage): void
    {
        $query->where('stage', $stage->value);
    }

    /**
     * @throws LogicException bila sumber tidak tepat satu
     */
    public function payableType(): PayableType
    {
        return match (true) {
            $this->booking_id !== null && $this->consultation_id === null => PayableType::Booking,
            $this->consultation_id !== null && $this->booking_id === null => PayableType::Consultation,
            default => throw new LogicException('Pembayaran harus terkait tepat satu pesanan atau konsultasi.'),
        };
    }

    public function sourceId(): int
    {
        return match ($this->payableType()) {
            PayableType::Booking => $this->booking_id,
            PayableType::Consultation => $this->consultation_id,
        };
    }

    public function reference(): string
    {
        return self::referenceFor($this->payableType(), $this->sourceId());
    }

    public static function referenceFor(PayableType $type, int $id): string
    {
        return match ($type) {
            PayableType::Booking => BookingCode::for($id),
            PayableType::Consultation => config('teman_arsitek.payment.consultation_code_prefix')
                .'-'.str_pad((string) $id, self::REFERENCE_DIGITS, '0', STR_PAD_LEFT),
        };
    }
}
