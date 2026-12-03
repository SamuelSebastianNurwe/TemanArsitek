<?php

namespace Tests\Feature\Portfolio;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Models\PortfolioImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioWebTest extends TestCase
{
    use RefreshDatabase;

    private const INDEX_URL = '/arsitek/portofolio';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function jpg(string $name = 'foto.jpg', int $kb = 10): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'image/jpeg');
    }

    /**
     * @return array<string, mixed>
     */
    private function validData(array $override = []): array
    {
        return array_merge([
            'title' => 'Rumah Tropis Antapani',
            'description' => 'Konsep tropis.',
            'building_type' => 'residential',
            'year' => 2025,
            'location' => 'Antapani, Bandung',
            'images' => [$this->jpg('a.jpg'), $this->jpg('b.jpg')],
            'captions' => ['Fasad depan', 'Ruang tamu'],
        ], $override);
    }

    private function storedPortfolio(ArchitectProfile $owner, int $images = 2): Portfolio
    {
        $portfolio = Portfolio::factory()->approved()->create(['architect_id' => $owner->id, 'title' => 'Karya Lama']);
        foreach (range(1, $images) as $i) {
            $path = "portfolio-images/lama-{$i}.jpg";
            Storage::disk('public')->put($path, 'x');
            PortfolioImage::factory()->create(['portfolio_id' => $portfolio->id, 'image_url' => $path, 'sort_order' => $i]);
        }

        return $portfolio;
    }

    public function test_index_lists_own_portfolios_with_status_and_counts(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $admin = User::factory()->admin()->create();
        Portfolio::factory()->pending()->create(['architect_id' => $owner->id, 'title' => 'Karya Menunggu']);
        Portfolio::factory()->approved($admin)->create(['architect_id' => $owner->id, 'title' => 'Karya Disetujui']);
        Portfolio::factory()->rejected('Foto kurang jelas', $admin)->create(['architect_id' => $owner->id, 'title' => 'Karya Ditolak']);
        Portfolio::factory()->pending()->create(['title' => 'Karya Orang Lain']);

        $this->actingAs($owner->user)->get(self::INDEX_URL)
            ->assertOk()
            ->assertSee('Portofolio Saya')
            ->assertSee(['Karya Menunggu', 'Karya Disetujui', 'Karya Ditolak'])
            ->assertSee('Alasan:')
            ->assertSee('Foto kurang jelas')
            ->assertDontSee('Karya Orang Lain');

        $this->actingAs($owner->user)->get(self::INDEX_URL.'?status=rejected')
            ->assertOk()
            ->assertSee('Karya Ditolak')
            ->assertDontSee('Karya Menunggu')
            ->assertDontSee('Karya Disetujui');
    }

    public function test_index_links_public_page_only_for_approved_and_visible(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = ArchitectProfile::factory()->verified()->create();
        $approved = Portfolio::factory()->approved($admin)->create(['architect_id' => $owner->id]);
        $pending = Portfolio::factory()->pending()->create(['architect_id' => $owner->id]);

        $response = $this->actingAs($owner->user)->get(self::INDEX_URL)->assertOk();
        $response->assertSee(route('portfolio.public.show', $approved->id), false);
        $response->assertDontSee(route('portfolio.public.show', $pending->id), false);
        $response->assertSee('Lihat halaman publik');
    }

    public function test_index_hides_public_link_when_profile_not_visible(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = ArchitectProfile::factory()->draft()->create();
        $approved = Portfolio::factory()->approved($admin)->create(['architect_id' => $owner->id]);

        $this->actingAs($owner->user)->get(self::INDEX_URL)->assertOk()
            ->assertDontSee(route('portfolio.public.show', $approved->id), false);
    }

    public function test_new_portfolio_defaults_to_pending_status_enum(): void
    {
        $this->assertSame(PortfolioStatus::Pending->value, (new Portfolio)->getAttributes()['status']);
    }

    public function test_index_past_last_page_shows_back_link(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        Portfolio::factory()->create(['architect_id' => $owner->id]);

        $this->actingAs($owner->user)->get(self::INDEX_URL.'?page=99')
            ->assertOk()
            ->assertSee('Halaman ini kosong.')
            ->assertDontSee('Belum ada portofolio');
    }

    public function test_index_empty_state(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($owner->user)->get(self::INDEX_URL)
            ->assertOk()
            ->assertSee('Belum ada portofolio. Tambahkan karya pertama Anda.');
    }

    public function test_index_rejects_invalid_status_filter(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($owner->user)->get(self::INDEX_URL.'?status=xyz')->assertSessionHasErrors('status');
    }

    public function test_create_form_renders(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->get('/arsitek/portofolio/tambah')
            ->assertOk()
            ->assertSee('Tambah portofolio')
            ->assertSee('multipart/form-data', false)
            ->assertSee('Sebelum menyimpan');
    }

    public function test_store_creates_pending_portfolio(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::INDEX_URL, $this->validData())
            ->assertRedirect(route('portfolio.index'))
            ->assertSessionHas('status', 'Portofolio disimpan dan menunggu tinjauan admin.');

        $portfolio = Portfolio::sole();
        $this->assertSame(PortfolioStatus::Pending, $portfolio->status);
        $this->assertSame($owner->id, $portfolio->architect_id);
        $this->assertCount(2, $portfolio->images);
        $this->assertSame('Fasad depan', $portfolio->images[0]->caption);
        Storage::disk('public')->assertCount('portfolio-images', 2);
    }

    public function test_store_validation_errors_keep_old_input(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::INDEX_URL, [
            'title' => 'Rumah Uji',
            'images' => [UploadedFile::fake()->create('denah.pdf', 100, 'application/pdf')],
        ])
            ->assertSessionHasErrors(['building_type', 'year', 'location', 'images.0'])
            ->assertSessionHasInput('title', 'Rumah Uji');

        $this->assertSame(0, Portfolio::count());
    }

    public function test_store_requires_at_least_one_image(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::INDEX_URL, $this->validData(['images' => []]))
            ->assertSessionHasErrors(['images' => 'Pilih minimal satu foto karya.']);
    }

    public function test_store_rejects_image_over_5mb(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::INDEX_URL, $this->validData(['images' => [$this->jpg('besar.jpg', 5121)]]))
            ->assertSessionHasErrors(['images.0' => 'Ukuran foto maksimal 5 MB.']);
    }

    public function test_store_rejects_future_year(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::INDEX_URL, $this->validData(['year' => now()->year + 1]))
            ->assertSessionHasErrors('year');
    }

    public function test_post_too_large_returns_friendly_413_page(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->from(route('portfolio.create'))
            ->call('POST', route('portfolio.store'), [], [], [], ['CONTENT_LENGTH' => 1024 ** 4])
            ->assertStatus(413)
            ->assertSee('Ukuran total berkas terlalu besar. Kurangi jumlah atau ukuran foto.');
    }

    public function test_post_too_large_returns_json_for_api_clients(): void
    {
        $this->call('POST', '/api/v1/portfolio/portfolios', [], [], [], [
            'CONTENT_LENGTH' => 1024 ** 4,
            'HTTP_ACCEPT' => 'application/json',
        ])
            ->assertStatus(413)
            ->assertJson(['message' => 'Ukuran total berkas terlalu besar. Kurangi jumlah atau ukuran foto.']);
    }

    public function test_edit_and_update_reset_to_pending(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $portfolio = $this->storedPortfolio($owner);

        $this->actingAs($owner->user)->get("/arsitek/portofolio/{$portfolio->id}/ubah")
            ->assertOk()
            ->assertSee('Ubah portofolio')
            ->assertSee('Karya Lama')
            ->assertSee('Hapus foto ini');

        $this->actingAs($owner->user)->put("/arsitek/portofolio/{$portfolio->id}", $this->validData(['title' => 'Judul Baru', 'images' => []]))
            ->assertRedirect(route('portfolio.index'))
            ->assertSessionHas('status', 'Portofolio diperbarui dan dikirim untuk ditinjau ulang.');

        $portfolio->refresh();
        $this->assertSame('Judul Baru', $portfolio->title);
        $this->assertSame(PortfolioStatus::Pending, $portfolio->status);
    }

    public function test_update_can_remove_and_add_images(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $portfolio = $this->storedPortfolio($owner);
        $removed = $portfolio->images->first();

        $this->actingAs($owner->user)->put("/arsitek/portofolio/{$portfolio->id}", $this->validData([
            'images' => [$this->jpg('baru.jpg')],
            'captions' => ['Foto baru'],
            'remove_image_ids' => [$removed->id],
        ]))->assertRedirect(route('portfolio.index'));

        $this->assertDatabaseMissing('portfolio_images', ['id' => $removed->id]);
        $this->assertSame(2, $portfolio->images()->count());
        Storage::disk('public')->assertMissing($removed->image_url);
    }

    public function test_update_cannot_remove_all_images(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $portfolio = $this->storedPortfolio($owner, 1);

        $this->actingAs($owner->user)->put("/arsitek/portofolio/{$portfolio->id}", $this->validData([
            'images' => [],
            'remove_image_ids' => [$portfolio->images->first()->id],
        ]))->assertSessionHasErrors('images');

        $this->assertSame(1, $portfolio->images()->count());
    }

    public function test_destroy_deletes_portfolio_and_files(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $portfolio = $this->storedPortfolio($owner);
        $paths = $portfolio->images->pluck('image_url');

        $this->actingAs($owner->user)->delete("/arsitek/portofolio/{$portfolio->id}")
            ->assertRedirect(route('portfolio.index'))
            ->assertSessionHas('status', 'Portofolio dihapus.');

        $this->assertModelMissing($portfolio);
        $paths->each(fn ($path) => Storage::disk('public')->assertMissing($path));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $portfolio = Portfolio::factory()->create();

        $this->get(self::INDEX_URL)->assertRedirect(route('login'));
        $this->get('/arsitek/portofolio/tambah')->assertRedirect(route('login'));
        $this->post(self::INDEX_URL, [])->assertRedirect(route('login'));
        $this->get("/arsitek/portofolio/{$portfolio->id}/ubah")->assertRedirect(route('login'));
        $this->put("/arsitek/portofolio/{$portfolio->id}", [])->assertRedirect(route('login'));
        $this->delete("/arsitek/portofolio/{$portfolio->id}")->assertRedirect(route('login'));
    }

    public function test_non_architect_gets_403(): void
    {
        $this->actingAs(User::factory()->client()->create())->get(self::INDEX_URL)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(self::INDEX_URL)->assertForbidden();
    }

    public function test_other_architect_gets_403_on_edit_update_destroy(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $intruder = ArchitectProfile::factory()->verified()->create();
        $portfolio = $this->storedPortfolio($owner);

        $this->actingAs($intruder->user);
        $this->get("/arsitek/portofolio/{$portfolio->id}/ubah")->assertForbidden();
        $this->put("/arsitek/portofolio/{$portfolio->id}", $this->validData(['title' => 'Dibajak']))->assertForbidden();
        $this->delete("/arsitek/portofolio/{$portfolio->id}")->assertForbidden();

        $portfolio->refresh();
        $this->assertSame('Karya Lama', $portfolio->title);
        $this->assertSame(2, $portfolio->images()->count());
        Storage::disk('public')->assertExists('portfolio-images/lama-1.jpg');
    }

    public function test_menu_links_portfolio_page(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->get('/arsitek/profil')->assertSee(route('portfolio.index'));
    }
}
