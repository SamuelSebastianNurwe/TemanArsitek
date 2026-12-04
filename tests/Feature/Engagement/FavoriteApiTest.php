<?php

namespace Tests\Feature\Engagement;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Catalog\Models\Design;
use App\Modules\Engagement\Models\Favorite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteApiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/engagement/favorites';

    private function asUser(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    public function test_index_store_destroy_with_counts(): void
    {
        $client = User::factory()->client()->create();
        $design = Design::factory()->create(['title' => 'Rumah Favorit API']);
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->asUser($client)->postJson(self::BASE."/designs/{$design->id}")
            ->assertCreated()
            ->assertExactJson(['message' => 'Disimpan ke favorit.', 'data' => ['favorited' => true, 'count' => 1]]);
        $this->asUser($client)->postJson(self::BASE."/architects/{$profile->id}")
            ->assertCreated()
            ->assertJsonPath('data.favorited', true);

        $this->asUser($client)->getJson(self::BASE)
            ->assertOk()
            ->assertJsonPath('message', 'OK')
            ->assertJsonPath('data.0.title', 'Rumah Favorit API')
            ->assertJsonPath('meta.counts', ['designs' => 1, 'architects' => 1, 'unavailable' => 0]);
        $this->asUser($client)->getJson(self::BASE.'?type=architects')
            ->assertOk()
            ->assertJsonPath('data.0.id', $profile->id);
        $this->asUser($client)->getJson(self::BASE.'?type=bogus')->assertUnprocessable();

        $this->asUser($client)->deleteJson(self::BASE."/designs/{$design->id}")
            ->assertOk()
            ->assertExactJson(['message' => 'Dihapus dari favorit.', 'data' => ['favorited' => false, 'count' => 0]]);
        $this->asUser($client)->deleteJson(self::BASE."/designs/{$design->id}")->assertOk();
        $this->asUser($client)->deleteJson(self::BASE."/architects/{$profile->id}")->assertOk();
        $this->assertSame(0, Favorite::query()->count());
    }

    public function test_404_for_hidden_design(): void
    {
        $client = User::factory()->client()->create();
        $hidden = Design::factory()->hidden()->create();
        $pending = ArchitectProfile::factory()->pending()->create();

        $this->asUser($client)->postJson(self::BASE."/designs/{$hidden->id}")->assertNotFound();
        $this->asUser($client)->postJson(self::BASE."/architects/{$pending->id}")->assertNotFound();
        $this->asUser($client)->postJson(self::BASE.'/designs/999999')->assertNotFound();
        $this->assertSame(0, Favorite::query()->count());
    }

    public function test_401_without_token(): void
    {
        $this->getJson(self::BASE)->assertUnauthorized();
        $this->postJson(self::BASE.'/designs/1')->assertUnauthorized();
        $this->deleteJson(self::BASE.'/architects/1')->assertUnauthorized();
    }

    public function test_403_for_architect(): void
    {
        $design = Design::factory()->create();

        foreach ([User::factory()->architect()->create(), User::factory()->admin()->create()] as $user) {
            $this->asUser($user)->getJson(self::BASE)->assertForbidden();
            $this->asUser($user)->postJson(self::BASE."/designs/{$design->id}")->assertForbidden();
        }

        $this->assertSame(0, Favorite::query()->count());
    }
}
