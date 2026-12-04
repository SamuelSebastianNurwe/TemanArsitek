<?php

namespace App\Modules\Booking\Http\Controllers\Web;

use App\Modules\Booking\Enums\BookingFilter;
use App\Modules\Booking\Http\Requests\BookingIndexRequest;
use App\Modules\Booking\Http\Requests\DeclineOfferRequest;
use App\Modules\Booking\Http\Requests\ReasonRequest;
use App\Modules\Booking\Http\Requests\StoreBookingRequest;
use App\Modules\Booking\Services\BookingLifecycleService;
use App\Modules\Booking\Services\BookingResponseService;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClientBookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly BookingResponseService $responses,
        private readonly BookingLifecycleService $lifecycle,
    ) {}

    public function index(BookingIndexRequest $request): View
    {
        $filter = $request->filter();

        return view('booking::client.index', [
            'items' => $this->bookings->paginateForClient($request->user(), $filter->value),
            'counts' => $this->bookings->countForClient($request->user()),
            'current' => $filter->value,
            'filters' => BookingFilter::cases(),
        ]);
    }

    public function create(Request $request, int $architectProfile): View
    {
        $profile = $this->bookings->visibleArchitectOrFail($architectProfile);
        $designId = $request->integer('desain') ?: (int) $request->old('design_id') ?: null;

        return view('booking::client.create', [
            'architect' => $profile,
            'packages' => $this->bookings->projectPackages($profile),
            'design' => $this->bookings->selectableDesign($profile, $designId),
            'selectedPackage' => (string) ($request->old('service_id') ?? $request->query('paket', '')),
        ]);
    }

    public function store(StoreBookingRequest $request, int $architectProfile): RedirectResponse
    {
        $profile = $this->bookings->visibleArchitectOrFail($architectProfile);
        $package = $this->bookings->findPackage($request->serviceId());
        $design = $this->bookings->findDesign($request->designId());

        $booking = $this->bookings->create($request->user(), $profile, $package, $design, $request->brief());

        return redirect()
            ->route('booking.show', $booking)
            ->with('status', 'Pesanan terkirim. Arsitek akan menanggapi pesanan Anda.');
    }

    public function acceptOffer(Request $request, int $booking): RedirectResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('decideOffer', $target);

        $this->responses->acceptOffer($target, $request->user());

        return back()->with('status', 'Penawaran disetujui. Silakan bayar DP.');
    }

    public function declineOffer(DeclineOfferRequest $request, int $booking): RedirectResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('decideOffer', $target);

        $this->responses->declineOffer($target, $request->user(), $request->reason());

        return back()->with('status', 'Penawaran ditolak.');
    }

    public function cancel(ReasonRequest $request, int $booking): RedirectResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('cancel', $target);

        $this->responses->cancel($target, $request->user(), $request->reason());

        return back()->with('status', 'Pesanan dibatalkan.');
    }

    public function confirmCompletion(Request $request, int $booking): RedirectResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('confirmCompletion', $target);

        $this->lifecycle->confirmCompletion($target, $request->user());

        return back()->with('status', 'Pekerjaan dikonfirmasi selesai. Terima kasih!');
    }

    public function requestRevision(ReasonRequest $request, int $booking): RedirectResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('confirmCompletion', $target);

        $this->lifecycle->requestRevision($target, $request->user(), $request->reason());

        return back()->with('status', 'Permintaan revisi terkirim.');
    }
}
