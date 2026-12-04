<?php

namespace App\Modules\Booking\Http\Controllers\Api;

use App\Modules\Booking\Http\Requests\ApiBookingIndexRequest;
use App\Modules\Booking\Http\Requests\DeclineOfferRequest;
use App\Modules\Booking\Http\Requests\ReasonRequest;
use App\Modules\Booking\Http\Requests\SendOfferRequest;
use App\Modules\Booking\Http\Requests\StoreBookingRequest;
use App\Modules\Booking\Http\Resources\BookingResource;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\BookingLifecycleService;
use App\Modules\Booking\Services\BookingQueryService;
use App\Modules\Booking\Services\BookingResponseService;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Payment\Http\Resources\PayableResource;
use App\Modules\Payment\Http\Resources\PaymentResource;
use App\Modules\ProjectProgress\Http\Resources\ProjectProgressResource;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly BookingQueryService $queries,
        private readonly BookingResponseService $responses,
        private readonly BookingLifecycleService $lifecycle,
    ) {}

    public function index(ApiBookingIndexRequest $request): AnonymousResourceCollection
    {
        $items = match (true) {
            $request->isAdmin() => $this->queries->paginateForAdmin($request->adminStatus(), null),
            $request->isArchitect() => $this->bookings->paginateForArchitect($request->user()->architectProfile()->firstOrFail(), $request->architectFilter()->value),
            default => $this->bookings->paginateForClient($request->user(), $request->clientFilter()->value),
        };

        return BookingResource::collection($items)->additional(['message' => 'OK']);
    }

    public function accept(SendOfferRequest $request, int $booking): JsonResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('respond', $target);

        $updated = $this->responses->sendOffer(
            $target,
            $request->user()->architectProfile()->firstOrFail(),
            $request->amount(),
            $request->scope(),
            $request->durationDays(),
        );

        return $this->respond($updated, 'Penawaran terkirim.');
    }

    public function reject(ReasonRequest $request, int $booking): JsonResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('respond', $target);

        $updated = $this->responses->reject($target, $request->user()->architectProfile()->firstOrFail(), $request->reason());

        return $this->respond($updated, 'Pesanan ditolak.');
    }

    public function acceptOffer(Request $request, int $booking): JsonResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('decideOffer', $target);

        return $this->respond($this->responses->acceptOffer($target, $request->user()), 'Penawaran disetujui. Silakan bayar DP.');
    }

    public function declineOffer(DeclineOfferRequest $request, int $booking): JsonResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('decideOffer', $target);

        return $this->respond($this->responses->declineOffer($target, $request->user(), $request->reason()), 'Penawaran ditolak.');
    }

    public function cancel(ReasonRequest $request, int $booking): JsonResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('cancel', $target);

        return $this->respond($this->responses->cancel($target, $request->user(), $request->reason()), 'Pesanan dibatalkan.');
    }

    public function confirmCompletion(Request $request, int $booking): JsonResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('confirmCompletion', $target);

        return $this->respond($this->lifecycle->confirmCompletion($target, $request->user()), 'Pekerjaan dikonfirmasi selesai. Terima kasih!');
    }

    public function requestRevision(ReasonRequest $request, int $booking): JsonResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('confirmCompletion', $target);

        return $this->respond($this->lifecycle->requestRevision($target, $request->user(), $request->reason()), 'Permintaan revisi terkirim.');
    }

    private function respond(Booking $booking, string $message): JsonResponse
    {
        $booking->load(['client', 'architectProfile.user']);

        return response()->json(['message' => $message, 'data' => new BookingResource($booking)]);
    }

    public function show(Request $request, int $booking): JsonResponse
    {
        $target = $this->bookings->findWithParties($booking);
        Gate::authorize('view', $target);

        $summary = $this->queries->apiSummary($target);

        return response()->json(['message' => 'OK', 'data' => [
            ...(new BookingResource($target))->resolve($request),
            'payments' => PaymentResource::collection($summary['payments'])->resolve($request),
            'bill' => (new PayableResource($summary['bill']))->resolve($request),
            'progress' => [
                'latest_percent' => $summary['latestPercent'],
                'updates' => ProjectProgressResource::collection($summary['updates'])->resolve($request),
            ],
        ]]);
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
