<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Services\DesignModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DesignModerationTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/catalog/admin/designs';

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function asApi(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    private function service(): DesignModerationService
    {
        return app(DesignModerationService::class);
    }

    public function test_hide_published_design_removes_it_from_public(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $design = Design::factory()->create(['architect_id' => $profile->id, 'title' => 'Rumah Uji Moderasi']);
        $admin = $this->admin();

        $this->get('/desain/'.$design->id)->assertOk();

        $this->actingAs($admin)
            ->post(route('catalog.admin.designs.hide', $design), ['reason' => 'Memuat watermark situs lain.'])
            ->assertRedirect(route('catalog.admin.designs.show', $design))
            ->assertSessionHas('status', 'Desain "Rumah Uji Moderasi" disembunyikan dari publik.');

        $design->refresh();
        $this->assertSame(DesignStatus::Hidden, $design->status);
        $this->assertSame('Memuat watermark situs lain.', $design->hidden_reason);
        $this->assertSame($admin->id, $design->hidden_by);
        $this->assertNotNull($design->hidden_at);

        $this->get('/desain/'.$design->id)->assertNotFound();

        $this->actingAs($profile->user)
            ->get('/arsitek/desain')
            ->assertOk()
            ->assertSee('Disembunyikan admin: Memuat watermark situs lain.');
    }

    public function test_hide_requires_reason(): void
    {
        $design = Design::factory()->create();

        $this->actingAs($this->admin())
            ->from(route('catalog.admin.designs.show', $design))
            ->post(route('catalog.admin.designs.hide', $design), ['reason' => ''])
            ->assertRedirect(route('catalog.admin.designs.show', $design))
            ->assertSessionHasErrors(['reason' => 'Alasan wajib diisi.']);

        $this->assertSame(DesignStatus::Published, $design->fresh()->status);
    }

    public function test_hide_non_published_fails_with_status_error(): void
    {
        $admin = $this->admin();

        foreach ([Design::factory()->draft()->create(), Design::factory()->hidden()->create()] as $design) {
            $this->actingAs($admin)
                ->from(route('catalog.admin.designs.show', $design))
                ->post(route('catalog.admin.designs.hide', $design), ['reason' => 'Uji'])
                ->assertSessionHasErrors(['status' => 'Hanya desain yang sedang terbit yang bisa disembunyikan.']);
        }

        $this->assertSame(DesignStatus::Draft, Design::query()->withStatus(DesignStatus::Draft)->firstOrFail()->status);
    }

    public function test_restore_hidden_design(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $design = Design::factory()->hidden()->create(['architect_id' => $profile->id, 'title' => 'Rumah Pulih']);
        $publishedAt = $design->published_at;

        $this->actingAs($this->admin())
            ->post(route('catalog.admin.designs.restore', $design))
            ->assertRedirect(route('catalog.admin.designs.show', $design))
            ->assertSessionHas('status', 'Desain "Rumah Pulih" dipulihkan.');

        $design->refresh();
        $this->assertSame(DesignStatus::Published, $design->status);
        $this->assertNull($design->hidden_reason);
        $this->assertNull($design->hidden_at);
        $this->assertNull($design->hidden_by);
        $this->assertEquals($publishedAt, $design->published_at);
        $this->get('/desain/'.$design->id)->assertOk();
    }

    public function test_restore_non_hidden_fails(): void
    {
        $design = Design::factory()->create();

        $this->actingAs($this->admin())
            ->from(route('catalog.admin.designs.show', $design))
            ->post(route('catalog.admin.designs.restore', $design))
            ->assertSessionHasErrors(['status' => 'Hanya desain yang disembunyikan yang bisa dipulihkan.']);
    }

    public function test_stale_double_hide_fails(): void
    {
        $design = Design::factory()->create();
        $stale = Design::findOrFail($design->id);
        $admin = $this->admin();

        $this->service()->hide($design, $admin, 'Pertama');

        try {
            $this->service()->hide($stale, $admin, 'Kedua');
            $this->fail('Seharusnya ValidationException.');
        } catch (ValidationException $e) {
            $this->assertSame('Hanya desain yang sedang terbit yang bisa disembunyikan.', $e->errors()['status'][0]);
        }

        $this->assertSame('Pertama', $design->fresh()->hidden_reason);
    }

    public function test_index_defaults_to_published_and_searches_by_architect_name(): void
    {
        $budi = ArchitectProfile::factory()->verified()->create();
        $budi->user->update(['name' => 'Budi Moderasi']);
        $sari = ArchitectProfile::factory()->verified()->create();
        $sari->user->update(['name' => 'Sari Lain']);

        Design::factory()->create(['architect_id' => $budi->id, 'title' => 'Terbit Budi']);
        Design::factory()->create(['architect_id' => $sari->id, 'title' => 'Terbit Sari']);
        Design::factory()->draft()->create(['architect_id' => $budi->id, 'title' => 'Draf Budi']);
        Design::factory()->hidden()->create(['architect_id' => $budi->id, 'title' => 'Sembunyi Budi']);

        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/desain')
            ->assertOk()
            ->assertSee('Terbit Budi')
            ->assertSee('Terbit Sari')
            ->assertDontSee('Draf Budi')
            ->assertDontSee('Sembunyi Budi');

        $this->actingAs($admin)->get('/admin/desain?status=all&search=Budi+Moderasi')
            ->assertSee('Terbit Budi')
            ->assertSee('Draf Budi')
            ->assertSee('Sembunyi Budi')
            ->assertDontSee('Terbit Sari');

        $this->actingAs($admin)->get('/admin/desain?status=hidden')
            ->assertSee('Sembunyi Budi')
            ->assertDontSee('Terbit Budi');

        $this->actingAs($admin)->get('/admin/desain?status=bogus')->assertSessionHasErrors('status');
    }

    public function test_show_page_offers_hide_or_restore(): void
    {
        $admin = $this->admin();
        $published = Design::factory()->create();
        $hidden = Design::factory()->hidden('Alasan Uji Tampil')->create();

        $this->actingAs($admin)->get(route('catalog.admin.designs.show', $published))
            ->assertOk()
            ->assertSee('Sembunyikan')
            ->assertSee(route('catalog.admin.designs.hide', $published), false)
            ->assertDontSee('Pulihkan');

        $this->actingAs($admin)->get(route('catalog.admin.designs.show', $hidden))
            ->assertOk()
            ->assertSee('Pulihkan')
            ->assertSee('Alasan Uji Tampil')
            ->assertSee(route('admin.architects.show', $hidden->architect_id), false);
    }

    public function test_guest_redirected_and_non_admin_403(): void
    {
        $design = Design::factory()->create();
        $urls = ['/admin/desain', '/admin/desain/'.$design->id];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->post(route('catalog.admin.designs.hide', $design), ['reason' => 'x'])->assertRedirect(route('login'));

        foreach ([User::factory()->client()->create(), ArchitectProfile::factory()->verified()->create()->user] as $user) {
            foreach ($urls as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
            $this->actingAs($user)->post(route('catalog.admin.designs.hide', $design), ['reason' => 'x'])->assertForbidden();
            $this->actingAs($user)->post(route('catalog.admin.designs.restore', $design))->assertForbidden();
        }

        $this->assertSame(DesignStatus::Published, $design->fresh()->status);
    }

    public function test_api_hide_restore_422_401_403(): void
    {
        $design = Design::factory()->create(['title' => 'Rumah API']);
        $admin = $this->admin();

        $this->postJson(self::API.'/'.$design->id.'/hide', ['reason' => 'x'])->assertUnauthorized();
        $this->asApi(User::factory()->client()->create())
            ->postJson(self::API.'/'.$design->id.'/hide', ['reason' => 'x'])->assertForbidden();

        $this->asApi($admin)->postJson(self::API.'/'.$design->id.'/hide', [])
            ->assertStatus(422)->assertJsonValidationErrors(['reason']);

        $this->asApi($admin)->postJson(self::API.'/'.$design->id.'/hide', ['reason' => 'Melanggar aturan.'])
            ->assertOk()
            ->assertJsonPath('message', 'Desain disembunyikan.')
            ->assertJsonPath('data.status', 'hidden')
            ->assertJsonPath('data.hidden_reason', 'Melanggar aturan.');

        $this->asApi($admin)->postJson(self::API.'/'.$design->id.'/hide', ['reason' => 'Lagi'])
            ->assertStatus(422)->assertJsonValidationErrors(['status']);

        $this->asApi($admin)->getJson(self::API.'?status=hidden')
            ->assertOk()->assertJsonPath('data.0.title', 'Rumah API')
            ->assertJsonPath('data.0.architect.id', $design->architect_id);

        $this->asApi($admin)->getJson(self::API.'/'.$design->id)->assertOk()->assertJsonPath('data.status', 'hidden');

        $this->asApi($admin)->postJson(self::API.'/'.$design->id.'/restore')
            ->assertOk()
            ->assertJsonPath('message', 'Desain dipulihkan.')
            ->assertJsonPath('data.status', 'published');

        $this->asApi($admin)->postJson(self::API.'/'.$design->id.'/restore')
            ->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_sidebar_marks_moderation_active(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/desain')
            ->assertOk()
            ->assertSee('href="'.route('catalog.admin.designs.index').'" class="admin-nav__link is-active" aria-current="page"', false);
    }

    public function test_count_by_status(): void
    {
        Design::factory()->count(2)->create();
        Design::factory()->draft()->create();
        Design::factory()->hidden()->create();

        $this->assertSame(
            ['published' => 2, 'hidden' => 1, 'draft' => 1, 'all' => 4],
            $this->service()->countByStatus(),
        );
    }
}
