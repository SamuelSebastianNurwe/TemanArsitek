<?php

namespace Tests\Feature\AdminDashboard;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Events\PortfolioApproved;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class PortfolioReviewWebTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_index_defaults_to_pending_with_counts(): void
    {
        $pending = Portfolio::factory()->withImages(2)->create(['title' => 'Rumah Menunggu']);
        $approved = Portfolio::factory()->approved($this->admin)->create(['title' => 'Rumah Disetujui']);
        Portfolio::factory()->rejected()->create();

        $response = $this->actingAs($this->admin)->get('/admin/portofolio')->assertOk();

        $response->assertSee('Hanya portofolio yang disetujui yang tampil ke publik')
            ->assertSee('Cari judul, lokasi, atau nama arsitek…')
            ->assertSee($pending->title)
            ->assertSee('2 foto')
            ->assertSee($pending->architectProfile->user->name)
            ->assertDontSee($approved->title)
            ->assertSee('Tinjau');
        $this->assertMatchesRegularExpression('/Menunggu\s*<span class="filter-tab__count">1<\/span>/', $response->getContent());
        $this->assertMatchesRegularExpression('/Semua\s*<span class="filter-tab__count">3<\/span>/', $response->getContent());
    }

    public function test_all_tab_and_search(): void
    {
        $approved = Portfolio::factory()->approved($this->admin)->create(['title' => 'Villa Kenanga']);
        $pending = Portfolio::factory()->create(['title' => 'Rumah Melati']);

        $this->actingAs($this->admin)->get('/admin/portofolio?status=all')
            ->assertOk()->assertSee($approved->title)->assertSee($pending->title);

        $this->actingAs($this->admin)->get('/admin/portofolio?status=all&search=Kenanga')
            ->assertOk()->assertSee($approved->title)->assertDontSee($pending->title);

        $this->actingAs($this->admin)->get('/admin/portofolio?search=Tidakada')
            ->assertOk()->assertSee('Tidak ada portofolio yang cocok dengan pencarian.');
    }

    public function test_index_past_last_page_shows_back_link(): void
    {
        Portfolio::factory()->count(11)->create();

        $this->actingAs($this->admin)->get('/admin/portofolio?page=99')
            ->assertOk()
            ->assertSee('Halaman ini kosong.')
            ->assertSee('Kembali ke halaman 1')
            ->assertDontSee('Tidak ada portofolio yang menunggu tinjauan.');
    }

    public function test_show_displays_images_and_architect(): void
    {
        $portfolio = Portfolio::factory()->withImages(2)->create(['title' => 'Rumah Tinjau']);

        $this->actingAs($this->admin)->get("/admin/portofolio/{$portfolio->id}")
            ->assertOk()
            ->assertSee('Moderasi Portofolio')
            ->assertSee('Rumah Tinjau')
            ->assertSee('portfolio-images/fake-0.jpg')
            ->assertSee('portfolio-images/fake-1.jpg')
            ->assertSee($portfolio->architectProfile->user->name)
            ->assertSee(route('admin.architects.show', $portfolio->architectProfile), false)
            ->assertSee('Setujui')
            ->assertSee('modal-tolak', false);
    }

    public function test_approve_from_web(): void
    {
        Event::fake([PortfolioApproved::class]);
        $portfolio = Portfolio::factory()->create(['title' => 'Rumah Setuju']);

        $this->actingAs($this->admin)->post("/admin/portofolio/{$portfolio->id}/setujui")
            ->assertRedirect("/admin/portofolio/{$portfolio->id}")
            ->assertSessionHas('status', 'Portofolio "Rumah Setuju" disetujui dan tampil ke publik jika arsiteknya terverifikasi.');

        $this->assertSame(PortfolioStatus::Approved, $portfolio->fresh()->status);
        Event::assertDispatchedTimes(PortfolioApproved::class, 1);
    }

    public function test_reject_from_web_stores_reason(): void
    {
        $portfolio = Portfolio::factory()->create(['title' => 'Rumah Tolak']);

        $this->actingAs($this->admin)->post("/admin/portofolio/{$portfolio->id}/tolak", ['reason' => 'Foto buram'])
            ->assertRedirect("/admin/portofolio/{$portfolio->id}")
            ->assertSessionHas('status', 'Portofolio "Rumah Tolak" ditolak. Alasan dikirim ke arsitek.');

        $fresh = $portfolio->fresh();
        $this->assertSame(PortfolioStatus::Rejected, $fresh->status);
        $this->assertSame('Foto buram', $fresh->rejection_reason);
    }

    public function test_reject_without_reason_reopens_modal(): void
    {
        $portfolio = Portfolio::factory()->create();

        $this->actingAs($this->admin)
            ->from("/admin/portofolio/{$portfolio->id}")
            ->post("/admin/portofolio/{$portfolio->id}/tolak", ['reason' => ''])
            ->assertRedirect("/admin/portofolio/{$portfolio->id}")
            ->assertSessionHasErrors(['reason' => 'Alasan penolakan wajib diisi.']);

        $this->assertSame(PortfolioStatus::Pending, $portfolio->fresh()->status);

        $this->actingAs($this->admin)
            ->withSession(['errors' => (new ViewErrorBag)->put('default', new MessageBag(['reason' => ['Alasan penolakan wajib diisi.']]))])
            ->get("/admin/portofolio/{$portfolio->id}")
            ->assertSee('data-open-on-load', false)
            ->assertSee('Alasan penolakan wajib diisi.');
    }

    public function test_deciding_non_pending_shows_error(): void
    {
        $portfolio = Portfolio::factory()->approved($this->admin)->create();

        $this->actingAs($this->admin)
            ->from("/admin/portofolio/{$portfolio->id}")
            ->post("/admin/portofolio/{$portfolio->id}/setujui")
            ->assertSessionHasErrors('status');

        $this->actingAs($this->admin)
            ->withSession(['errors' => (new ViewErrorBag)->put('default', new MessageBag(['status' => ['Hanya portofolio yang menunggu tinjauan yang bisa diputuskan.']]))])
            ->get("/admin/portofolio/{$portfolio->id}")
            ->assertSee('Hanya portofolio yang menunggu tinjauan yang bisa diputuskan.');
    }

    public function test_show_of_rejected_displays_reason(): void
    {
        $portfolio = Portfolio::factory()->rejected('Foto terlalu gelap')->create();

        $this->actingAs($this->admin)->get("/admin/portofolio/{$portfolio->id}")
            ->assertOk()
            ->assertSee('Foto terlalu gelap')
            ->assertDontSee('modal-tolak', false);
    }

    public function test_guest_redirected_to_login(): void
    {
        $portfolio = Portfolio::factory()->create();

        $this->get('/admin/portofolio')->assertRedirect('/login');
        $this->get("/admin/portofolio/{$portfolio->id}")->assertRedirect('/login');
        $this->post("/admin/portofolio/{$portfolio->id}/setujui")->assertRedirect('/login');
        $this->post("/admin/portofolio/{$portfolio->id}/tolak")->assertRedirect('/login');
    }

    public function test_client_and_architect_get_403(): void
    {
        $portfolio = Portfolio::factory()->create();
        $architect = ArchitectProfile::factory()->create()->user;

        foreach ([User::factory()->client()->create(), $architect] as $user) {
            $this->actingAs($user)->get('/admin/portofolio')->assertForbidden();
            $this->actingAs($user)->get("/admin/portofolio/{$portfolio->id}")->assertForbidden();
            $this->actingAs($user)->post("/admin/portofolio/{$portfolio->id}/setujui")->assertForbidden();
            $this->actingAs($user)->post("/admin/portofolio/{$portfolio->id}/tolak", ['reason' => 'x'])->assertForbidden();
        }

        $this->assertSame(PortfolioStatus::Pending, $portfolio->fresh()->status);
    }

    public function test_sidebar_marks_moderation_active(): void
    {
        $this->actingAs($this->admin)->get('/admin/portofolio')
            ->assertOk()
            ->assertSee('href="'.route('admin-dashboard.portfolios.index').'" class="admin-nav__link is-active" aria-current="page"', false);
    }
}
