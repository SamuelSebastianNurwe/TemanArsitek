<?php

namespace App\Modules\Booking\Http\Controllers\Web;

use App\Modules\Booking\Enums\BookingFilter;
use App\Modules\Booking\Http\Requests\BookingIndexRequest;
use App\Modules\Booking\Http\Requests\StoreBookingRequest;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientBookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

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
}
