<?php

namespace Tests\Feature\AdminDashboard;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioReviewApiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/admin-dashboard/portfolios';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function asAdmin(): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($this->admin));
    }

    public function test_index_paginates_and_filters(): void
    {
        Portfolio::factory()->count(11)->create();
        Portfolio::factory()->approved($this->admin)->create();

        $this->asAdmin()->getJson(self::BASE.'?status=pending')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 11)
            ->assertJsonPath('message', 'OK');

        $this->asAdmin()->getJson(self::BASE)->assertJsonPath('meta.total', 12);
        $this->asAdmin()->getJson(self::BASE.'?status=approved')->assertJsonPath('meta.total', 1);
        $this->asAdmin()->getJson(self::BASE.'?status=bogus')->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_show_includes_images_and_architect(): void
    {
        $portfolio = Portfolio::factory()->withImages(2)->create();

        $this->asAdmin()->getJson(self::BASE."/{$portfolio->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $portfolio->id)
            ->assertJsonCount(2, 'data.images')
            ->assertJsonPath('data.architect.name', $portfolio->architectProfile->user->name);
    }

    public function test_approve_and_reject(): void
    {
        $toApprove = Portfolio::factory()->create();
        $toReject = Portfolio::factory()->create();

        $this->asAdmin()->postJson(self::BASE."/{$toApprove->id}/approve")
            ->assertOk()
            ->assertJsonPath('message', 'Portofolio disetujui.')
            ->assertJsonPath('data.status', 'approved');

        $this->asAdmin()->postJson(self::BASE."/{$toReject->id}/reject", ['reason' => 'Foto buram'])
            ->assertOk()
            ->assertJsonPath('message', 'Portofolio ditolak.')
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Foto buram');
    }

    public function test_reject_without_reason_422(): void
    {
        $portfolio = Portfolio::factory()->create();

        $this->asAdmin()->postJson(self::BASE."/{$portfolio->id}/reject", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason' => 'Alasan penolakan wajib diisi.']);

        $this->assertSame(PortfolioStatus::Pending, $portfolio->fresh()->status);
    }

    public function test_non_pending_422_with_status_error(): void
    {
        $portfolio = Portfolio::factory()->approved($this->admin)->create();

        $this->asAdmin()->postJson(self::BASE."/{$portfolio->id}/approve")
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->asAdmin()->postJson(self::BASE."/{$portfolio->id}/reject", ['reason' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_401_without_token(): void
    {
        $portfolio = Portfolio::factory()->create();

        $this->getJson(self::BASE)->assertUnauthorized();
        $this->getJson(self::BASE."/{$portfolio->id}")->assertUnauthorized();
        $this->postJson(self::BASE."/{$portfolio->id}/approve")->assertUnauthorized();
        $this->postJson(self::BASE."/{$portfolio->id}/reject", ['reason' => 'x'])->assertUnauthorized();
    }

    public function test_403_for_client_and_architect(): void
    {
        $portfolio = Portfolio::factory()->create();
        $architect = ArchitectProfile::factory()->create()->user;

        foreach ([User::factory()->client()->create(), $architect] as $user) {
            $token = app(AuthService::class)->issueApiToken($user);
            $this->withToken($token)->getJson(self::BASE)->assertForbidden();
            $this->withToken($token)->getJson(self::BASE."/{$portfolio->id}")->assertForbidden();
            $this->withToken($token)->postJson(self::BASE."/{$portfolio->id}/approve")->assertForbidden();
            $this->withToken($token)->postJson(self::BASE."/{$portfolio->id}/reject", ['reason' => 'x'])->assertForbidden();
        }
    }

    public function test_list_has_no_n_plus_one(): void
    {
        Portfolio::factory()->withImages(2)->count(3)->create();

        Model::preventLazyLoading();

        try {
            $this->asAdmin()->getJson(self::BASE)->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
