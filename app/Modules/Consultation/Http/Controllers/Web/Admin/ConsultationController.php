<?php

namespace App\Modules\Consultation\Http\Controllers\Web\Admin;

use App\Modules\Consultation\Http\Requests\AdminConsultationIndexRequest;
use App\Modules\Consultation\Services\AdminConsultationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\View\View;

class ConsultationController extends Controller
{
    public function __construct(private readonly AdminConsultationService $consultations) {}

    public function index(AdminConsultationIndexRequest $request): View
    {
        return view('consultation::admin.index', [
            'items' => $this->consultations->paginate($request->search(), $request->status()),
            'counts' => $this->consultations->countByStatus($request->search()),
            'statuses' => $this->consultations->tabStatuses(),
            'current' => $request->statusParam(),
        ]);
    }
}
