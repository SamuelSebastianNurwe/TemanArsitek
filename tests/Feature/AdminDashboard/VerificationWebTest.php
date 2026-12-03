<?php

namespace Tests\Feature\AdminDashboard;

use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Models\VerificationLog;
use App\Modules\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerificationWebTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_index_defaults_to_pending_tab_with_counts(): void
    {
        $pending = ArchitectProfile::factory()->pending()->count(3)->create();
        $verified = ArchitectProfile::factory()->verified()->create();
        ArchitectProfile::factory()->draft()->count(2)->create();

        $response = $this->actingAs($this->admin)->get('/admin/arsitek')->assertOk();

        $response->assertSee('Kelola Arsitek')
            ->assertSee('Verifikasi dan pantau data arsitek')
            ->assertSee($pending[0]->user->name)
            ->assertDontSee($verified->user->name)
            ->assertSee('Tinjau');
        $this->assertMatchesRegularExpression('/Menunggu\s*<span class="filter-tab__count">3<\/span>/', $response->getContent());
        $this->assertMatchesRegularExpression('/Semua\s*<span class="filter-tab__count">6<\/span>/', $response->getContent());
        $this->assertMatchesRegularExpression('/Draf\s*<span class="filter-tab__count">2<\/span>/', $response->getContent());
    }

    public function test_all_tab_lists_every_status(): void
    {
        $verified = ArchitectProfile::factory()->verified()->create();
        $draft = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($this->admin)->get('/admin/arsitek?status=all')
            ->assertOk()
            ->assertSee($verified->user->name)
            ->assertSee($draft->user->name);
    }

    public function test_show_links_to_architect_portfolio_moderation(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->actingAs($this->admin)->get("/admin/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('Lihat portofolio arsitek ini')
            ->assertSee(route('admin-dashboard.portfolios.index', ['search' => $profile->user->email]), false);
    }

    public function test_index_search_and_pagination_keep_query(): void
    {
        foreach (range(1, 15) as $i) {
            ArchitectProfile::factory()->pending()->create()->user->update(['name' => "Arsitek Uji {$i}"]);
        }

        $html = $this->actingAs($this->admin)->get('/admin/arsitek?search=Uji')->assertOk()->getContent();
        $this->assertStringContainsString('search=Uji', html_entity_decode($this->nextPageLink($html)));

        $this->actingAs($this->admin)->get('/admin/arsitek?search=Uji&page=99')
            ->assertOk()
            ->assertSee('Halaman ini kosong.');
    }

    public function test_index_past_last_page_shows_back_link(): void
    {
        ArchitectProfile::factory()->pending()->count(11)->create();

        $this->actingAs($this->admin)->get('/admin/arsitek?page=99')
            ->assertOk()
            ->assertSee('Halaman ini kosong.')
            ->assertSee('Kembali ke halaman 1')
            ->assertDontSee('Tidak ada arsitek yang menunggu verifikasi.');
    }

    public function test_empty_pending_tab_shows_friendly_state(): void
    {
        $this->actingAs($this->admin)->get('/admin/arsitek')->assertOk()->assertSee('Tidak ada arsitek yang menunggu verifikasi.');
    }

    public function test_show_displays_profile_and_history(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create(['city' => 'Jatinangor']);

        $this->actingAs($this->admin)->get("/admin/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('Tinjau Arsitek')
            ->assertSee($profile->user->name)
            ->assertSee($profile->user->email)
            ->assertSee('Jatinangor')
            ->assertSee('Keputusan verifikasi')
            ->assertSee('Riwayat keputusan')
            ->assertSee('Belum ada keputusan.')
            ->assertSee('Setujui')
            ->assertSee('Tolak verifikasi '.$profile->user->name.'?')
            ->assertDontSee('Nonaktifkan');
    }

    public function test_history_lists_decisions(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();
        VerificationLog::factory()->for($profile, 'architectProfile')->for($this->admin, 'admin')->rejected('Foto buram')->create();

        $this->actingAs($this->admin)->get("/admin/arsitek/{$profile->id}")
            ->assertSee('Foto buram')
            ->assertSee($this->admin->name);
    }

    public function test_approve_from_web(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->actingAs($this->admin)->post("/admin/arsitek/{$profile->id}/setujui")
            ->assertRedirect("/admin/arsitek/{$profile->id}")
            ->assertSessionHas('status', "Profil {$profile->user->name} disetujui dan kini tampil ke publik.");

        $this->assertSame(VerificationStatus::Verified, $profile->fresh()->verification_status);
    }

    public function test_reject_from_web(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->actingAs($this->admin)->post("/admin/arsitek/{$profile->id}/tolak", ['reason' => 'Foto belum ada.'])
            ->assertRedirect("/admin/arsitek/{$profile->id}")
            ->assertSessionHas('status', "Profil {$profile->user->name} ditolak. Alasan dikirim ke arsitek.");

        $this->assertSame(VerificationStatus::Rejected, $profile->fresh()->verification_status);
    }

    public function test_reject_without_reason_reopens_modal(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->actingAs($this->admin)
            ->from("/admin/arsitek/{$profile->id}")
            ->post("/admin/arsitek/{$profile->id}/tolak", ['reason' => ''])
            ->assertRedirect("/admin/arsitek/{$profile->id}")
            ->assertSessionHasErrors(['reason' => 'Alasan penolakan wajib diisi.']);

        $this->assertSame(VerificationStatus::Pending, $profile->fresh()->verification_status);

        $this->actingAs($this->admin)
            ->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['reason' => ['Alasan penolakan wajib diisi.']]))])
            ->get("/admin/arsitek/{$profile->id}")
            ->assertSee('data-open-on-load', false)
            ->assertSee('Alasan penolakan wajib diisi.');
    }

    public function test_buttons_only_for_pending(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($this->admin)->get("/admin/arsitek/{$profile->id}")
            ->assertOk()
            ->assertDontSee(route('admin.architects.approve', $profile))
            ->assertDontSee(route('admin.architects.reject', $profile));
    }

    public function test_deciding_non_pending_from_web_shows_error(): void
    {
        $profile = ArchitectProfile::factory()->draft()->create();

        $this->actingAs($this->admin)->from("/admin/arsitek/{$profile->id}")
            ->post("/admin/arsitek/{$profile->id}/setujui")
            ->assertSessionHasErrors('verification_status');
    }

    public function test_rbac(): void
    {
        $profile = ArchitectProfile::factory()->pending()->create();

        $this->get('/admin/arsitek')->assertRedirect(route('login'));
        foreach ([User::factory()->client()->create(), $profile->user] as $user) {
            $this->actingAs($user)->get('/admin/arsitek')->assertForbidden();
            $this->actingAs($user)->get("/admin/arsitek/{$profile->id}")->assertForbidden();
            $this->actingAs($user)->post("/admin/arsitek/{$profile->id}/setujui")->assertForbidden();
        }
    }

    private function nextPageLink(string $html): string
    {
        preg_match('/href="([^"]+)" rel="next"/', $html, $matches);

        return $matches[1] ?? '';
    }
}
