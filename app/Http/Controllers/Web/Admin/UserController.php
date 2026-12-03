<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\UserStatus;
use App\Http\Requests\Admin\ChangeUserStatusRequest;
use App\Http\Requests\Admin\UserIndexRequest;
use App\Models\User;
use App\Modules\Shared\Http\Controllers\Controller;
use App\Services\UserAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserAccountService $accountService) {}

    public function index(UserIndexRequest $request): View
    {
        return view('admin.users.index', [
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
