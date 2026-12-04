<?php

namespace App\Modules\ProjectProgress\Http\Controllers\Web;

use App\Modules\Booking\Models\Booking;
use App\Modules\ProjectProgress\Http\Requests\StoreProgressRequest;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use App\Modules\ProjectProgress\Services\ProgressService;
use App\Modules\ProjectProgress\Services\ProjectCompletionService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProgressController extends Controller
{
    public function __construct(
        private readonly ProgressService $progress,
        private readonly ProjectCompletionService $completion,
    ) {}

    public function store(StoreProgressRequest $request, int $booking): RedirectResponse
    {
        $target = Booking::query()->findOrFail($booking);

        $this->progress->post($target, $request->user(), $request->progressData(), $request->attachmentFiles());

        return redirect(route('booking.show', $target).'#progres')->with('status', 'Progres diperbarui.');
    }

    public function complete(Request $request, int $booking): RedirectResponse
    {
        $target = Booking::query()->findOrFail($booking);
        Gate::authorize('post', [ProjectProgress::class, $target]);

        $this->completion->request($target, $request->user());

        return redirect(route('booking.show', $target).'#progres')->with('status', 'Pengajuan selesai terkirim ke klien.');
    }
}
