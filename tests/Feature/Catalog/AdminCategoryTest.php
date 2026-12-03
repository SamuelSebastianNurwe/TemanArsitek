<?php

namespace Tests\Feature\Catalog;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/catalog/admin/categories';

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function asApi(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    public function test_admin_creates_category_with_slug(): void
    {
        $this->actingAs($this->admin())
            ->post(route('catalog.admin.categories.store'), ['name' => 'Rumah Kecil', 'description' => 'Tipe 36'])
            ->assertRedirect(route('catalog.admin.categories.index'))
            ->assertSessionHas('status', 'Kategori ditambahkan.');

        $this->assertDatabaseHas('categories', ['name' => 'Rumah Kecil', 'slug' => 'rumah-kecil', 'description' => 'Tipe 36']);
    }

    public function test_duplicate_slug_gets_suffix(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('catalog.admin.categories.store'), ['name' => 'Rumah Kecil']);
        $this->actingAs($admin)->post(route('catalog.admin.categories.store'), ['name' => 'Rumah-Kecil']);
        $this->actingAs($admin)->post(route('catalog.admin.categories.store'), ['name' => 'Rumah  Kecil!']);

        $this->assertSame(
            ['rumah-kecil', 'rumah-kecil-2', 'rumah-kecil-3'],
            Category::whereIn('name', ['Rumah Kecil', 'Rumah-Kecil', 'Rumah  Kecil!'])->orderBy('id')->pluck('slug')->all(),
        );
    }

    public function test_duplicate_name_rejected(): void
    {
        Category::factory()->create(['name' => 'Minimalis Uji', 'slug' => 'minimalis-uji']);

        $this->actingAs($this->admin())
            ->from(route('catalog.admin.categories.index'))
            ->post(route('catalog.admin.categories.store'), ['name' => 'Minimalis Uji'])
            ->assertRedirect(route('catalog.admin.categories.index'))
            ->assertSessionHasErrors(['name' => 'Kategori dengan nama ini sudah ada.']);

        $this->actingAs($this->admin())
            ->post(route('catalog.admin.categories.store'), ['name' => ''])
            ->assertSessionHasErrors(['name' => 'Nama kategori wajib diisi.']);
    }

    public function test_rename_updates_slug(): void
    {
        $category = Category::factory()->create(['name' => 'Lama Uji', 'slug' => 'lama-uji']);

        $this->actingAs($this->admin())
            ->put(route('catalog.admin.categories.update', $category), ['name' => 'Baru Uji'])
            ->assertRedirect(route('catalog.admin.categories.index'))
            ->assertSessionHas('status', 'Kategori diperbarui.');

        $this->assertSame('baru-uji', $category->fresh()->slug);

        $this->actingAs($this->admin())
            ->put(route('catalog.admin.categories.update', $category), ['name' => 'Baru Uji', 'description' => 'Catatan'])
            ->assertSessionHasNoErrors();
        $this->assertSame('baru-uji', $category->fresh()->slug);
    }

    public function test_edit_page_renders(): void
    {
        $category = Category::factory()->create(['name' => 'Ubah Uji', 'slug' => 'ubah-uji']);

        $this->actingAs($this->admin())
            ->get(route('catalog.admin.categories.edit', $category))
            ->assertOk()
            ->assertSee('Ubah Uji');
    }

    public function test_delete_unused_category(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('catalog.admin.categories.destroy', $category))
            ->assertRedirect(route('catalog.admin.categories.index'))
            ->assertSessionHas('status', 'Kategori dihapus.');

        $this->assertModelMissing($category);
    }

    public function test_delete_in_use_category_is_refused(): void
    {
        $category = Category::factory()->create(['name' => 'Dipakai Uji', 'slug' => 'dipakai-uji']);
        Design::factory()->count(2)->create(['category_id' => $category->id]);

        $this->actingAs($this->admin())
            ->delete(route('catalog.admin.categories.destroy', $category))
            ->assertSessionHasErrors(['category' => 'Kategori "Dipakai Uji" masih dipakai oleh 2 desain dan tidak bisa dihapus.']);

        $this->assertModelExists($category);
    }

    public function test_index_search_and_counts(): void
    {
        $used = Category::factory()->create(['name' => 'Zzz Terpakai', 'slug' => 'zzz-terpakai']);
        Category::factory()->create(['name' => 'Zzz Kosong', 'slug' => 'zzz-kosong']);
        Design::factory()->count(3)->create(['category_id' => $used->id]);

        $this->actingAs($this->admin())
            ->get(route('catalog.admin.categories.index', ['search' => 'Zzz']))
            ->assertOk()
            ->assertSeeInOrder(['Zzz Kosong', '0 desain', 'Zzz Terpakai', '3 desain'])
            ->assertSee('Tambah kategori');

        $this->actingAs($this->admin())
            ->get(route('catalog.admin.categories.index', ['search' => 'tidak-ada-xyz']))
            ->assertOk()
            ->assertSee('Tidak ada kategori yang cocok');
    }

    public function test_guest_redirected_and_non_admin_403(): void
    {
        $category = Category::factory()->create();

        $this->get(route('catalog.admin.categories.index'))->assertRedirect(route('login'));
        $this->post(route('catalog.admin.categories.store'), ['name' => 'X'])->assertRedirect(route('login'));

        foreach ([User::factory()->client()->create(), User::factory()->architect()->create()] as $user) {
            $this->actingAs($user)->get(route('catalog.admin.categories.index'))->assertForbidden();
            $this->actingAs($user)->delete(route('catalog.admin.categories.destroy', $category))->assertForbidden();
        }
        $this->assertModelExists($category);
    }

    public function test_api_crud_422_401_403(): void
    {
        $admin = $this->admin();

        $id = $this->asApi($admin)->postJson(self::API, ['name' => 'Api Uji', 'description' => 'Ket'])
            ->assertCreated()
            ->assertJsonPath('message', 'Kategori ditambahkan.')
            ->assertJsonPath('data.slug', 'api-uji')
            ->json('data.id');

        $this->asApi($admin)->postJson(self::API, ['name' => 'Api Uji'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->asApi($admin)->putJson(self::API.'/'.$id, ['name' => 'Api Ubah'])
            ->assertOk()
            ->assertJsonPath('data.slug', 'api-ubah');

        $this->asApi($admin)->getJson(self::API.'?search=Api Ubah')
            ->assertOk()
            ->assertJsonPath('data.0.designs_count', 0)
            ->assertJsonStructure(['data', 'meta']);

        Design::factory()->create(['category_id' => $id]);
        $this->asApi($admin)->deleteJson(self::API.'/'.$id)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category']);

        Design::query()->where('category_id', $id)->delete();
        $this->asApi($admin)->deleteJson(self::API.'/'.$id)
            ->assertOk()
            ->assertJsonPath('message', 'Kategori dihapus.');

        $this->withoutToken()->getJson(self::API)->assertUnauthorized();
        $this->asApi(User::factory()->client()->create())->getJson(self::API)->assertForbidden();
        $this->asApi(User::factory()->architect()->create())->postJson(self::API, ['name' => 'Z'])->assertForbidden();
    }
}
