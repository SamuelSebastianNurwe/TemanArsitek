<?php

namespace App\Modules\Booking\Http\Controllers\Web\Admin;

use App\Modules\Booking\Http\Requests\AdminBookingIndexRequest;
use App\Modules\Booking\Services\BookingQueryService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly BookingQueryService $queries) {}

    public function index(AdminBookingIndexRequest $request): View
    {
        return view('booking::admin.index', [
            'items' => $this->queries->paginateForAdmin($request->status(), $request->search()),
            'counts' => $this->queries->countByStatus(),
            'statuses' => $this->queries->adminTabStatuses(),
            'current' => $request->statusParam(),
            'allStatuses' => AdminBookingIndexRequest::ALL_STATUSES,
        ]);
    }
}
