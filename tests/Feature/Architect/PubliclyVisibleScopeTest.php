<?php

namespace Tests\Feature\Architect;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Enums\UserStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PubliclyVisibleScopeTest extends TestCase
{
    use RefreshDatabase;

    private function inactiveVerified(): ArchitectProfile
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $profile->user->forceFill(['status' => UserStatus::Inactive])->save();

        return $profile;
    }

    public function test_scope_includes_only_verified_and_active(): void
    {
        $visible = ArchitectProfile::factory()->verified()->create();
        $this->inactiveVerified();
        ArchitectProfile::factory()->pending()->create();
        ArchitectProfile::factory()->draft()->create();
        ArchitectProfile::factory()->rejected()->create();

        $this->assertSame([$visible->id], ArchitectProfile::publiclyVisible()->pluck('id')->all());
    }

    public function test_is_publicly_visible_matches_scope(): void
    {
        $this->assertTrue(ArchitectProfile::factory()->verified()->create()->isPubliclyVisible());
        $this->assertFalse($this->inactiveVerified()->isPubliclyVisible());
        $this->assertFalse(ArchitectProfile::factory()->pending()->create()->isPubliclyVisible());
    }
}
