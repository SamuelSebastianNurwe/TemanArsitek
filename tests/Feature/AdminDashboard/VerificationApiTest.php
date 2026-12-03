<?php

namespace Tests\Feature\AdminDashboard;

use App\Modules\Architect\Enums\VerificationDecision;
use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Models\VerificationLog;
use App\Modules\Architect\Services\VerificationService;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerificationApiTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_list_paginates_and_filters(): void
    {
        $oldest = ArchitectProfile::factory()->pending()->create(['submitted_at' => now()->subDays(5)]);
        ArchitectProfile::factory()->pending()->count(10)->create(['submitted_at' => now()->subDay()]);
        ArchitectProfile::factory()->verified()->create();

        $this->asAdmin()->getJson('/api/admin/architects?status=pending')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 11)
            ->assertJsonPath('data.0.id', $oldest->id)
            ->assertJsonPath('message', 'OK');

        $this->asAdmin()->getJson('/api/admin/architects')->assertJsonPath('meta.total', 12);
    }

    public function test_pending_comes_first_in_unfiltered_list(): void
    {
        ArchitectProfile::factory()->verified()->create();
        $pending = ArchitectProfile::factory()->pending()->create();

        $this->asAdmin()->getJson('/api/admin/architects')->assertJsonPath('data.0.id', $pending->id);
    }

    public function test_search_matches_name_email_city(): void
    {
        $byName = ArchitectProfile::factory()->complete()->create(['city' => 'Bogor']);
        $byName->user->update(['name' => 'Galih Ramadhan']);
        $byEmail = ArchitectProfile::factory()->complete()->create(['city' => 'Bogor']);
        $byEmail->user->update(['email' => 'putri@amelia.test']);
        $byCity = ArchitectProfile::factory()->complete()->create(['city' => 'Jatinangor']);

        $this->asAdmin()->getJson('/api/admin/architects?search=galih')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $byName->id);
        $this->asAdmin()->getJson('/api/admin/architects?search=amelia')->assertJsonPath('data.0.id', $byEmail->id);
        $this->asAdmin()->getJson('/api/admin/architects?search=jatinangor')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $byCity->id);
    }

    public function test_search_treats_wildcards_literally(): void
    {
        ArchitectProfile::factory()->complete()->count(3)->create();

        $this->asAdmin()->getJson('/api/admin/architects?search=%25')->assertOk()->assertJsonPath('meta.total', 0);
        $this->asAdmin()->getJson('/api/admin/architects?search=_')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_list_has_no_n_plus_one(): void
    {
        ArchitectProfile::factory()->pending()->count(3)->create();
        Model::preventLazyLoading();

        try {
            $this->asAdmin()->getJson('/api/admin/architects')->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_detail_includes_logs(): void
    {
        $profile = ArchitectProfile::factory()->rejected()->create();
        VerificationLog::factory()->for($profile, 'architectProfile')->for($this->admin, 'admin')->rejected('Foto buram')->create();

        $this->asAdmin()->getJson("/api/admin/architects/{$profile->id}")
            ->assertOk()
            ->assertJsonPath('data.verification_logs.0.reason', 'Foto buram')
            ->assertJsonPath('data.verification_logs.0.decision_label', 'Ditolak')
            ->assertJsonPath('data.verification_logs.0.admin.name', $this->admin->name);
    }

    public function test_detail_of_unknown_profile_is_404(): void
    {
        $this->asAdmin()->getJson('/api/admin/architects/999')->assertNotFound();
    }

    public function test_approve_pending(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->asAdmin()->postJson("/api/admin/architects/{$profile->id}/approve")
            ->assertOk()
            ->assertJsonPath('message', 'Profil arsitek disetujui.')
            ->assertJsonPath('data.verification_status', 'verified');

        $this->assertDatabaseHas('verification_logs', [
            'architect_id' => $profile->id, 'admin_id' => $this->admin->id, 'decision' => 'approved', 'reason' => null,
        ]);
    }

    public function test_reject_requires_reason(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->asAdmin()->postJson("/api/admin/architects/{$profile->id}/reject", ['reason' => '  '])
            ->assertStatus(422)
            ->assertJsonPath('errors.reason.0', 'Alasan penolakan wajib diisi.');

        $this->assertSame(VerificationStatus::Pending, $profile->fresh()->verification_status);
        $this->assertSame(0, VerificationLog::count());
    }

    public function test_reject_with_reason(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->asAdmin()->postJson("/api/admin/architects/{$profile->id}/reject", ['reason' => 'Foto profil belum ada.'])
            ->assertOk()
            ->assertJsonPath('message', 'Profil arsitek ditolak.')
            ->assertJsonPath('data.verification_status', 'rejected');

        $this->assertDatabaseHas('verification_logs', ['architect_id' => $profile->id, 'decision' => 'rejected', 'reason' => 'Foto profil belum ada.']);

        $this->withToken(app(AuthService::class)->issueApiToken($profile->user))
            ->getJson('/api/architect/profile')
            ->assertJsonPath('data.latest_rejection_reason', 'Foto profil belum ada.');
    }

    public function test_deciding_non_pending_is_rejected(): void
    {
        foreach (['draft', 'verified', 'rejected'] as $state) {
            $profile = ArchitectProfile::factory()->{$state}()->create();

            $this->asAdmin()->postJson("/api/admin/architects/{$profile->id}/approve")
                ->assertStatus(422)
                ->assertJsonPath('errors.verification_status.0', 'Hanya profil yang menunggu verifikasi yang bisa diputuskan.');
            $this->asAdmin()->postJson("/api/admin/architects/{$profile->id}/reject", ['reason' => 'x'])->assertStatus(422);
        }

        $this->assertSame(0, VerificationLog::count());
    }

    public function test_double_approve_creates_single_log(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->asAdmin()->postJson("/api/admin/architects/{$profile->id}/approve")->assertOk();
        $this->asAdmin()->postJson("/api/admin/architects/{$profile->id}/approve")->assertStatus(422);

        $this->assertSame(1, VerificationLog::count());
    }

    public function test_service_rechecks_status_of_stale_model(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();
        $stale = ArchitectProfile::find($profile->id);
        app(VerificationService::class)->approve($profile, $this->admin);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        try {
            app(VerificationService::class)->reject($stale, $this->admin, 'telat');
        } finally {
            $this->assertSame(1, VerificationLog::count());
            $this->assertSame(VerificationDecision::Approved, VerificationLog::first()->decision);
        }
    }

    public function test_count_by_status_matches_database(): void
    {
        ArchitectProfile::factory()->pending()->count(3)->create();
        ArchitectProfile::factory()->verified()->count(2)->create();
        ArchitectProfile::factory()->rejected()->create();
        ArchitectProfile::factory()->draft()->count(4)->create();

        $counts = app(VerificationService::class)->countByStatus(null);

        foreach (VerificationStatus::cases() as $status) {
            $this->assertSame(ArchitectProfile::where('verification_status', $status->value)->count(), $counts[$status->value]);
        }
        $this->assertSame(ArchitectProfile::count(), $counts['all']);
    }

    public function test_rbac(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->getJson('/api/admin/architects')->assertUnauthorized();
        $this->postJson("/api/admin/architects/{$profile->id}/approve")->assertUnauthorized();

        foreach ([User::factory()->client()->create(), $profile->user] as $user) {
            $token = app(AuthService::class)->issueApiToken($user);
            $this->withToken($token)->getJson('/api/admin/architects')->assertForbidden();
            $this->withToken($token)->postJson("/api/admin/architects/{$profile->id}/approve")->assertForbidden();
            $this->withToken($token)->postJson("/api/admin/architects/{$profile->id}/reject", ['reason' => 'x'])->assertForbidden();
        }
    }

    public function test_invalid_status_filter_is_422(): void
    {
        $this->asAdmin()->getJson('/api/admin/architects?status=bogus')->assertStatus(422)->assertJsonValidationErrors('status');
    }
}
