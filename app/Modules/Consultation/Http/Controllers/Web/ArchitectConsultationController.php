<?php

namespace App\Modules\Consultation\Http\Controllers\Web;

use App\Modules\Consultation\Enums\ArchitectInboxFilter;
use App\Modules\Consultation\Http\Requests\ArchitectConsultationIndexRequest;
use App\Modules\Consultation\Http\Requests\RejectConsultationRequest;
use App\Modules\Consultation\Services\ConsultationResponseService;
use App\Modules\Consultation\Services\ConsultationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ArchitectConsultationController extends Controller
{
    public function __construct(
        private readonly ConsultationService $consultations,
        private readonly ConsultationResponseService $responses,
    ) {}

    public function index(ArchitectConsultationIndexRequest $request): View
    {
        $profile = $request->user()->architectProfile()->firstOrFail();
        $filter = $request->filter();

        return view('consultation::architect.index', [
            'items' => $this->consultations->paginateForArchitect($profile, $filter->value),
            'counts' => $this->consultations->countForArchitect($profile),
            'current' => $filter->value,
            'filters' => ArchitectInboxFilter::cases(),
        ]);
    }

    public function accept(Request $request, int $consultation): RedirectResponse
    {
        $target = $this->consultations->findOrFail($consultation);
        Gate::authorize('respond', $target);

        $this->responses->accept($target, $request->user()->architectProfile()->firstOrFail());

        return back()->with('status', 'Pengajuan diterima.');
    }

    public function reject(RejectConsultationRequest $request, int $consultation): RedirectResponse
    {
        $target = $this->consultations->findOrFail($consultation);
        Gate::authorize('respond', $target);

        $this->responses->reject($target, $request->user()->architectProfile()->firstOrFail(), $request->reason());

        return back()->with('status', 'Pengajuan ditolak.');
    }
}
