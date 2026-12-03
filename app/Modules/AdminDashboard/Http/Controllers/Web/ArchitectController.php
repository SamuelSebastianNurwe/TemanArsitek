<?php

namespace App\Modules\AdminDashboard\Http\Controllers\Web;

use App\Modules\AdminDashboard\Http\Requests\ArchitectIndexRequest;
use App\Modules\AdminDashboard\Http\Requests\RejectArchitectRequest;
use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\VerificationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArchitectController extends Controller
{
    public function __construct(private readonly VerificationService $verificationService) {}

    public function index(ArchitectIndexRequest $request): View
    {
        // Di web, tab default adalah antrean "Menunggu".
        $current = $request->statusParam(VerificationStatus::Pending->value);

        return view('admin-dashboard::architects.index', [
            'profiles' => $this->verificationService->paginateForAdmin($request->search(), VerificationStatus::tryFrom($current)),
            'counts' => $this->verificationService->countByStatus($request->search()),
            'currentStatus' => $current,
        ]);
    }

    public function show(ArchitectProfile $architectProfile): View
    {
        $architectProfile->load(['user', 'latestRejection', 'verificationLogs.admin']);

        return view('admin-dashboard::architects.show', ['profile' => $architectProfile]);
    }

    public function approve(Request $request, ArchitectProfile $architectProfile): RedirectResponse
    {
        $this->verificationService->approve($architectProfile, $request->user());

        return redirect()->route('admin.architects.show', $architectProfile)
            ->with('status', "Profil {$architectProfile->user->name} disetujui dan kini tampil ke publik.");
    }

    public function reject(RejectArchitectRequest $request, ArchitectProfile $architectProfile): RedirectResponse
    {
        $this->verificationService->reject($architectProfile, $request->user(), $request->validated('reason'));

        return redirect()->route('admin.architects.show', $architectProfile)
            ->with('status', "Profil {$architectProfile->user->name} ditolak. Alasan dikirim ke arsitek.");
    }
}
