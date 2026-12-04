<?php

namespace App\Modules\Engagement\Http\Controllers\Web;

use App\Modules\Engagement\Services\ReviewService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\View\View;

class PublicReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(int $architectProfile): View
    {
        $architect = $this->reviews->findVisibleArchitect($architectProfile);

        return view('engagement::reviews.index', [
            'architect' => $architect,
            'summary' => $this->reviews->summaryFor($architect),
            'reviews' => $this->reviews->paginatePublished($architect),
        ]);
    }
}
