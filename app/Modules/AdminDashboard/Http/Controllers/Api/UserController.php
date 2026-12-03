<?php

namespace App\Modules\AdminDashboard\Http\Controllers\Api;

use App\Modules\AdminDashboard\Http\Requests\ChangeUserStatusRequest;
use App\Modules\AdminDashboard\Http\Requests\UserIndexRequest;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Http\Resources\UserResource;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\UserAccountService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function __construct(private readonly UserAccountService $accountService) {}

    public function index(UserIndexRequest $request): AnonymousResourceCollection
    {
        $users = $this->accountService->paginateForAdmin($request->search(), $request->role(), $request->status());

        return UserResource::collection($users)->additional(['message' => 'OK']);
    }

    public function updateStatus(ChangeUserStatusRequest $request, User $user): JsonResponse
    {
        Gate::authorize('changeStatus', $user);

        $user = $this->accountService->changeStatus($user, $request->status());
        $verb = $user->status === UserStatus::Active ? 'diaktifkan' : 'dinonaktifkan';

        return response()->json(['message' => "Akun {$user->name} {$verb}.", 'data' => new UserResource($user)]);
    }
}
