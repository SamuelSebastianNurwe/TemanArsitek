<?php

namespace App\Modules\Engagement\Http\Controllers\Web;

use App\Modules\Engagement\Http\Requests\SaveReviewRequest;
use App\Modules\Engagement\Services\ReviewEligibility;
use App\Modules\Engagement\Services\ReviewService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviews,
        private readonly ReviewEligibility $eligibility,
    ) {}

    public function edit(Request $request, int $architectProfile): View
    {
        $architect = $this->reviews->findVisibleArchitect($architectProfile);

        abort_unless($this->eligibility->canWrite($request->user(), $architect), 403, $this->eligibility->denyMessage());

        return view('engagement::reviews.edit', [
            'architect' => $architect,
            'review' => $this->reviews->findFor($request->user(), $architect),
        ]);
    }

    public function save(SaveReviewRequest $request, int $architectProfile): RedirectResponse
    {
        $architect = $this->reviews->findVisibleArchitect($architectProfile);

        $this->reviews->save($request->user(), $architect, $request->rating(), $request->comment());

        return redirect()
            ->route('architect.public.show', $architect->id)
            ->with('status', 'Ulasan disimpan. Terima kasih!');
    }
}
