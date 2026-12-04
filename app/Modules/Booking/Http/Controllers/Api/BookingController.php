<?php

namespace App\Modules\Booking\Http\Controllers\Api;

use App\Modules\Booking\Http\Requests\ApiBookingIndexRequest;
use App\Modules\Booking\Http\Requests\StoreBookingRequest;
use App\Modules\Booking\Http\Resources\BookingResource;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(ApiBookingIndexRequest $request): AnonymousResourceCollection
    {
        $items = $this->bookings->paginateForClient($request->user(), $request->clientFilter()->value);

        return BookingResource::collection($items)->additional(['message' => 'OK']);
    }

    public function show(Request $request, int $booking): JsonResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('view', $target);

        return response()->json(['message' => 'OK', 'data' => new BookingResource($target)]);
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        $booking = $this->bookings->createByPackage(
            $request->user(),
            $request->serviceId(),
            $request->designId(),
            $request->brief(),
        );
        $booking->load('architectProfile.user');

        return response()->json([
            'message' => 'Pesanan terkirim.',
            'data' => new BookingResource($booking),
        ], 201);
    }
}
