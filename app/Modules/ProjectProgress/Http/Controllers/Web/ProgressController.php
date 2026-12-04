<?php

namespace App\Modules\ProjectProgress\Http\Controllers\Web;

use App\Modules\Booking\Models\Booking;
use App\Modules\ProjectProgress\Http\Requests\StoreProgressRequest;
use App\Modules\ProjectProgress\Services\ProgressService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class ProgressController extends Controller
{
    public function __construct(private readonly ProgressService $progress) {}

    public function store(StoreProgressRequest $request, int $booking): RedirectResponse
    {
        $target = Booking::query()->findOrFail($booking);

        $this->progress->post($target, $request->user(), $request->progressData(), $request->attachmentFiles());

        return redirect(route('booking.show', $target).'#progres')->with('status', 'Progres diperbarui.');
    }
}
