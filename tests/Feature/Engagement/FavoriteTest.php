<?php

namespace Tests\Feature\Engagement;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Design;
use App\Modules\Engagement\Models\Favorite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    private function client(): User
    {
        return User::factory()->client()->create();
    }

    public function test_client_adds_and_removes_design_favorite_idempotently(): void
    {
        $client = $this->client();
        $design = Design::factory()->create();

        $this->actingAs($client)->post("/favorit/desain/{$design->id}")->assertRedirect()->assertSessionHas('status', 'Disimpan ke favorit.');
        $this->actingAs($client)->post("/favorit/desain/{$design->id}")->assertRedirect();
        $this->assertSame(1, Favorite::query()->where('user_id', $client->id)->where('design_id', $design->id)->count());

        $this->actingAs($client)->delete("/favorit/desain/{$design->id}")->assertRedirect()->assertSessionHas('status', 'Dihapus dari favorit.');
        $this->actingAs($client)->delete("/favorit/desain/{$design->id}")->assertRedirect();
        $this->assertSame(0, Favorite::query()->count());
    }

    public function test_client_favorites_architect_from_profile(): void
    {
        $client = $this->client();
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($client)->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('Simpan ke Favorit')
            ->assertSee('aria-pressed="false"', false)
            ->assertDontSee('Disimpan 1 kali');

        $this->actingAs($client)->post("/favorit/arsitek/{$profile->id}")->assertRedirect();

        $this->actingAs($client)->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('Tersimpan di Favorit')
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('Disimpan 1 kali');

        $this->actingAs($client)->delete("/favorit/arsitek/{$profile->id}")->assertRedirect();
        $this->assertSame(0, Favorite::query()->count());
    }

    public function test_cannot_favorite_non_visible_targets(): void
    {
        $client = $this->client();

        foreach ([Design::factory()->draft()->create(), Design::factory()->hidden()->create()] as $design) {
            $this->actingAs($client)->post("/favorit/desain/{$design->id}")->assertNotFound();
        }

        $pending = ArchitectProfile::factory()->pending()->create();
        $this->actingAs($client)->post("/favorit/arsitek/{$pending->id}")->assertNotFound();
        $this->actingAs($client)->post('/favorit/desain/999999')->assertNotFound();
        $this->assertSame(0, Favorite::query()->count());
    }

    public function test_favorites_page_lists_visible_items_newest_first(): void
    {
        $client = $this->client();
        $older = Design::factory()->create(['title' => 'Rumah Lama Tersimpan']);
        $newer = Design::factory()->create(['title' => 'Rumah Baru Tersimpan']);
        $other = Design::factory()->create(['title' => 'Rumah Tidak Disimpan']);
        Favorite::factory()->forClient($client)->forDesign($older)->create(['created_at' => now()->subDay()]);
        Favorite::factory()->forClient($client)->forDesign($newer)->create(['created_at' => now()]);
        Favorite::factory()->forDesign($other)->create();

        $this->actingAs($client)->get('/favorit')
            ->assertOk()
            ->assertSee('Favorit Saya')
            ->assertSeeInOrder(['Rumah Baru Tersimpan', 'Rumah Lama Tersimpan'])
            ->assertDontSee('Rumah Tidak Disimpan')
            ->assertSee('Hapus dari favorit');

        $profile = ArchitectProfile::factory()->verified()->create();
        Favorite::factory()->forClient($client)->forArchitect($profile)->create();

        $this->actingAs($client)->get('/favorit?type=architects')
            ->assertOk()
            ->assertSee($profile->user->name)
            ->assertSee(route('engagement.favorites.architects.destroy', $profile->id), false);
    }

    public function test_empty_states_and_invalid_type_redirect(): void
    {
        $client = $this->client();

        $this->actingAs($client)->get('/favorit')->assertOk()
            ->assertSee('Belum ada desain favorit. Simpan desain dari halaman detailnya.');
        $this->actingAs($client)->get('/favorit?type=architects')->assertOk()
            ->assertSee('Belum ada arsitek favorit. Simpan arsitek dari profilnya.');
        $this->actingAs($client)->get('/favorit?type=bogus')->assertRedirect(route('engagement.favorites.index'));
    }

    public function test_item_that_becomes_hidden_disappears_with_note(): void
    {
        $client = $this->client();
        $design = Design::factory()->create(['title' => 'Rumah Akan Hilang']);
        $profile = ArchitectProfile::factory()->verified()->create();
        Favorite::factory()->forClient($client)->forDesign($design)->create();
        Favorite::factory()->forClient($client)->forArchitect($profile)->create();

        $design->forceFill(['status' => 'hidden'])->save();
        $profile->user->forceFill(['status' => UserStatus::Inactive])->save();

        $this->actingAs($client)->get('/favorit')
            ->assertOk()
            ->assertDontSee('Rumah Akan Hilang')
            ->assertSee('2 item tersimpan tidak lagi tersedia untuk publik dan tidak ditampilkan.');
    }

    public function test_deleting_design_cascades_favorite(): void
    {
        $design = Design::factory()->create();
        Favorite::factory()->forDesign($design)->create();

        $design->delete();

        $this->assertSame(0, Favorite::query()->count());
    }

    public function test_design_detail_shows_button_for_client_and_login_link_for_guest(): void
    {
        $design = Design::factory()->create();
        $url = "/desain/{$design->id}";

        $this->get($url)->assertOk()
            ->assertSee('Masuk untuk menyimpan')
            ->assertDontSee('Simpan ke Favorit');

        $client = $this->client();
        $this->actingAs($client)->get($url)->assertOk()
            ->assertSee('Simpan ke Favorit')
            ->assertSee(route('engagement.favorites.designs.store', $design->id), false);

        Favorite::factory()->forClient($client)->forDesign($design)->create();
        $this->actingAs($client)->get($url)->assertOk()
            ->assertSee('Tersimpan di Favorit')
            ->assertSee('Disimpan 1 kali');

        $this->actingAs(User::factory()->architect()->create())->get($url)->assertOk()
            ->assertDontSee('Simpan ke Favorit')
            ->assertDontSee('Masuk untuk menyimpan');
    }

    public function test_guest_redirected_architect_admin_403(): void
    {
        $design = Design::factory()->create();
        $routes = [
            ['get', '/favorit'],
            ['post', "/favorit/desain/{$design->id}"],
            ['delete', "/favorit/desain/{$design->id}"],
        ];

        foreach ($routes as [$method, $uri]) {
            $this->$method($uri)->assertRedirect(route('login'));
        }

        foreach ([User::factory()->architect()->create(), User::factory()->admin()->create()] as $user) {
            foreach ($routes as [$method, $uri]) {
                $this->actingAs($user)->$method($uri)->assertForbidden();
            }
        }

        $this->assertSame(0, Favorite::query()->count());
    }

    public function test_favorites_page_has_no_n_plus_one(): void
    {
        $client = $this->client();
        foreach (Design::factory()->count(3)->create() as $design) {
            Favorite::factory()->forClient($client)->forDesign($design)->create();
        }
        foreach (ArchitectProfile::factory()->verified()->count(3)->create() as $profile) {
            Favorite::factory()->forClient($client)->forArchitect($profile)->create();
        }

        Model::preventLazyLoading();

        try {
            $this->actingAs($client)->get('/favorit')->assertOk();
            $this->actingAs($client)->get('/favorit?type=architects')->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
