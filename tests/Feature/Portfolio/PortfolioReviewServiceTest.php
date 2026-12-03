<?php

namespace Tests\Feature\Portfolio;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Events\PortfolioApproved;
use App\Modules\Portfolio\Events\PortfolioRejected;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Services\PortfolioReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PortfolioReviewServiceTest extends TestCase
{
    use RefreshDatabase;

    private const REASON = 'Foto kurang jelas dan beberapa gambar buram.';

    private function service(): PortfolioReviewService
    {
        return app(PortfolioReviewService::class);
    }

    public function test_approve_sets_review_fields_and_dispatches_event(): void
    {
        Event::fake([PortfolioApproved::class, PortfolioRejected::class]);
        $admin = User::factory()->admin()->create();
        $portfolio = Portfolio::factory()->pending()->create();

        $result = $this->service()->approve($portfolio, $admin);

        $this->assertSame(PortfolioStatus::Approved, $result->status);
        $this->assertSame($admin->id, $result->reviewed_by);
        $this->assertNotNull($result->reviewed_at);
        $this->assertNull($result->rejection_reason);
        Event::assertDispatched(PortfolioApproved::class, fn ($e) => $e->portfolio->is($portfolio) && $e->admin->is($admin));
        Event::assertNotDispatched(PortfolioRejected::class);
    }

    public function test_reject_stores_reason_and_dispatches_event(): void
    {
        Event::fake([PortfolioApproved::class, PortfolioRejected::class]);
        $admin = User::factory()->admin()->create();
        $portfolio = Portfolio::factory()->pending()->create();

        $result = $this->service()->reject($portfolio, $admin, self::REASON);

        $this->assertSame(PortfolioStatus::Rejected, $result->status);
        $this->assertSame(self::REASON, $result->rejection_reason);
        $this->assertSame($admin->id, $result->reviewed_by);
        $this->assertNotNull($result->reviewed_at);
        Event::assertDispatched(PortfolioRejected::class, fn ($e) => $e->portfolio->is($portfolio)
            && $e->admin->is($admin)
            && $e->reason === self::REASON);
        Event::assertNotDispatched(PortfolioApproved::class);
    }

    public function test_only_pending_can_be_decided(): void
    {
        $admin = User::factory()->admin()->create();
        $approved = Portfolio::factory()->approved($admin)->create();
        $rejected = Portfolio::factory()->rejected(self::REASON, $admin)->create();
        $reviewedAt = [$approved->reviewed_at->toDateTimeString(), $rejected->reviewed_at->toDateTimeString()];
        Event::fake([PortfolioApproved::class, PortfolioRejected::class]);
        $this->travel(5)->minutes();

        foreach ([$approved, $rejected] as $portfolio) {
            foreach ([
                fn () => $this->service()->approve($portfolio, $admin),
                fn () => $this->service()->reject($portfolio, $admin, self::REASON),
            ] as $attempt) {
                try {
                    $attempt();
                    $this->fail('ValidationException expected.');
                } catch (ValidationException $e) {
                    $this->assertArrayHasKey('status', $e->errors());
                }
            }
        }

        Event::assertNothingDispatched();
        $this->assertSame($reviewedAt[0], $approved->fresh()->reviewed_at->toDateTimeString());
        $this->assertSame($reviewedAt[1], $rejected->fresh()->reviewed_at->toDateTimeString());
    }

    public function test_second_decision_on_same_portfolio_fails(): void
    {
        Event::fake([PortfolioApproved::class, PortfolioRejected::class]);
        $admin = User::factory()->admin()->create();
        $portfolio = Portfolio::factory()->pending()->create();
        $stale = Portfolio::find($portfolio->id);

        $this->service()->approve($portfolio, $admin);

        try {
            $this->service()->reject($stale, $admin, self::REASON);
            $this->fail('ValidationException expected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        $this->assertSame(PortfolioStatus::Approved, $portfolio->fresh()->status);
        Event::assertDispatchedTimes(PortfolioApproved::class, 1);
        Event::assertNotDispatched(PortfolioRejected::class);
    }

    public function test_paginate_for_admin_orders_pending_first_and_searches(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = ArchitectProfile::factory()->verified()->create();
        $other = ArchitectProfile::factory()->verified()->create();
        $owner->user->update(['name' => 'Budi Santoso']);
        $approved = Portfolio::factory()->approved($admin)->create(['architect_id' => $other->id, 'title' => 'Rumah Disetujui']);
        $newer = Portfolio::factory()->pending()->create(['architect_id' => $owner->id, 'submitted_at' => now()->subDay(), 'title' => 'Pending Baru']);
        $older = Portfolio::factory()->pending()->create(['architect_id' => $owner->id, 'submitted_at' => now()->subDays(3), 'title' => 'Pending Lama']);

        $page = $this->service()->paginateForAdmin(null, null);

        $this->assertSame([$older->id, $newer->id, $approved->id], $page->pluck('id')->all());
        $this->assertTrue($page->first()->relationLoaded('architectProfile'));
        $this->assertNotNull($page->first()->images_count);

        $byName = $this->service()->paginateForAdmin('Budi', null);
        $this->assertEqualsCanonicalizing([$older->id, $newer->id], $byName->pluck('id')->all());

        $byStatus = $this->service()->paginateForAdmin(null, PortfolioStatus::Approved);
        $this->assertSame([$approved->id], $byStatus->pluck('id')->all());

        $this->assertCount(0, $this->service()->paginateForAdmin('%', null)->items());
    }

    public function test_count_by_status(): void
    {
        $admin = User::factory()->admin()->create();
        $architect = ArchitectProfile::factory()->verified()->create();
        Portfolio::factory()->count(2)->pending()->create(['architect_id' => $architect->id]);
        Portfolio::factory()->approved($admin)->create(['architect_id' => $architect->id]);

        $this->assertSame(
            ['pending' => 2, 'approved' => 1, 'rejected' => 0, 'all' => 3],
            $this->service()->countByStatus(null),
        );
    }

    public function test_oldest_pending_limits_and_orders(): void
    {
        $admin = User::factory()->admin()->create();
        $architect = ArchitectProfile::factory()->verified()->create();
        $newest = Portfolio::factory()->pending()->create(['architect_id' => $architect->id, 'submitted_at' => now()->subDay()]);
        $oldest = Portfolio::factory()->pending()->create(['architect_id' => $architect->id, 'submitted_at' => now()->subDays(5)]);
        $middle = Portfolio::factory()->pending()->create(['architect_id' => $architect->id, 'submitted_at' => now()->subDays(2)]);
        Portfolio::factory()->approved($admin)->create(['architect_id' => $architect->id, 'submitted_at' => now()->subDays(9)]);

        $result = $this->service()->oldestPending(2);

        $this->assertSame([$oldest->id, $middle->id], $result->pluck('id')->all());
        $this->assertTrue($result->first()->relationLoaded('architectProfile'));
        $this->assertNotContains($newest->id, $result->pluck('id')->all());
    }
}
