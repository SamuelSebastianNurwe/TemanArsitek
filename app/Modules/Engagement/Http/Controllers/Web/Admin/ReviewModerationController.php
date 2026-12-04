<?php

namespace App\Modules\Engagement\Http\Controllers\Web\Admin;

use App\Modules\Engagement\Enums\ReviewStatus;
use App\Modules\Engagement\Http\Requests\AdminReviewIndexRequest;
use App\Modules\Engagement\Http\Requests\HideReviewRequest;
use App\Modules\Engagement\Services\ReviewModerationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReviewModerationController extends Controller
{
    public function __construct(private readonly ReviewModerationService $moderationService) {}

    public function index(AdminReviewIndexRequest $request): View
    {
        // Di web, tab default adalah ulasan yang sedang tampil.
        $current = $request->statusParam('published');

        return view('engagement::admin.reviews.index', [
            'items' => $this->moderationService->paginateForAdmin($request->search(), ReviewStatus::tryFrom($current), $request->rating()),
            'counts' => $this->moderationService->countByStatus(),
            'currentStatus' => $current,
        ]);
    }

    public function hide(HideReviewRequest $request, int $id): RedirectResponse
    {
        $this->moderationService->hide($this->moderationService->find($id), $request->user(), $request->reason());

        return redirect()->route('engagement.admin.reviews.index')->with('status', 'Ulasan disembunyikan dari publik.');
    }

    public function restore(int $id): RedirectResponse
    {
        $this->moderationService->restore($this->moderationService->find($id));

        return redirect()->route('engagement.admin.reviews.index')->with('status', 'Ulasan dipulihkan.');
    }
}
