<?php

namespace Tests\Feature\Portfolio;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_is_allowed(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $portfolio = Portfolio::factory()->create(['architect_id' => $profile->id]);

        foreach (['view', 'update', 'delete'] as $ability) {
            $this->assertTrue($profile->user->can($ability, $portfolio), $ability);
        }
    }

    public function test_other_architect_is_denied_with_message(): void
    {
        $portfolio = Portfolio::factory()->create();
        $other = ArchitectProfile::factory()->verified()->create()->user;

        foreach (['view', 'update', 'delete'] as $ability) {
            $response = $this->app['Illuminate\Contracts\Auth\Access\Gate']->forUser($other)->inspect($ability, $portfolio);
            $this->assertTrue($response->denied(), $ability);
            $this->assertSame('Anda tidak memiliki akses ke fitur ini.', $response->message());
        }
    }

    public function test_client_without_profile_is_denied(): void
    {
        $portfolio = Portfolio::factory()->create();
        $client = User::factory()->create();

        $this->assertFalse($client->can('update', $portfolio));
    }
}
