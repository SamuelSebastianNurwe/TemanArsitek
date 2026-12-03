<?php

namespace App\Modules\Portfolio\Events;

use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final class PortfolioApproved implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly Portfolio $portfolio,
        public readonly User $admin,
    ) {}
}
