<?php

namespace Tests\Feature\AdminDashboard;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/admin-dashboard/stats';

    private function tokenFor(User $user): string
    {
        return app(AuthService::class)->issueApiToken($user);
    }

    public function test_stats_match_database(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = ArchitectProfile::factory()->pending()->create();
        Portfolio::factory()->count(2)->create(['architect_id' => $profile->id]);
        Portfolio::factory()->approved($admin)->create(['architect_id' => $profile->id]);

        $this->withToken($this->tokenFor($admin))->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('message', 'OK')
            ->assertJsonPath('data.users.all', 2)
            ->assertJsonPath('data.users.architect', 1)
            ->assertJsonPath('data.architects.pending', 1)
            ->assertJsonPath('data.portfolios.pending', 2)
            ->assertJsonPath('data.portfolios.approved', 1)
            ->assertJsonCount(6, 'data.registrations')
            ->assertJsonPath('data.registrations.5.month', now()->format('Y-m'))
            ->assertJsonCount(3, 'data.queue')
            ->assertJsonPath('data.queue.0.type', 'architect')
            ->assertJsonStructure(['data' => ['queue' => [['type', 'type_label', 'name', 'submitted_at', 'id']]]]);
    }

    public function test_401_without_token(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
    }

    public function test_403_for_client_and_architect(): void
    {
        $this->withToken($this->tokenFor(User::factory()->client()->create()))->getJson(self::URL)->assertForbidden();
        $this->withToken($this->tokenFor(User::factory()->architect()->create()))->getJson(self::URL)->assertForbidden();
    }
}
