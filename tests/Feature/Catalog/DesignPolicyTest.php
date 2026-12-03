<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Design;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_is_allowed(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $design = Design::factory()->create(['architect_id' => $profile->id]);

        foreach (['view', 'update', 'delete'] as $ability) {
            $this->assertTrue($profile->user->can($ability, $design), $ability);
        }
    }

    public function test_other_architect_is_denied_with_message(): void
    {
        $design = Design::factory()->create();
        $other = ArchitectProfile::factory()->verified()->create()->user;

        foreach (['view', 'update', 'delete'] as $ability) {
            $response = $this->app[Gate::class]->forUser($other)->inspect($ability, $design);
            $this->assertTrue($response->denied(), $ability);
            $this->assertSame('Anda tidak memiliki akses ke fitur ini.', $response->message());
        }
    }

    public function test_client_without_profile_is_denied(): void
    {
        $design = Design::factory()->create();
        $client = User::factory()->create();

        foreach (['view', 'update', 'delete'] as $ability) {
            $response = $this->app[Gate::class]->forUser($client)->inspect($ability, $design);
            $this->assertSame('Anda tidak memiliki akses ke fitur ini.', $response->message());
        }
    }
}
