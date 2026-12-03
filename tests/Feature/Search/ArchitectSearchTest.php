<?php

namespace Tests\Feature\Search;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchitectSearchTest extends TestCase
{
    use RefreshDatabase;

    private function city(string $name): Location
    {
        return Location::query()->where('type', LocationType::City)->where('name', $name)->firstOrFail();
    }

    private function architect(string $name, ?Location $location = null, array $attributes = []): ArchitectProfile
    {
        $profile = ArchitectProfile::factory()->verified()->create(array_merge(
            ['location_id' => $location?->id, 'specialization' => 'Rumah tinggal'],
            $attributes,
        ));
        $profile->user->update(['name' => $name]);

        return $profile;
    }

    private function package(ArchitectProfile $profile, int $min, ?int $max = null, bool $active = true): ServicePackage
    {
        return ServicePackage::factory()->create([
            'architect_id' => $profile->id,
            'price_min' => $min,
            'price_max' => $max,
            'is_active' => $active,
        ]);
    }

    public function test_architects_tab_lists_only_publicly_visible(): void
    {
        $this->architect('Arsitek Publik');
        ArchitectProfile::factory()->create()->user->update(['name' => 'Arsitek Pending']);
        $inactive = $this->architect('Arsitek Nonaktif');
        $inactive->user->forceFill(['status' => UserStatus::Inactive])->save();

        $this->get('/cari?type=architects')
            ->assertOk()
            ->assertSee('1 arsitek ditemukan')
            ->assertSee('Arsitek Publik')
            ->assertDontSee('Arsitek Pending')
            ->assertDontSee('Arsitek Nonaktif');
    }

    public function test_keyword_matches_name_and_specialization(): void
    {
        $this->architect('Andini Pratama');
        $this->architect('Bayu Wirawan', null, ['specialization' => 'Desain tropis']);

        $this->get('/cari?type=architects&q=Andini')->assertSee('Andini Pratama')->assertDontSee('Bayu Wirawan');
        $this->get('/cari?type=architects&q=tropis')->assertSee('Bayu Wirawan')->assertDontSee('Andini Pratama');
        $this->get('/cari?type=architects&q=zzz')->assertSee('Tidak ada hasil yang cocok.');
    }

    public function test_location_filter(): void
    {
        $this->architect('Arsitek Bandung', $this->city('Bandung'));
        $this->architect('Arsitek Bogor', $this->city('Bogor'));

        $this->get('/cari?type=architects&location='.$this->city('Bogor')->id)
            ->assertSee('Arsitek Bogor')
            ->assertDontSee('Arsitek Bandung');
    }

    public function test_category_filter_via_published_designs(): void
    {
        $modern = Category::query()->where('slug', 'modern')->firstOrFail();
        $tropical = Category::query()->where('slug', 'tropis')->firstOrFail();
        $withPublished = $this->architect('Punya Tropis');
        $withDraft = $this->architect('Hanya Draf');
        $other = $this->architect('Punya Modern');
        Design::factory()->create(['architect_id' => $withPublished->id, 'category_id' => $tropical->id]);
        Design::factory()->draft()->create(['architect_id' => $withDraft->id, 'category_id' => $tropical->id]);
        Design::factory()->create(['architect_id' => $other->id, 'category_id' => $modern->id]);

        $this->get('/cari?type=architects&category=tropis')
            ->assertSee('1 arsitek ditemukan')
            ->assertSee('Punya Tropis')
            ->assertDontSee('Hanya Draf')
            ->assertDontSee('Punya Modern');
    }

    public function test_price_filter_via_active_packages(): void
    {
        $cheap = $this->architect('Paket Murah');
        $inactive = $this->architect('Paket Nonaktif');
        $pricey = $this->architect('Paket Mahal');
        $this->package($cheap, 5_000_000, 15_000_000);
        $this->package($inactive, 10_000_000, null, false);
        $this->package($pricey, 40_000_000, 60_000_000);

        $this->get('/cari?type=architects&min_price=12000000&max_price=25000000')
            ->assertSee('1 arsitek ditemukan')
            ->assertSee('Paket Murah')
            ->assertDontSee('Paket Nonaktif')
            ->assertDontSee('Paket Mahal');
    }

    public function test_sort_by_starting_price_with_architects_without_packages_last(): void
    {
        $this->package($this->architect('Menengah'), 20_000_000);
        $this->package($this->architect('Termurah'), 5_000_000);
        $this->architect('Tanpa Paket');
        $this->package($this->architect('Termahal'), 50_000_000);

        $this->get('/cari?type=architects&sort=price_asc')
            ->assertSeeInOrder(['Termurah', 'Menengah', 'Termahal', 'Tanpa Paket']);
        $this->get('/cari?type=architects&sort=price_desc')
            ->assertSeeInOrder(['Termahal', 'Menengah', 'Termurah', 'Tanpa Paket']);
    }

    public function test_tab_keeps_query_string(): void
    {
        $this->get('/cari?type=architects&q=Andini')
            ->assertOk()
            ->assertSee('q=Andini', false)
            ->assertSee('type=designs', false);
    }

    public function test_no_n_plus_one(): void
    {
        foreach (range(1, 3) as $index) {
            $profile = $this->architect('Arsitek '.$index, $this->city('Bandung'));
            $this->package($profile, 5_000_000 * $index);
        }

        Model::preventLazyLoading();

        try {
            $this->get('/cari?type=architects&sort=price_asc')->assertOk()->assertSee('Mulai dari');
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
