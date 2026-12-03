<?php

namespace App\Modules\AdminDashboard\Http\Controllers\Web;

use App\Modules\AdminDashboard\Services\DashboardService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function __invoke(): View
    {
        return view('admin-dashboard::dashboard', $this->dashboard->summary());
    }
}
