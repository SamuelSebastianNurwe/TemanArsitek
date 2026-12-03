<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Catalog\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLocationTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/catalog/admin/locations';

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function asApi(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    public function test_admin_creates_location(): void
    {
        $this->actingAs($this->admin())
            ->post(route('catalog.admin.locations.store'), ['name' => 'Garut Uji', 'type' => 'kota', 'province' => 'Jawa Barat'])
            ->assertRedirect(route('catalog.admin.locations.index'))
            ->assertSessionHas('status', 'Lokasi ditambahkan.');

        $this->assertDatabaseHas('locations', ['name' => 'Garut Uji', 'type' => 'kota', 'province' => 'Jawa Barat']);
    }

    public function test_same_name_different_type_allowed(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('catalog.admin.locations.store'), ['name' => 'Garut Uji', 'type' => 'kota', 'province' => 'Jawa Barat'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('catalog.admin.locations.store'), ['name' => 'Garut Uji', 'type' => 'kabupaten', 'province' => 'Jawa Barat'])->assertSessionHasNoErrors();

        $this->assertSame(2, Location::where('name', 'Garut Uji')->count());
    }

    public function test_duplicate_type_and_name_rejected(): void
    {
        Location::factory()->create(['name' => 'Garut Uji', 'type' => 'kota']);

        $this->actingAs($this->admin())
            ->post(route('catalog.admin.locations.store'), ['name' => 'Garut Uji', 'type' => 'kota', 'province' => 'Jawa Barat'])
            ->assertSessionHasErrors(['name' => 'Lokasi ini sudah terdaftar.']);

        $this->actingAs($this->admin())
            ->post(route('catalog.admin.locations.store'), ['name' => '', 'type' => 'desa', 'province' => ''])
            ->assertSessionHasErrors([
                'name' => 'Nama kota/kabupaten wajib diisi.',
                'type' => 'Pilih jenis: Kota atau Kabupaten.',
                'province' => 'Provinsi wajib diisi.',
            ]);
    }

    public function test_update_and_edit_page(): void
    {
        $location = Location::factory()->create(['name' => 'Lama Uji', 'type' => 'kota']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('catalog.admin.locations.edit', $location))->assertOk()->assertSee('Lama Uji');

        $this->actingAs($admin)
            ->put(route('catalog.admin.locations.update', $location), ['name' => 'Lama Uji', 'type' => 'kabupaten', 'province' => 'Banten'])
            ->assertRedirect(route('catalog.admin.locations.index'))
            ->assertSessionHas('status', 'Lokasi diperbarui.');

        $this->assertDatabaseHas('locations', ['id' => $location->id, 'type' => 'kabupaten', 'province' => 'Banten']);
    }

    public function test_delete_unused_location(): void
    {
        $location = Location::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('catalog.admin.locations.destroy', $location))
            ->assertRedirect(route('catalog.admin.locations.index'))
            ->assertSessionHas('status', 'Lokasi dihapus.');

        $this->assertModelMissing($location);
    }

    public function test_delete_in_use_location_is_refused(): void
    {
        $location = Location::factory()->create(['name' => 'Dipakai Uji', 'type' => 'kota']);
        ArchitectProfile::factory()->count(2)->create(['location_id' => $location->id]);

        $this->actingAs($this->admin())
            ->delete(route('catalog.admin.locations.destroy', $location))
            ->assertSessionHasErrors(['location' => 'Lokasi "Kota Dipakai Uji" masih dipakai oleh 2 arsitek dan tidak bisa dihapus.']);

        $this->assertModelExists($location);
    }

    public function test_province_filter(): void
    {
        Location::factory()->create(['name' => 'Sulsel Uji', 'type' => 'kota', 'province' => 'Sulawesi Selatan']);
        Location::factory()->create(['name' => 'Banten Uji', 'type' => 'kota', 'province' => 'Banten']);
        ArchitectProfile::factory()->create(['location_id' => Location::where('name', 'Sulsel Uji')->value('id')]);

        $this->actingAs($this->admin())
            ->get(route('catalog.admin.locations.index', ['province' => 'Sulawesi Selatan']))
            ->assertOk()
            ->assertSee('Kota Sulsel Uji')
            ->assertSee('1 arsitek')
            ->assertDontSee('Banten Uji');
    }

    public function test_guest_redirected_and_non_admin_403(): void
    {
        $location = Location::factory()->create();

        $this->get(route('catalog.admin.locations.index'))->assertRedirect(route('login'));

        foreach ([User::factory()->client()->create(), User::factory()->architect()->create()] as $user) {
            $this->actingAs($user)->get(route('catalog.admin.locations.index'))->assertForbidden();
            $this->actingAs($user)->delete(route('catalog.admin.locations.destroy', $location))->assertForbidden();
        }
        $this->assertModelExists($location);
    }

    public function test_api_crud_422_401_403(): void
    {
        $admin = $this->admin();
        $payload = ['name' => 'Api Uji', 'type' => 'kota', 'province' => 'Jawa Barat'];

        $id = $this->asApi($admin)->postJson(self::API, $payload)
            ->assertCreated()
            ->assertJsonPath('message', 'Lokasi ditambahkan.')
            ->assertJsonPath('data.label', 'Kota Api Uji')
            ->json('data.id');

        $this->asApi($admin)->postJson(self::API, $payload)->assertStatus(422)->assertJsonValidationErrors(['name']);

        $this->asApi($admin)->putJson(self::API.'/'.$id, ['name' => 'Api Ubah', 'type' => 'kabupaten', 'province' => 'Banten'])
            ->assertOk()
            ->assertJsonPath('data.label', 'Kabupaten Api Ubah');

        $this->asApi($admin)->getJson(self::API.'?province=Banten')
            ->assertOk()
            ->assertJsonPath('data.0.architect_profiles_count', 0)
            ->assertJsonStructure(['data', 'meta']);

        ArchitectProfile::factory()->create(['location_id' => $id]);
        $this->asApi($admin)->deleteJson(self::API.'/'.$id)->assertStatus(422)->assertJsonValidationErrors(['location']);

        ArchitectProfile::query()->where('location_id', $id)->update(['location_id' => null]);
        $this->asApi($admin)->deleteJson(self::API.'/'.$id)->assertOk()->assertJsonPath('message', 'Lokasi dihapus.');

        $this->withoutToken()->getJson(self::API)->assertUnauthorized();
        $this->asApi(User::factory()->client()->create())->getJson(self::API)->assertForbidden();
        $this->asApi(User::factory()->architect()->create())->postJson(self::API, $payload)->assertForbidden();
    }
}
