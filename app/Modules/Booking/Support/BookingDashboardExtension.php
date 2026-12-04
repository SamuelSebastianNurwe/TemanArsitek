<?php

namespace App\Modules\Booking\Support;

use App\Modules\AdminDashboard\Contracts\DashboardExtension;
use App\Modules\AdminDashboard\Services\DashboardQueueItem;
use App\Modules\AdminDashboard\Services\DashboardStat;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\BookingQueryService;

class BookingDashboardExtension implements DashboardExtension
{
    public const QUEUE_TYPE = 'dispute';

    private const RUNNING_STATUSES = [
        BookingStatus::InProgress,
        BookingStatus::AwaitingSettlement,
        BookingStatus::AwaitingConfirmation,
    ];

    public function __construct(private readonly BookingQueryService $bookings) {}

    public function queueItems(int $limit): array
    {
        return $this->bookings->openDisputes($limit)
            ->map(fn (Booking $booking) => new DashboardQueueItem(
                id: $booking->id,
                type: self::QUEUE_TYPE,
                typeLabel: 'Sengketa: '.$booking->code(),
                name: $booking->client->name,
                city: null,
                photoUrl: null,
                submittedAt: $booking->disputed_at,
                url: route('booking.show', $booking),
            ))
            ->values()
            ->all();
    }

    public function stats(): array
    {
        $counts = $this->bookings->countByStatus();
        $running = array_sum(array_map(fn (BookingStatus $status) => $counts[$status->value], self::RUNNING_STATUSES));

        return [
            new DashboardStat('Pesanan berjalan', (string) $running, 'Dikerjakan atau menunggu pelunasan', route('booking.admin.index')),
            new DashboardStat(
                'Sengketa terbuka',
                (string) $counts[BookingStatus::Disputed->value],
                'Perlu keputusan admin',
                route('booking.admin.index', ['status' => BookingStatus::Disputed->value]),
            ),
        ];
    }
}
