<?php

namespace Tests\Feature\Search;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\Location;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignSearchTest extends TestCase
{
    use RefreshDatabase;

    private Category $modern;

    private Category $tropical;

    private Location $bandung;

    private Location $bogor;

    private ArchitectProfile $architectA;

    private ArchitectProfile $architectB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->modern = Category::query()->where('slug', 'modern')->firstOrFail();
        $this->tropical = Category::query()->where('slug', 'tropis')->firstOrFail();
        $this->bandung = $this->city('Bandung');
        $this->bogor = $this->city('Bogor');
        $this->architectA = $this->architect('Andini Pratama', $this->bandung);
        $this->architectB = $this->architect('Bayu Wirawan', $this->bogor);
    }

    private function city(string $name): Location
    {
        return Location::query()->where('type', LocationType::City)->where('name', $name)->firstOrFail();
    }

    private function architect(string $name, Location $location): ArchitectProfile
    {
        $profile = ArchitectProfile::factory()->verified()->create(['location_id' => $location->id]);
        $profile->user->update(['name' => $name]);

        return $profile;
    }

    private function design(ArchitectProfile $profile, string $title, array $attributes = []): Design
    {
        return Design::factory()->create(array_merge([
            'architect_id' => $profile->id,
            'category_id' => $this->modern->id,
            'title' => $title,
            'description' => 'Deskripsi umum.',
        ], $attributes));
    }

    public function test_keyword_matches_title_description_and_architect_name(): void
    {
        $this->design($this->architectA, 'Rumah Teras Asri');
        $this->design($this->architectA, 'Rumah Lain', ['description' => 'Dilengkapi kolam renang']);
        $this->design($this->architectB, 'Rumah Ketiga');

        $this->get('/cari?q=Teras')->assertOk()->assertSee('Rumah Teras Asri')->assertDontSee('Rumah Lain')->assertSee('1 desain ditemukan');
        $this->get('/cari?q=kolam')->assertSee('Rumah Lain')->assertDontSee('Rumah Teras Asri');
        $this->get('/cari?q=Bayu')->assertSee('Rumah Ketiga')->assertDontSee('Rumah Teras Asri');
    }

    public function test_keyword_with_percent_and_underscore_is_literal(): void
    {
        $this->design($this->architectA, 'Rumah Teras Asri');
        $this->design($this->architectA, 'Diskon 50% Spesial');

        $this->get('/cari?q=%25')->assertOk()->assertSee('Diskon 50% Spesial')->assertDontSee('Rumah Teras Asri');
        $this->get('/cari?q=_')->assertOk()->assertSee('Tidak ada hasil yang cocok.');
    }

    public function test_location_filter_uses_architect_location(): void
    {
        $this->design($this->architectA, 'Desain Bandung');
        $this->design($this->architectB, 'Desain Bogor');

        $this->get('/cari?location='.$this->bogor->id)
            ->assertOk()
            ->assertSee('Desain Bogor')
            ->assertDontSee('Desain Bandung');
    }

    public function test_category_filter_by_slug(): void
    {
        $this->design($this->architectA, 'Desain Modern');
        $this->design($this->architectA, 'Desain Tropis', ['category_id' => $this->tropical->id]);

        $this->get('/cari?category=tropis')->assertOk()->assertSee('Desain Tropis')->assertDontSee('Desain Modern');
    }

    public function test_price_filter_uses_range_overlap(): void
    {
        $this->design($this->architectA, 'Murah', ['price_min' => 5_000_000, 'price_max' => 15_000_000]);
        $this->design($this->architectA, 'Menengah', ['price_min' => 20_000_000, 'price_max' => 30_000_000]);
        $this->design($this->architectA, 'Mahal', ['price_min' => 40_000_000, 'price_max' => 60_000_000]);

        $this->get('/cari?min_price=12000000&max_price=25000000')
            ->assertOk()
            ->assertSee('Murah')
            ->assertSee('Menengah')
            ->assertDontSee('Mahal');
    }

    public function test_price_accepts_rupiah_format(): void
    {
        $this->design($this->architectA, 'Murah', ['price_min' => 5_000_000, 'price_max' => 15_000_000]);
        $this->design($this->architectA, 'Menengah', ['price_min' => 20_000_000, 'price_max' => 30_000_000]);

        $this->get('/cari?min_price='.rawurlencode('Rp 20.000.000'))
            ->assertOk()
            ->assertSee('Menengah')
            ->assertDontSee('Murah');
    }

    public function test_min_greater_than_max_shows_error_and_keeps_input(): void
    {
        $this->get('/cari?min_price=30000000&max_price=10000000')->assertRedirect('/cari');

        $this->followingRedirects()
            ->get('/cari?min_price=30000000&max_price=10000000')
            ->assertOk()
            ->assertSee('Harga minimum tidak boleh lebih besar dari harga maksimum.')
            ->assertSee('value="30000000"', false);
    }

    public function test_unknown_location_category_and_sort_show_errors(): void
    {
        $this->followingRedirects()
            ->get('/cari?location=999999&category=tidak-ada&sort=random')
            ->assertOk()
            ->assertSee('Lokasi tidak dikenal.')
            ->assertSee('Kategori tidak dikenal.')
            ->assertSee('Urutan tidak dikenal.');
    }

    public function test_sort_options(): void
    {
        $this->design($this->architectA, 'Tengah', ['price_min' => 20_000_000, 'price_max' => 30_000_000, 'published_at' => now()->subDays(2)]);
        $this->design($this->architectA, 'Murah', ['price_min' => 5_000_000, 'price_max' => 15_000_000, 'published_at' => now()->subDays(3)]);
        $this->design($this->architectA, 'Mahal', ['price_min' => 40_000_000, 'price_max' => 60_000_000, 'published_at' => now()->subDay()]);

        $this->get('/cari?sort=price_asc')->assertSeeInOrder(['Murah', 'Tengah', 'Mahal']);
        $this->get('/cari?sort=price_desc')->assertSeeInOrder(['Mahal', 'Tengah', 'Murah']);
        $this->get('/cari?sort=newest')->assertSeeInOrder(['Mahal', 'Tengah', 'Murah']);
        $this->get('/cari')->assertSeeInOrder(['Mahal', 'Tengah', 'Murah']);
    }

    public function test_filters_combine_with_and(): void
    {
        $this->design($this->architectA, 'Cocok Semua', ['price_min' => 10_000_000, 'price_max' => 20_000_000]);
        $this->design($this->architectB, 'Lokasi Lain', ['price_min' => 10_000_000, 'price_max' => 20_000_000]);
        $this->design($this->architectA, 'Kategori Lain', ['category_id' => $this->tropical->id, 'price_min' => 10_000_000, 'price_max' => 20_000_000]);
        $this->design($this->architectA, 'Harga Lain', ['price_min' => 80_000_000, 'price_max' => 90_000_000]);

        $this->get('/cari?location='.$this->bandung->id.'&category=modern&max_price=30000000&q=Cocok')
            ->assertSee('Cocok Semua')
            ->assertDontSee('Lokasi Lain')
            ->assertDontSee('Kategori Lain')
            ->assertDontSee('Harga Lain');
    }

    public function test_only_publicly_visible_designs_appear(): void
    {
        $this->design($this->architectA, 'Tampil Publik');
        Design::factory()->draft()->create(['architect_id' => $this->architectA->id, 'title' => 'Draf Rahasia']);
        Design::factory()->hidden()->create(['architect_id' => $this->architectA->id, 'title' => 'Disembunyikan']);
        $pending = ArchitectProfile::factory()->create();
        Design::factory()->create(['architect_id' => $pending->id, 'title' => 'Arsitek Pending']);
        $inactive = ArchitectProfile::factory()->verified()->create();
        $inactive->user->forceFill(['status' => UserStatus::Inactive])->save();
        Design::factory()->create(['architect_id' => $inactive->id, 'title' => 'Arsitek Nonaktif']);

        $this->get('/cari')
            ->assertOk()
            ->assertSee('Tampil Publik')
            ->assertDontSee('Draf Rahasia')
            ->assertDontSee('Disembunyikan')
            ->assertDontSee('Arsitek Pending')
            ->assertDontSee('Arsitek Nonaktif');
    }

    public function test_no_results_shows_suggestion(): void
    {
        $this->get('/cari?q=tidak-ada-yang-cocok')
            ->assertOk()
            ->assertSee('Tidak ada hasil yang cocok.')
            ->assertSee('Coba longgarkan filter: hapus batas harga, pilih lokasi lain, atau gunakan kata kunci yang lebih umum.');
    }

    public function test_pagination_keeps_query_string(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->design($this->architectA, "Desain {$i}");
        }

        $this->get('/cari?category=modern')
            ->assertOk()
            ->assertSee('13 desain ditemukan')
            ->assertSee('category=modern&amp;page=2', false);
    }

    public function test_past_last_page_shows_back_link(): void
    {
        $this->design($this->architectA, 'Satu Saja');

        $this->get('/cari?page=5')
            ->assertOk()
            ->assertSee('Halaman ini kosong.')
            ->assertSee('Kembali ke halaman 1');
    }

    public function test_guest_can_search_and_form_is_prefilled(): void
    {
        $this->design($this->architectA, 'Rumah Asri');

        $this->get('/cari?q=Asri&category=modern&sort=price_asc')
            ->assertOk()
            ->assertSee('Cari Desain dan Arsitek')
            ->assertSee('value="Asri"', false)
            ->assertSee('Semua lokasi')
            ->assertSee('Reset filter')
            ->assertSee('Jawa Barat');
    }

    public function test_no_n_plus_one(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            Design::factory()->withImages()->create(['architect_id' => $this->architectA->id, 'category_id' => $this->modern->id, 'title' => "Desain {$i}"]);
        }

        Model::preventLazyLoading();
        try {
            $this->get('/cari?q=Desain')->assertOk()->assertSee('5 desain ditemukan');
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
