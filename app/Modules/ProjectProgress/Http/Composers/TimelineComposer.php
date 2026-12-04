<?php

namespace App\Modules\ProjectProgress\Http\Composers;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use App\Modules\ProjectProgress\Services\ProgressService;
use App\Modules\ProjectProgress\Services\ProjectCompletionService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Menyuplai riwayat progres, persentase terakhir, dan hak memperbarui untuk detail pesanan.
 */
class TimelineComposer
{
    private const NOT_STARTED = [BookingStatus::Pending, BookingStatus::Offered, BookingStatus::AwaitingDownPayment];

    public function __construct(private readonly ProgressService $progress) {}

    public function compose(View $view): void
    {
        /** @var Booking $booking */
        $booking = $view->getData()['booking'];
        $inProgress = $booking->status === BookingStatus::InProgress;
        $latestPercent = $this->progress->latestPercent($booking);
        $canPost = $inProgress && Gate::allows('post', [ProjectProgress::class, $booking]);

        $view->with([
            'timeline' => $this->progress->timeline($booking),
            'latestPercent' => $latestPercent,
            'canPost' => $canPost,
            'canComplete' => $canPost && $latestPercent >= ProjectCompletionService::COMPLETE_PERCENT,
            'notStarted' => in_array($booking->status, self::NOT_STARTED, true),
        ]);
    }
}
