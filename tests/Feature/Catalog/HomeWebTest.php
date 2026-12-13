<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_latest_visible_designs_limited_and_ordered(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        foreach (range(1, 10) as $index) {
            Design::factory()->create([
                'architect_id' => $profile->id,
                'title' => sprintf('Desain Nomor %02d', $index),
                'published_at' => now()->subDays(20 - $index),
            ]);
        }
        Design::factory()->draft()->create(['architect_id' => $profile->id, 'title' => 'Desain Draf']);
        Design::factory()->hidden()->create(['architect_id' => $profile->id, 'title' => 'Desain Tersembunyi']);
        $inactive = ArchitectProfile::factory()->verified()->create();
        $inactive->user->forceFill(['status' => UserStatus::Inactive])->save();
        Design::factory()->create(['architect_id' => $inactive->id, 'title' => 'Desain Arsitek Nonaktif']);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Desain Nomor 10', 'Desain Nomor 09', 'Desain Nomor 03'])
            ->assertDontSee('Desain Nomor 02')
            ->assertDontSee('Desain Nomor 01')
            ->assertDontSee('Desain Draf')
            ->assertDontSee('Desain Tersembunyi')
            ->assertDontSee('Desain Arsitek Nonaktif');
    }

    public function test_home_shows_category_chips_with_visible_counts_and_links(): void
    {
        $minimalis = Category::query()->where('slug', 'minimalis')->firstOrFail();
        $profile = ArchitectProfile::factory()->verified()->create();
        Design::factory()->count(2)->create(['architect_id' => $profile->id, 'category_id' => $minimalis->id]);
        Design::factory()->draft()->create(['architect_id' => $profile->id, 'category_id' => $minimalis->id]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Kategori desain')
            ->assertSee('Minimalis, 2 desain')
            ->assertSee(route('search.index', ['category' => 'minimalis']), false);
    }

    public function test_search_form_targets_search_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeText('Temukan desain rumah dan arsitek di sekitar Anda')
            ->assertSee('action="'.route('search.index').'"', false)
            ->assertSee('name="q"', false)
            ->assertSee('name="location"', false)
            ->assertSee('name="category"', false)
            ->assertSee('Cari Arsitek')
            ->assertSee(route('architect.public.index'), false);
    }

    public function test_empty_state_without_designs(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada desain yang diterbitkan.')
            ->assertDontSee('Lihat semua desain');
    }

    public function test_guest_and_logged_in_can_open_home(): void
    {
        $this->get('/')->assertOk();
        $this->actingAs(User::factory()->create())->get('/')->assertOk();
    }

    public function test_gallery_redirects_permanently_to_search(): void
    {
        $this->get('/gallery')->assertRedirect('/cari')->assertStatus(301);
    }

    public function test_no_n_plus_one(): void
    {
        foreach (range(1, 4) as $index) {
            Design::factory()->withImages()->create(['title' => 'Desain '.$index]);
        }

        Model::preventLazyLoading();
        try {
            $this->get('/')->assertOk()->assertSee('Desain 4');
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
