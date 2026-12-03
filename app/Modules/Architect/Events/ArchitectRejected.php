<?php

namespace App\Modules\Architect\Events;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final class ArchitectRejected implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly ArchitectProfile $profile,
        public readonly User $admin,
        public readonly string $reason,
    ) {}
}
