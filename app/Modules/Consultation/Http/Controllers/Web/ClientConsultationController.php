<?php

namespace App\Modules\Consultation\Http\Controllers\Web;

use App\Modules\Consultation\Enums\ConsultationFilter;
use App\Modules\Consultation\Http\Requests\ConsultationIndexRequest;
use App\Modules\Consultation\Http\Requests\RequestConsultationRequest;
use App\Modules\Consultation\Services\ConsultationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClientConsultationController extends Controller
{
    public function __construct(private readonly ConsultationService $consultations) {}

    public function index(ConsultationIndexRequest $request): View
    {
        $filter = $request->filter();

        return view('consultation::client.index', [
            'items' => $this->consultations->paginateForClient($request->user(), $filter->value),
            'counts' => $this->consultations->countsForClient($request->user()),
            'current' => $filter->value,
            'filters' => ConsultationFilter::cases(),
        ]);
    }

    public function create(int $architect): View
    {
        $profile = $this->consultations->visibleArchitectOrFail($architect);

        return view('consultation::client.create', [
            'architect' => $profile,
            'packages' => $this->consultations->consultationPackages($profile),
            'requirePayment' => (bool) config('teman_arsitek.consultation.require_payment'),
        ]);
    }

    public function store(RequestConsultationRequest $request, int $architect): RedirectResponse
    {
        $profile = $this->consultations->visibleArchitectOrFail($architect);
        $package = $this->consultations->findPackage($request->serviceId());

        $this->consultations->request($request->user(), $profile, $package, $request->topic(), $request->message());

        // Task 6 mengalihkan ke consultation.show.
        return redirect()
            ->route('consultation.client.index')
            ->with('status', 'Pengajuan konsultasi terkirim. Arsitek akan menanggapi pengajuan Anda.');
    }

    public function cancel(Request $request, int $consultation): RedirectResponse
    {
        $target = $this->consultations->findOrFail($consultation);
        Gate::authorize('cancel', $target);

        $this->consultations->cancel($target, $request->user());

        return back()->with('status', 'Konsultasi dibatalkan.');
    }
}
