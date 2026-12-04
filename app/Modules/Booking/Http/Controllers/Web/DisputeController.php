<?php

namespace App\Modules\Booking\Http\Controllers\Web;

use App\Modules\Booking\Http\Requests\ReasonRequest;
use App\Modules\Booking\Http\Requests\ResolveDisputeRequest;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Booking\Services\DisputeService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DisputeController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly DisputeService $disputes,
    ) {}

    public function store(ReasonRequest $request, int $booking): RedirectResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('dispute', $target);

        $this->disputes->open($target, $request->user(), $request->reason());

        return back()->with('status', 'Sengketa dilaporkan ke admin.');
    }

    public function resolve(ResolveDisputeRequest $request, int $booking): RedirectResponse
    {
        $target = $this->bookings->findWithParties($booking);

        $this->disputes->resolve($target, $request->user(), $request->outcome(), $request->resolution());

        return back()->with('status', 'Keputusan sengketa disimpan.');
    }
}
