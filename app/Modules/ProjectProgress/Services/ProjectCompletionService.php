<?php

namespace App\Modules\ProjectProgress\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\BookingLifecycleService;
use Illuminate\Validation\ValidationException;

/**
 * Arsitek mengajukan pekerjaan selesai; syaratnya progres terakhir sudah 100%.
 */
class ProjectCompletionService
{
    public const COMPLETE_PERCENT = 100;

    public function __construct(
        private readonly ProgressService $progress,
        private readonly BookingLifecycleService $lifecycle,
    ) {}

    /**
     * @throws ValidationException key `percent` bila progres belum 100%, `status` bila proyek tidak dikerjakan
     */
    public function request(Booking $booking, User $architect): Booking
    {
        if ($this->progress->latestPercent($booking) < self::COMPLETE_PERCENT) {
            throw ValidationException::withMessages(['percent' => 'Unggah pembaruan progres 100% sebelum mengajukan selesai.']);
        }

        return $this->lifecycle->requestCompletion($booking, $architect->architectProfile()->firstOrFail());
    }
}
