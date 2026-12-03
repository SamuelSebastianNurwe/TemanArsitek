<?php

namespace App\Modules\Catalog\Http\Controllers\Web\Admin;

use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Http\Requests\AdminDesignIndexRequest;
use App\Modules\Catalog\Http\Requests\HideDesignRequest;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Services\DesignModerationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DesignModerationController extends Controller
{
    public function __construct(private readonly DesignModerationService $moderationService) {}

    public function index(AdminDesignIndexRequest $request): View
    {
        // Di web, tab default adalah desain yang sedang terbit.
        $current = $request->statusParam(DesignStatus::Published->value);

        return view('catalog::admin.designs.index', [
            'items' => $this->moderationService->paginateForAdmin($request->search(), DesignStatus::tryFrom($current)),
            'counts' => $this->moderationService->countByStatus($request->search()),
            'currentStatus' => $current,
        ]);
    }

    public function show(Design $design): View
    {
        $design->load(['images', 'category', 'architectProfile.user', 'hider']);

        return view('catalog::admin.designs.show', ['design' => $design]);
    }

    public function hide(HideDesignRequest $request, Design $design): RedirectResponse
    {
        $this->moderationService->hide($design, $request->user(), $request->reason());

        return redirect()->route('catalog.admin.designs.show', $design)
            ->with('status', "Desain \"{$design->title}\" disembunyikan dari publik.");
    }

    public function restore(Design $design): RedirectResponse
    {
        $this->moderationService->restore($design);

        return redirect()->route('catalog.admin.designs.show', $design)
            ->with('status', "Desain \"{$design->title}\" dipulihkan.");
    }
}
