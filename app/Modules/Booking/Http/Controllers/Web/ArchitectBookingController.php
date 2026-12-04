<?php

namespace App\Modules\Booking\Http\Controllers\Web;

use App\Modules\Booking\Enums\ArchitectBookingFilter;
use App\Modules\Booking\Http\Requests\ArchitectBookingIndexRequest;
use App\Modules\Booking\Http\Requests\ReasonRequest;
use App\Modules\Booking\Http\Requests\SendOfferRequest;
use App\Modules\Booking\Services\BookingResponseService;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ArchitectBookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly BookingResponseService $responses,
    ) {}

    public function index(ArchitectBookingIndexRequest $request): View
    {
        $profile = $request->user()->architectProfile()->firstOrFail();
        $filter = $request->filter();

        return view('booking::architect.index', [
            'items' => $this->bookings->paginateForArchitect($profile, $filter->value),
            'counts' => $this->bookings->countForArchitect($profile),
            'current' => $filter->value,
            'filters' => ArchitectBookingFilter::cases(),
        ]);
    }

    public function sendOffer(SendOfferRequest $request, int $booking): RedirectResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('respond', $target);

        $this->responses->sendOffer(
            $target,
            $request->user()->architectProfile()->firstOrFail(),
            $request->amount(),
            $request->scope(),
            $request->durationDays(),
        );

        return back()->with('status', 'Penawaran terkirim.');
    }

    public function reject(ReasonRequest $request, int $booking): RedirectResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('respond', $target);

        $this->responses->reject($target, $request->user()->architectProfile()->firstOrFail(), $request->reason());

        return back()->with('status', 'Pesanan ditolak.');
    }
}
