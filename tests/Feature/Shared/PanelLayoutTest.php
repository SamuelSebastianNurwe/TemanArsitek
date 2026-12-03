<?php

namespace Tests\Feature\Shared;

use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_marks_active_menu_and_team_slots(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/portofolio')
            ->assertOk()
            ->assertSee('style/panel.css', false)
            ->assertSee('Kelola Arsitek')
            ->assertSee('Kelola Pengguna')
            ->assertSee('Moderasi Portofolio')
            ->assertSee('Segera hadir')
            ->assertSee('Keluar')
            ->assertSee('href="'.route('admin-dashboard.portfolios.index').'" class="admin-nav__link is-active" aria-current="page"', false);
    }

    public function test_admin_sidebar_lists_catalog_menus(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/kategori')
            ->assertOk()
            ->assertSee('href="'.route('catalog.admin.categories.index').'" class="admin-nav__link is-active" aria-current="page"', false)
            ->assertSee('href="'.route('catalog.admin.locations.index').'"', false)
            ->assertSee('Moderasi Desain')
            ->assertSee('Segera hadir')
            ->assertDontSee('Paket Jasa');
    }

    public function test_admin_dashboard_still_renders_in_new_layout(): void
    {
        $this->actingAs(User::factory()->admin()->create(['email' => 'admin@contoh.test']))
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('style/panel.css', false)
            ->assertSee('admin@contoh.test')
            ->assertSee('aria-controls="admin-sidebar"', false);
    }

    public function test_status_badge_renders_label_and_variant(): void
    {
        $this->blade('<x-status-badge :status="$s" />', ['s' => VerificationStatus::Pending])
            ->assertSee('Menunggu')
            ->assertSee('badge--warning', false);

        $this->blade('<x-status-badge :status="$s" />', ['s' => UserStatus::Inactive])
            ->assertSee('Nonaktif')
            ->assertSee('badge--neutral', false);
    }

    public function test_avatar_falls_back_to_initials(): void
    {
        $this->blade('<x-avatar name="Galih Ramadhan" />')->assertSee('GR');
        $this->blade('<x-avatar name="Budi" />')->assertSee('BU');
        $this->blade('<x-avatar name="Budi" src="/foto.jpg" />')->assertSee('src="/foto.jpg"', false)->assertSee('alt="Foto Budi"', false);
    }

    public function test_filter_tabs_keep_search_and_mark_current(): void
    {
        $this->blade('<x-filter-tabs param="status" :current="$c" :tabs="$t" />', [
            'c' => 'pending',
            't' => [['value' => 'pending', 'label' => 'Menunggu', 'count' => 3], ['value' => 'all', 'label' => 'Semua', 'count' => 9]],
        ])->assertSee('aria-current="page"', false)->assertSee('Menunggu')->assertSee('9');
    }

    public function test_icon_is_decorative(): void
    {
        $this->blade('<x-icon name="shield" />')->assertSee('aria-hidden="true"', false)->assertSee('<svg', false);
    }
}
