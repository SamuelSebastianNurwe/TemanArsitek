<?php

namespace App\Modules\AdminDashboard\Http\Controllers\Web;

use App\Modules\AdminDashboard\Http\Requests\ChangeUserStatusRequest;
use App\Modules\AdminDashboard\Http\Requests\UserIndexRequest;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\UserAccountService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserAccountService $accountService) {}

    public function index(UserIndexRequest $request): View
    {
        return view('admin-dashboard::users.index', [
            'users' => $this->accountService->paginateForAdmin($request->search(), $request->role(), $request->status()),
            'counts' => $this->accountService->countByRole($request->search()),
            'currentRole' => $request->role()?->value,
        ]);
    }

    public function updateStatus(ChangeUserStatusRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('changeStatus', $user);

        $user = $this->accountService->changeStatus($user, $request->status());
        $verb = $user->status === UserStatus::Active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Akun {$user->name} {$verb}.");
    }
}
