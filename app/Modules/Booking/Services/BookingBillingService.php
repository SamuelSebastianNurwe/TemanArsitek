<?php

namespace App\Modules\Booking\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Contracts\BookingBilling;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingBillingService implements BookingBilling
{
    public function find(int $bookingId): ?Booking
    {
        return Booking::query()->find($bookingId);
    }

    public function markDownPaymentPaid(int $bookingId): Booking
    {
        return DB::transaction(function () use ($bookingId) {
            $locked = $this->lockInStatus($bookingId, BookingStatus::AwaitingDownPayment, 'Pesanan ini tidak sedang menunggu DP.');
            $locked->moveTo(BookingStatus::InProgress);
            $locked->forceFill(['started_at' => now()])->save();

            return $locked;
        });
    }

    public function markSettlementPaid(int $bookingId): Booking
    {
        return DB::transaction(function () use ($bookingId) {
            $locked = $this->lockInStatus($bookingId, BookingStatus::AwaitingSettlement, 'Pesanan ini tidak sedang menunggu pelunasan.');
            $locked->moveTo(BookingStatus::AwaitingConfirmation);
            $locked->forceFill(['settlement_paid_at' => now()])->save();

            return $locked;
        });
    }

    public function isOnHold(int $bookingId): bool
    {
        return Booking::query()
            ->whereKey($bookingId)
            ->where('status', BookingStatus::Disputed)
            ->exists();
    }

    public function dueForClient(User $client): Collection
    {
        return Booking::query()
            ->forClient($client)
            ->withStatus(BookingStatus::AwaitingDownPayment, BookingStatus::AwaitingSettlement)
            ->with('architectProfile.user')
            ->orderBy('id')
            ->get();
    }

    private function lockInStatus(int $bookingId, BookingStatus $expected, string $message): Booking
    {
        $locked = Booking::query()->lockForUpdate()->find($bookingId);

        if ($locked === null || $locked->status !== $expected) {
            throw ValidationException::withMessages(['status' => $message]);
        }

        return $locked;
    }
}
