<?php

namespace App\Modules\AdminDashboard\Http\Controllers\Web;

use App\Modules\AdminDashboard\Http\Requests\PortfolioReviewIndexRequest;
use App\Modules\AdminDashboard\Http\Requests\RejectPortfolioRequest;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Services\PortfolioReviewService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortfolioReviewController extends Controller
{
    public function __construct(private readonly PortfolioReviewService $reviewService) {}

    public function index(PortfolioReviewIndexRequest $request): View
    {
        // Di web, tab default adalah antrean "Menunggu".
        $current = $request->statusParam(PortfolioStatus::Pending->value);

        return view('admin-dashboard::portfolios.index', [
            'items' => $this->reviewService->paginateForAdmin($request->search(), PortfolioStatus::tryFrom($current)),
            'counts' => $this->reviewService->countByStatus($request->search()),
            'currentStatus' => $current,
        ]);
    }

    public function show(Portfolio $portfolio): View
    {
        $portfolio->load(['images', 'architectProfile.user', 'reviewer']);

        return view('admin-dashboard::portfolios.show', ['portfolio' => $portfolio]);
    }

    public function approve(Request $request, Portfolio $portfolio): RedirectResponse
    {
        $this->reviewService->approve($portfolio, $request->user());

        return redirect()->route('admin-dashboard.portfolios.show', $portfolio)
            ->with('status', "Portofolio \"{$portfolio->title}\" disetujui dan tampil ke publik jika arsiteknya terverifikasi.");
    }

    public function reject(RejectPortfolioRequest $request, Portfolio $portfolio): RedirectResponse
    {
        $this->reviewService->reject($portfolio, $request->user(), $request->validated('reason'));

        return redirect()->route('admin-dashboard.portfolios.show', $portfolio)
            ->with('status', "Portofolio \"{$portfolio->title}\" ditolak. Alasan dikirim ke arsitek.");
    }
}
