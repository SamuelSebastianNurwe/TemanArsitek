<?php

namespace Tests\Feature\Architect;

use App\Modules\Architect\Events\ArchitectRejected;
use App\Modules\Architect\Events\ArchitectVerified;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\VerificationService;
use App\Modules\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VerificationEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_approve_dispatches_architect_verified(): void
    {
        Event::fake([ArchitectVerified::class, ArchitectRejected::class]);
        $profile = ArchitectProfile::factory()->pending()->create();
        $admin = User::factory()->admin()->create();

        app(VerificationService::class)->approve($profile, $admin);

        Event::assertDispatched(ArchitectVerified::class, fn ($e) => $e->profile->is($profile) && $e->admin->is($admin));
        Event::assertNotDispatched(ArchitectRejected::class);
    }

    public function test_reject_dispatches_architect_rejected_with_reason(): void
    {
        Event::fake([ArchitectVerified::class, ArchitectRejected::class]);
        $profile = ArchitectProfile::factory()->pending()->create();
        $admin = User::factory()->admin()->create();

        app(VerificationService::class)->reject($profile, $admin, 'Foto profil belum jelas.');

        Event::assertDispatched(ArchitectRejected::class, fn ($e) => $e->profile->is($profile)
            && $e->admin->is($admin)
            && $e->reason === 'Foto profil belum jelas.');
        Event::assertNotDispatched(ArchitectVerified::class);
    }

    public function test_failed_decision_dispatches_nothing(): void
    {
        Event::fake([ArchitectVerified::class, ArchitectRejected::class]);
        $profile = ArchitectProfile::factory()->draft()->create();
        $admin = User::factory()->admin()->create();

        try {
            app(VerificationService::class)->approve($profile, $admin);
            $this->fail('ValidationException expected.');
        } catch (ValidationException) {
            Event::assertNothingDispatched();
        }
    }

    public function test_oldest_pending_architects(): void
    {
        $newest = ArchitectProfile::factory()->pending()->create(['submitted_at' => now()->subDay()]);
        $oldest = ArchitectProfile::factory()->pending()->create(['submitted_at' => now()->subDays(5)]);
        $middle = ArchitectProfile::factory()->pending()->create(['submitted_at' => now()->subDays(2)]);
        ArchitectProfile::factory()->verified()->create();

        $result = app(VerificationService::class)->oldestPending(2);

        $this->assertSame([$oldest->id, $middle->id], $result->pluck('id')->all());
        $this->assertTrue($result->first()->relationLoaded('user'));
        $this->assertNotContains($newest->id, $result->pluck('id')->all());
    }

    public function test_web_approve_dispatches_event_once(): void
    {
        Event::fake([ArchitectVerified::class]);
        $profile = ArchitectProfile::factory()->pending()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post("/admin/arsitek/{$profile->id}/setujui");

        Event::assertDispatchedTimes(ArchitectVerified::class, 1);
    }
}
