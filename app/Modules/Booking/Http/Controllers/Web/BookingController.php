<?php

namespace App\Modules\Booking\Http\Controllers\Web;

use App\Modules\Booking\Services\BookingService;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function show(Request $request, int $booking): View
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('view', $target);

        return view('booking::show', [
            'booking' => $target,
            'layout' => match ($request->user()->role) {
                UserRole::Architect => 'shared::layouts.architect',
                UserRole::Admin => 'shared::layouts.admin',
                default => 'shared::layouts.public',
            },
        ]);
    }
}
