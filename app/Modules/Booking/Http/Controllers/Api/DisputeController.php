<?php

namespace App\Modules\Booking\Http\Controllers\Api;

use App\Modules\Booking\Http\Requests\ReasonRequest;
use App\Modules\Booking\Http\Requests\ResolveDisputeRequest;
use App\Modules\Booking\Http\Resources\BookingResource;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Booking\Services\DisputeService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class DisputeController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly DisputeService $disputes,
    ) {}

    public function store(ReasonRequest $request, int $booking): JsonResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('dispute', $target);

        return $this->respond($this->disputes->open($target, $request->user(), $request->reason()), 'Sengketa dilaporkan ke admin.');
    }

    public function resolve(ResolveDisputeRequest $request, int $booking): JsonResponse
    {
        $target = $this->bookings->findWithParties($booking);

        $resolved = $this->disputes->resolve($target, $request->user(), $request->outcome(), $request->resolution());

        return $this->respond($resolved, 'Keputusan sengketa disimpan.');
    }

    private function respond(Booking $booking, string $message): JsonResponse
    {
        $booking->load(['client', 'architectProfile.user']);

        return response()->json(['message' => $message, 'data' => new BookingResource($booking)]);
    }
}
