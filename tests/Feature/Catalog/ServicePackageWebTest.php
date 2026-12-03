<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Enums\ServicePackageType;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicePackageWebTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/arsitek/layanan';

    /**
     * @return array<string, mixed>
     */
    private function validData(array $override = []): array
    {
        return array_merge([
            'type' => 'project',
            'name' => 'Paket Rumah Tinggal',
            'description' => 'Desain lengkap.',
            'price_min' => 'Rp 3.500.000',
            'price_max' => '',
            'is_active' => '1',
        ], $override);
    }

    public function test_index_lists_own_packages_and_empty_state(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($owner->user)->get(self::URL)
            ->assertOk()
            ->assertSee('Layanan &amp; Harga', false)
            ->assertSee('Belum ada paket. Tambahkan paket konsultasi atau paket proyek.');

        ServicePackage::factory()->create(['architect_id' => $owner->id, 'name' => 'Paket Milik Saya']);
        ServicePackage::factory()->inactive()->create(['architect_id' => $owner->id, 'name' => 'Paket Mati']);
        ServicePackage::factory()->create(['name' => 'Paket Orang Lain']);

        $this->actingAs($owner->user)->get(self::URL)
            ->assertSee('Paket Milik Saya')
            ->assertSee('Nonaktif')
            ->assertDontSee('Paket Orang Lain');
    }

    public function test_store_project_package_with_dotted_price(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::URL, $this->validData())
            ->assertRedirect(route('catalog.packages.index'))
            ->assertSessionHas('status', 'Paket disimpan.');

        $package = ServicePackage::firstOrFail();
        $this->assertSame(3_500_000, $package->price_min);
        $this->assertNull($package->price_max);
        $this->assertSame(ServicePackageType::Project, $package->type);
        $this->assertTrue($package->is_active);
        $this->assertSame($owner->id, $package->architect_id);
    }

    public function test_consultation_with_max_price_is_rejected(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::URL, $this->validData(['type' => 'consultation', 'price_min' => '250.000', 'price_max' => '500.000']))
            ->assertSessionHasErrors(['price_max' => 'Konsultasi berbayar memakai harga tetap; kosongkan harga maksimum.']);

        $this->assertSame(0, ServicePackage::count());
    }

    public function test_price_rules(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->post(self::URL, $this->validData(['price_min' => '20.000.000', 'price_max' => '10.000.000']))
            ->assertSessionHasErrors(['price_max' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.']);

        $tooHigh = (string) (config('teman_arsitek.catalog.max_price') + 1);
        $this->actingAs($owner->user)->post(self::URL, $this->validData(['price_min' => $tooHigh]))
            ->assertSessionHasErrors('price_min');
    }

    public function test_required_fields(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($owner->user)->from(route('catalog.packages.create'))->post(self::URL, ['description' => 'x'])
            ->assertRedirect(route('catalog.packages.create'))
            ->assertSessionHasErrors([
                'type' => 'Pilih jenis paket.',
                'name' => 'Nama paket wajib diisi.',
                'price_min' => 'Harga wajib diisi.',
            ])
            ->assertSessionHasInput('description');
    }

    public function test_inactive_when_checkbox_missing(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();
        $data = $this->validData();
        unset($data['is_active']);

        $this->actingAs($owner->user)->post(self::URL, $data)->assertSessionHasNoErrors();

        $this->assertFalse(ServicePackage::firstOrFail()->is_active);
    }

    public function test_update_and_destroy_by_owner(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $package = ServicePackage::factory()->create(['architect_id' => $owner->id]);

        $this->actingAs($owner->user)->get(route('catalog.packages.edit', $package))->assertOk();

        $this->actingAs($owner->user)->put(route('catalog.packages.update', $package), $this->validData([
            'type' => 'consultation', 'name' => 'Konsultasi 1 Jam', 'price_min' => '300.000',
        ]))->assertRedirect(route('catalog.packages.index'))->assertSessionHas('status', 'Paket diperbarui.');

        $package->refresh();
        $this->assertSame('Konsultasi 1 Jam', $package->name);
        $this->assertSame(300_000, $package->price_min);
        $this->assertSame(ServicePackageType::Consultation, $package->type);

        $this->actingAs($owner->user)->delete(route('catalog.packages.destroy', $package))
            ->assertRedirect(route('catalog.packages.index'))
            ->assertSessionHas('status', 'Paket dihapus.');
        $this->assertModelMissing($package);
    }

    public function test_other_architect_403(): void
    {
        $package = ServicePackage::factory()->create(['name' => 'Milik A']);
        $other = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($other->user)->get(route('catalog.packages.edit', $package))->assertForbidden();
        $this->actingAs($other->user)->put(route('catalog.packages.update', $package), $this->validData())->assertForbidden();
        $this->actingAs($other->user)->delete(route('catalog.packages.destroy', $package))->assertForbidden();

        $this->assertSame('Milik A', $package->fresh()->name);
    }

    public function test_guest_redirected_client_admin_403(): void
    {
        $this->get(self::URL)->assertRedirect(route('login'));
        $this->post(self::URL, [])->assertRedirect(route('login'));

        $this->actingAs(User::factory()->client()->create())->get(self::URL)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(self::URL)->assertForbidden();
    }
}
