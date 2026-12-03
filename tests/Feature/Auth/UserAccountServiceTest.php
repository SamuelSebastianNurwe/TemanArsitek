<?php

namespace Tests\Feature\Auth;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\UserAccountService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAccountServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrations_per_month_fills_empty_months(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15'));
        User::factory()->count(2)->create(['created_at' => '2026-07-10 08:00:00']);
        User::factory()->create(['created_at' => '2026-12-01 00:00:00']);
        User::factory()->create(['created_at' => '2026-05-30 10:00:00']);

        $this->assertSame(
            ['2026-07' => 2, '2026-08' => 0, '2026-09' => 0, '2026-10' => 0, '2026-11' => 0, '2026-12' => 1],
            app(UserAccountService::class)->registrationsPerMonth(6),
        );
    }
}
