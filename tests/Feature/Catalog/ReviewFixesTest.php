<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    private const HUGE_ID = '99999999999999999999';

    /**
     * @return array<string, array{0: string}>
     */
    public static function hugeIdUrls(): array
    {
        return [
            'desain publik' => ['/desain/'.self::HUGE_ID],
            'api desain' => ['/api/v1/catalog/designs/'.self::HUGE_ID],
            'profil arsitek' => ['/arsitek/'.self::HUGE_ID],
        ];
    }

    /**
     * @dataProvider hugeIdUrls
     */
    public function test_huge_numeric_id_returns_404(string $url): void
    {
        $this->get($url, ['Accept' => 'application/json'])->assertNotFound();
        $this->get($url)->assertNotFound();
    }

    public function test_invalid_architect_design_filter_redirects_without_query(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->get('/arsitek/desain?status=ngawur')
            ->assertRedirect(route('catalog.designs.index'));
        $this->actingAs($owner->user)->get(route('catalog.designs.index'))->assertOk();
    }

    public function test_invalid_admin_design_filter_redirects_without_query(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/desain?status=ngawur&search=x')
            ->assertRedirect(route('catalog.admin.designs.index'));
        $this->actingAs($admin)->get(route('catalog.admin.designs.index'))->assertOk();
    }

    public function test_invalid_reference_filter_redirects_to_same_page_without_query(): void
    {
        $admin = User::factory()->admin()->create();
        $tooLong = str_repeat('a', 101);

        $this->actingAs($admin)->get('/admin/kategori?search='.$tooLong)
            ->assertRedirect(url('/admin/kategori'));
        $this->actingAs($admin)->get('/admin/lokasi?search='.$tooLong.'&page=2')
            ->assertRedirect(url('/admin/lokasi'));
        $this->actingAs($admin)->get(route('catalog.admin.categories.index'))->assertOk();
        $this->actingAs($admin)->get(route('catalog.admin.locations.index'))->assertOk();
    }

    public function test_punctuation_only_category_name_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('catalog.admin.categories.index'))
            ->post(route('catalog.admin.categories.store'), ['name' => '!!! ---'])
            ->assertSessionHasErrors(['name' => 'Nama harus mengandung huruf atau angka.']);

        $this->assertDatabaseMissing('categories', ['slug' => '']);
        $this->assertSame(0, Category::where('name', '!!! ---')->count());
    }

    public function test_location_scope_orders_city_before_regency(): void
    {
        Location::query()->delete();
        Location::create(['name' => 'Zeta', 'type' => LocationType::Regency, 'province' => 'Provinsi Uji']);
        Location::create(['name' => 'Zeta', 'type' => LocationType::City, 'province' => 'Provinsi Uji']);

        $this->assertSame(
            [LocationType::City, LocationType::Regency],
            Location::ordered()->get()->pluck('type')->all(),
        );
    }

    public function test_captions_follow_sparse_image_keys(): void
    {
        Storage::fake('public');
        $owner = ArchitectProfile::factory()->draft()->create();
        $file = fn (string $name) => UploadedFile::fake()->create($name, 10, 'image/jpeg');

        $this->actingAs($owner->user)->post('/arsitek/desain', [
            'title' => 'Desain Sparse',
            'category_id' => Category::query()->value('id'),
            'price_min' => '1000000',
            'price_max' => '2000000',
            'status' => 'published',
            'images' => [0 => $file('a.jpg'), 2 => $file('b.jpg')],
            'captions' => [2 => 'Dapur'],
        ])->assertSessionHasNoErrors();

        $images = Design::where('title', 'Desain Sparse')->firstOrFail()->images()->orderBy('sort_order')->get();
        $this->assertSame([null, 'Dapur'], $images->pluck('caption')->all());
    }
}
