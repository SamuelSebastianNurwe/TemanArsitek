<?php

namespace Tests\Feature\AdminDashboard;

use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementWebTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['name' => 'Admin Teman Arsitek']);
    }

    public function test_index_shows_role_tabs_with_counts(): void
    {
        User::factory()->client()->count(3)->create();
        User::factory()->architect()->count(2)->create();

        $html = $this->actingAs($this->admin)->get('/admin/pengguna')
            ->assertOk()
            ->assertSee('Kelola Pengguna')
            ->assertSee('Akun nonaktif tidak bisa masuk ke sistem')
            ->getContent();

        $this->assertMatchesRegularExpression('/Semua\s*<span class="filter-tab__count">6<\/span>/', $html);
        $this->assertMatchesRegularExpression('/Klien\s*<span class="filter-tab__count">3<\/span>/', $html);
        $this->assertMatchesRegularExpression('/Arsitek\s*<span class="filter-tab__count">2<\/span>/', $html);
        $this->assertMatchesRegularExpression('/Admin\s*<span class="filter-tab__count">1<\/span>/', $html);
    }

    public function test_index_past_last_page_shows_back_link(): void
    {
        User::factory()->client()->count(11)->create();

        $this->actingAs($this->admin)->get('/admin/pengguna?page=99')
            ->assertOk()
            ->assertSee('Halaman ini kosong.')
            ->assertSee('Kembali ke halaman 1')
            ->assertDontSee('Belum ada pengguna di kategori ini.');
    }

    public function test_role_tab_filters_rows(): void
    {
        $client = User::factory()->client()->create(['name' => 'Rina Kusuma']);
        $architect = User::factory()->architect()->create(['name' => 'Budi Santoso']);

        $this->actingAs($this->admin)->get('/admin/pengguna?role=architect')
            ->assertSee($architect->name)
            ->assertDontSee($client->name);
    }

    public function test_own_row_says_akun_kamu_and_other_admin_has_no_button(): void
    {
        $otherAdmin = User::factory()->admin()->create();
        $client = User::factory()->client()->create();

        $this->actingAs($this->admin)->get('/admin/pengguna')
            ->assertSee('Akun kamu')
            ->assertSee(route('admin.users.status', $client))
            ->assertDontSee(route('admin.users.status', $otherAdmin))
            ->assertDontSee(route('admin.users.status', $this->admin));
    }

    public function test_deactivate_and_activate_from_web(): void
    {
        $client = User::factory()->client()->create(['name' => 'Joko Susilo']);

        $this->actingAs($this->admin)->patch("/admin/pengguna/{$client->id}/status", ['status' => 'inactive'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Akun Joko Susilo dinonaktifkan.');
        $this->assertSame(UserStatus::Inactive, $client->fresh()->status);

        $this->actingAs($this->admin)->get('/admin/pengguna')->assertSee('Aktifkan')->assertSee('Nonaktif');

        $this->actingAs($this->admin)->patch("/admin/pengguna/{$client->id}/status", ['status' => 'active'])
            ->assertSessionHas('status', 'Akun Joko Susilo diaktifkan.');
        $this->assertSame(UserStatus::Active, $client->fresh()->status);
    }

    public function test_deactivate_asks_confirmation(): void
    {
        User::factory()->client()->create(['name' => 'Joko Susilo']);

        $this->actingAs($this->admin)->get('/admin/pengguna')
            ->assertSee('data-confirm="Nonaktifkan akun Joko Susilo? Pengguna ini tidak akan bisa masuk."', false);
    }

    public function test_cannot_change_admin_status_from_web(): void
    {
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($this->admin)->patch("/admin/pengguna/{$otherAdmin->id}/status", ['status' => 'inactive'])->assertForbidden();
        $this->assertSame(UserStatus::Active, $otherAdmin->fresh()->status);
    }

    public function test_pagination_keeps_role_and_search(): void
    {
        foreach (range(1, 12) as $i) {
            User::factory()->client()->create(['name' => "Klien Uji {$i}"]);
        }

        $html = $this->actingAs($this->admin)->get('/admin/pengguna?role=client&search=Uji')->getContent();
        preg_match('/href="([^"]+)" rel="next"/', $html, $matches);
        $next = html_entity_decode($matches[1] ?? '');

        $this->assertStringContainsString('role=client', $next);
        $this->assertStringContainsString('search=Uji', $next);
    }

    public function test_rbac(): void
    {
        $client = User::factory()->client()->create();

        $this->get('/admin/pengguna')->assertRedirect(route('login'));
        $this->actingAs($client)->get('/admin/pengguna')->assertForbidden();
        $this->actingAs($client)->patch("/admin/pengguna/{$client->id}/status", ['status' => 'inactive'])->assertForbidden();
    }
}
