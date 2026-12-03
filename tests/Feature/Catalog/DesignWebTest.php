<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\DesignImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DesignWebTest extends TestCase
{
    use RefreshDatabase;

    private const INDEX_URL = '/arsitek/desain';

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
            'title' => 'Rumah Tropis Minimalis',
            'category_id' => Category::query()->value('id'),
            'description' => 'Desain dua lantai.',
            'price_min' => 'Rp 5.000.000',
            'price_max' => '15.000.000',
            'status' => 'published',
            'images' => [$this->jpg('a.jpg'), $this->jpg('b.jpg')],
            'captions' => ['Fasad', 'Dapur'],
        ], $override);
    }

    private function storedDesign(ArchitectProfile $owner, array $attributes = [], int $images = 2): Design
    {
        $design = Design::factory()->create(array_merge(['architect_id' => $owner->id, 'title' => 'Desain Lama'], $attributes));
        foreach (range(1, $images) as $i) {
            $path = "design-images/lama-{$i}.jpg";
            Storage::disk('public')->put($path, 'x');
            DesignImage::factory()->create(['design_id' => $design->id, 'image_url' => $path, 'sort_order' => $i]);
        }

        return $design;
    }

    public function test_store_creates_design_and_redirects(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::INDEX_URL, $this->validData())
            ->assertRedirect(route('catalog.designs.index'))
            ->assertSessionHas('status', 'Desain disimpan.');

        $design = Design::firstOrFail();
        $this->assertSame(5_000_000, $design->price_min);
        $this->assertSame(15_000_000, $design->price_max);
        $this->assertSame(DesignStatus::Published, $design->status);
        $this->assertSame($owner->id, $design->architect_id);
        $this->assertCount(2, $design->images);
    }

    public function test_store_validation_errors_keep_old_input(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->from(route('catalog.designs.create'))
            ->post(self::INDEX_URL, ['title' => 'Rumah Uji', 'status' => 'draft'])
            ->assertRedirect(route('catalog.designs.create'))
            ->assertSessionHasErrors(['category_id', 'price_min', 'price_max', 'images'])
            ->assertSessionHasInput('title');

        $this->assertSame(0, Design::count());
    }

    public function test_price_max_below_min_is_rejected(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::INDEX_URL, $this->validData(['price_min' => '20.000.000', 'price_max' => '10.000.000']))
            ->assertSessionHasErrors(['price_max' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.']);
    }

    public function test_price_above_configured_maximum_is_rejected(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();
        $tooHigh = (string) (config('teman_arsitek.catalog.max_price') + 1);

        $this->actingAs($owner->user)->post(self::INDEX_URL, $this->validData(['price_min' => '1000', 'price_max' => $tooHigh]))
            ->assertSessionHasErrors('price_max');
    }

    public function test_architect_cannot_choose_hidden_status(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::INDEX_URL, $this->validData(['status' => 'hidden']))
            ->assertSessionHasErrors('status');
        $this->assertSame(0, Design::count());
    }

    public function test_store_rejects_image_over_5mb(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::INDEX_URL, $this->validData(['images' => [$this->jpg('besar.jpg', 5121)]]))
            ->assertSessionHasErrors(['images.0' => 'Ukuran foto maksimal 5 MB.']);
    }

    public function test_index_lists_own_designs_with_tabs_and_hidden_reason(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $this->storedDesign($owner, ['title' => 'Desain Terbit']);
        $this->storedDesign($owner, ['title' => 'Desain Draf', 'status' => DesignStatus::Draft, 'published_at' => null]);
        $this->storedDesign($owner, ['title' => 'Desain Diblokir', 'status' => DesignStatus::Hidden, 'hidden_reason' => 'Memuat watermark']);
        Design::factory()->create(['title' => 'Milik Orang Lain']);

        $this->actingAs($owner->user)->get(self::INDEX_URL)
            ->assertOk()
            ->assertSee('Desain Saya')
            ->assertSee('Desain Terbit')
            ->assertSee('Desain Draf')
            ->assertSee('Disembunyikan admin: Memuat watermark')
            ->assertSee('Tambah Desain')
            ->assertDontSee('Milik Orang Lain');

        $this->actingAs($owner->user)->get(self::INDEX_URL.'?status=draft')
            ->assertSee('Desain Draf')
            ->assertDontSee('Desain Terbit');
    }

    public function test_index_empty_state_and_past_last_page(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($owner->user)->get(self::INDEX_URL)
            ->assertSee('Belum ada desain. Tambahkan desain pertama Anda.');

        $this->storedDesign($owner);
        $this->actingAs($owner->user)->get(self::INDEX_URL.'?page=99')
            ->assertOk()
            ->assertSee('Halaman ini kosong.')
            ->assertDontSee('Belum ada desain');
    }

    public function test_create_form_renders(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->get(route('catalog.designs.create'))
            ->assertOk()
            ->assertSee('Informasi desain')
            ->assertSee('Kisaran harga')
            ->assertSee('Harga bersifat indikatif dan bukan penawaran resmi.')
            ->assertSee('Simpan sebagai draf')
            ->assertSee('multipart/form-data', false);
    }

    public function test_edit_update_and_destroy_by_owner(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $design = $this->storedDesign($owner);
        $removeId = $design->images()->first()->id;

        $this->actingAs($owner->user)->get(route('catalog.designs.edit', $design))
            ->assertOk()
            ->assertSee('Desain Lama')
            ->assertSee('Hapus foto ini');

        $this->actingAs($owner->user)->put(route('catalog.designs.update', $design), $this->validData([
            'title' => 'Desain Baru',
            'status' => 'draft',
            'images' => [],
            'remove_image_ids' => [$removeId],
        ]))->assertRedirect(route('catalog.designs.index'))
            ->assertSessionHas('status', 'Desain diperbarui.');

        $design->refresh();
        $this->assertSame('Desain Baru', $design->title);
        $this->assertSame(DesignStatus::Draft, $design->status);
        $this->assertSame(1, $design->images()->count());

        $this->actingAs($owner->user)->delete(route('catalog.designs.destroy', $design))
            ->assertRedirect(route('catalog.designs.index'))
            ->assertSessionHas('status', 'Desain dihapus.');
        $this->assertSame(0, Design::count());
    }

    public function test_update_of_hidden_design_ignores_status(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $design = $this->storedDesign($owner, ['status' => DesignStatus::Hidden, 'hidden_reason' => 'Melanggar aturan']);

        $this->actingAs($owner->user)->get(route('catalog.designs.edit', $design))
            ->assertOk()
            ->assertSee('Desain ini disembunyikan admin: Melanggar aturan.')
            ->assertDontSee('Simpan sebagai draf');

        $data = $this->validData(['title' => 'Judul Diperbaiki', 'images' => []]);
        unset($data['status']);
        $this->actingAs($owner->user)->put(route('catalog.designs.update', $design), $data)
            ->assertSessionDoesntHaveErrors();

        $design->refresh();
        $this->assertSame('Judul Diperbaiki', $design->title);
        $this->assertSame(DesignStatus::Hidden, $design->status);
    }

    public function test_other_architect_gets_403(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $design = $this->storedDesign($owner);
        $other = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($other->user)->get(route('catalog.designs.edit', $design))->assertForbidden();
        $this->actingAs($other->user)->put(route('catalog.designs.update', $design), $this->validData())->assertForbidden();
        $this->actingAs($other->user)->delete(route('catalog.designs.destroy', $design))->assertForbidden();
        $this->assertSame('Desain Lama', $design->fresh()->title);
    }

    public function test_guest_redirected_to_login(): void
    {
        $this->get(self::INDEX_URL)->assertRedirect(route('login'));
        $this->post(self::INDEX_URL, [])->assertRedirect(route('login'));
    }

    public function test_client_and_admin_get_403(): void
    {
        $this->actingAs(User::factory()->client()->create())->get(self::INDEX_URL)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(self::INDEX_URL)->assertForbidden();
    }
}
