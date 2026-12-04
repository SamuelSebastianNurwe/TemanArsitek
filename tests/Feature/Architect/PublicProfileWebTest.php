<?php

namespace Tests\Feature\Architect;

use App\Modules\Architect\Contracts\PublicProfileSlots;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Support\PublicProfileSlotRegistry;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\UserAccountService;
use App\Modules\Portfolio\Enums\BuildingType;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProfileWebTest extends TestCase
{
    use RefreshDatabase;

    private ?User $admin = null;

    private function admin(): User
    {
        return $this->admin ??= User::factory()->admin()->create();
    }

    private function visible(string $name, int $approved = 0): ArchitectProfile
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $profile->user->forceFill(['name' => $name])->save();
        $this->portfolios($profile, $approved);

        return $profile;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function portfolios(ArchitectProfile $profile, int $count, string $state = 'approved', array $attributes = []): void
    {
        $factory = Portfolio::factory()->count($count)->withImages(2);
        $factory = $state === 'approved' ? $factory->approved($this->admin()) : $factory->{$state}();

        $factory->create(array_merge(['architect_id' => $profile->id], $attributes));
    }

    public function test_index_lists_only_publicly_visible_architects(): void
    {
        $shown = $this->visible('Arsitek Tampil', 2);
        $this->portfolios($shown, 1, 'pending');
        $inactive = $this->visible('Arsitek Nonaktif');
        $inactive->user->forceFill(['status' => UserStatus::Inactive])->save();
        $pending = ArchitectProfile::factory()->pending()->create();
        $pending->user->forceFill(['name' => 'Arsitek Menunggu'])->save();

        $this->get('/arsitek')
            ->assertOk()
            ->assertSee('Arsitek Terverifikasi')
            ->assertSee('Arsitek Tampil')
            ->assertSee('2 karya')
            ->assertSee('1 arsitek')
            ->assertDontSee('Arsitek Nonaktif')
            ->assertDontSee('Arsitek Menunggu');
    }

    public function test_index_shows_empty_state(): void
    {
        $this->get('/arsitek')->assertOk()->assertSee('Belum ada arsitek terverifikasi.');
    }

    public function test_index_orders_by_approved_count_then_name(): void
    {
        $this->visible('Budi', 1);
        $this->visible('Andi', 1);
        $this->visible('Citra', 3);
        $this->visible('Dewi', 0);

        $this->get('/arsitek')->assertSeeInOrder(['Citra', 'Andi', 'Budi', 'Dewi']);
    }

    public function test_index_past_last_page_shows_back_link(): void
    {
        $this->visible('Andi', 1);

        $this->get('/arsitek?page=9')
            ->assertOk()
            ->assertSee('Halaman ini kosong.')
            ->assertSee('Kembali ke halaman 1');
    }

    public function test_show_displays_profile_and_only_approved_portfolios(): void
    {
        $profile = $this->visible('Sari Arsitek');
        $this->portfolios($profile, 1, 'approved', ['title' => 'Karya Disetujui', 'building_type' => BuildingType::Commercial]);
        $this->portfolios($profile, 1, 'approved', ['title' => 'Karya Disetujui Dua', 'building_type' => BuildingType::Commercial]);
        $this->portfolios($profile, 1, 'approved', ['title' => 'Karya Interior', 'building_type' => BuildingType::Interior]);
        $this->portfolios($profile, 1, 'pending', ['title' => 'Karya Tertunda', 'building_type' => BuildingType::Renovation]);
        $this->portfolios($profile, 1, 'rejected', ['title' => 'Karya Ditolak']);

        $response = $this->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('Sari Arsitek')
            ->assertSee('Terverifikasi')
            ->assertSee('Tentang Arsitek')
            ->assertSee('Info Singkat')
            ->assertSee('Portofolio (3 karya)')
            ->assertSee('Karya Disetujui')
            ->assertSee('Karya Interior')
            ->assertSee('Komersial, Interior', false)
            ->assertDontSee('Karya Tertunda')
            ->assertDontSee('Karya Ditolak')
            ->assertDontSee('Renovasi');
        $response->assertSee(route('portfolio.public.show', Portfolio::where('title', 'Karya Interior')->first()), false);
    }

    public function test_show_shows_empty_portfolio_state(): void
    {
        $profile = $this->visible('Tanpa Karya');

        $this->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('Arsitek ini belum menambahkan portofolio.');
    }

    public function test_show_returns_404_for_pending_draft_rejected_or_inactive(): void
    {
        $inactive = ArchitectProfile::factory()->verified()->create();
        $inactive->user->forceFill(['status' => UserStatus::Inactive])->save();

        foreach ([
            ArchitectProfile::factory()->pending()->create(),
            ArchitectProfile::factory()->draft()->create(),
            ArchitectProfile::factory()->rejected()->create(),
            $inactive,
        ] as $profile) {
            $this->get("/arsitek/{$profile->id}")->assertNotFound();
        }
        $this->get('/arsitek/999999')->assertNotFound();
    }

    public function test_show_returns_404_after_architect_deactivated(): void
    {
        $profile = $this->visible('Segera Nonaktif');
        $this->portfolios($profile, 1);
        $portfolio = $profile->portfolios()->first();

        $this->get("/arsitek/{$profile->id}")->assertOk();
        $this->get("/portofolio/{$portfolio->id}")->assertOk();

        app(UserAccountService::class)->changeStatus($profile->user, UserStatus::Inactive);

        $this->get("/arsitek/{$profile->id}")->assertNotFound();
        $this->get("/portofolio/{$portfolio->id}")->assertNotFound();
    }

    public function test_phone_hidden_for_guest_and_shown_for_logged_in(): void
    {
        $profile = $this->visible('Kontak Uji');

        $this->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertDontSee($profile->phone)
            ->assertSee('Masuk untuk melihat kontak')
            ->assertSee(route('login'), false);

        $this->actingAs(User::factory()->client()->create())
            ->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee($profile->phone)
            ->assertDontSee('Masuk untuk melihat kontak');
    }

    public function test_action_slot_shows_coming_soon_when_empty(): void
    {
        $this->app->instance(PublicProfileSlots::class, new PublicProfileSlotRegistry);
        $profile = $this->visible('Aksi Uji');

        $this->get("/arsitek/{$profile->id}")->assertOk()->assertSee('Segera hadir');
    }

    public function test_preview_shows_banner_for_unverified_owner(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();
        $this->portfolios($profile, 1, 'approved', ['title' => 'Karya Pratinjau']);
        $this->portfolios($profile, 1, 'pending', ['title' => 'Karya Belum Tinjau']);

        $this->actingAs($profile->user)->get('/arsitek/halaman-publik')
            ->assertOk()
            ->assertSee('Pratinjau: profil kamu belum tampil ke publik (status: Draf).')
            ->assertSee('Karya Pratinjau')
            ->assertDontSee('Karya Belum Tinjau');
    }

    public function test_preview_for_unverified_owner_does_not_link_portfolio_cards(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();
        $this->portfolios($profile, 1, 'approved', ['title' => 'Karya Tanpa Tautan']);
        $id = $profile->approvedPortfolios()->first()->id;

        $this->actingAs($profile->user)->get('/arsitek/halaman-publik')
            ->assertOk()
            ->assertSee('Karya Tanpa Tautan')
            ->assertSee('Tampil publik setelah profil terverifikasi')
            ->assertDontSee(route('portfolio.public.show', $id), false);
    }

    public function test_preview_for_visible_owner_links_portfolio_cards(): void
    {
        $profile = $this->visible('Pemilik Tautan', 1);
        $id = $profile->approvedPortfolios()->first()->id;

        $this->actingAs($profile->user)->get('/arsitek/halaman-publik')
            ->assertSee(route('portfolio.public.show', $id), false);
    }

    public function test_preview_hides_verified_badge_for_unverified_owner(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($profile->user)->get('/arsitek/halaman-publik')
            ->assertOk()
            ->assertDontSee('Terverifikasi');
    }

    public function test_preview_for_visible_owner_shows_visitor_banner(): void
    {
        $profile = $this->visible('Pemilik Publik');

        $this->actingAs($profile->user)->get('/arsitek/halaman-publik')
            ->assertOk()
            ->assertSee('Ini tampilan profil kamu untuk pengunjung.');
    }

    public function test_preview_requires_architect(): void
    {
        $this->get('/arsitek/halaman-publik')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->client()->create())
            ->get('/arsitek/halaman-publik')->assertForbidden();
    }

    public function test_public_show_has_no_preview_banner(): void
    {
        $profile = $this->visible('Tanpa Banner');

        $this->get("/arsitek/{$profile->id}")->assertDontSee('Pratinjau:');
    }

    public function test_index_and_show_have_no_n_plus_one(): void
    {
        $profiles = collect(['A', 'B', 'C'])->map(fn ($n) => $this->visible("Arsitek {$n}", 2));
        Model::preventLazyLoading();

        try {
            $this->get('/arsitek')->assertOk();
            $this->get("/arsitek/{$profiles->first()->id}")->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
