<?php

namespace Tests\Feature\AdminDashboard;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_match_database(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->client()->count(3)->create();
        $verified = ArchitectProfile::factory()->verified()->create();
        ArchitectProfile::factory()->pending()->create();
        ArchitectProfile::factory()->draft()->create();
        ArchitectProfile::factory()->rejected()->create();
        Portfolio::factory()->count(2)->create(['architect_id' => $verified->id]);
        Portfolio::factory()->approved($admin)->count(3)->create(['architect_id' => $verified->id]);
        Portfolio::factory()->rejected(reviewer: $admin)->create(['architect_id' => $verified->id]);

        $this->assertSame(8, User::count());

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Ringkasan kondisi platform hari ini')
            ->assertSeeInOrder(['Total pengguna', '8', 'Klien 3 · Arsitek 4 · Admin 1'])
            ->assertSeeInOrder(['Arsitek terverifikasi', '1', 'Tampil di katalog publik'])
            ->assertSeeInOrder(['Arsitek menunggu verifikasi', '1', 'Perlu ditinjau'])
            ->assertSeeInOrder(['Portofolio menunggu tinjauan', '2', 'Disetujui 3 · Ditolak 1'])
            ->assertSee('--value:', false)
            ->assertSee('Semua angka dihitung langsung dari data.');
    }

    public function test_queue_mixes_architects_and_portfolios_oldest_first_and_limited(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = ArchitectProfile::factory()->verified()->create();
        $owner->user->update(['name' => 'Pemilik Karya']);

        foreach ([1, 3, 5, 7] as $day) {
            $profile = ArchitectProfile::factory()->pending()->create(['submitted_at' => now()->subDays(20 - $day)]);
            $profile->user->update(['name' => "Arsitek Hari{$day}"]);
        }
        foreach ([2, 4, 6, 8] as $day) {
            Portfolio::factory()->create(['architect_id' => $owner->id, 'title' => "Karya Hari{$day}", 'submitted_at' => now()->subDays(20 - $day)]);
        }

        $pending = ArchitectProfile::where('user_id', '!=', $owner->user_id)->orderBy('submitted_at')->first();

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Arsitek Hari1', 'Portofolio: Karya Hari2', 'Arsitek Hari3', 'Portofolio: Karya Hari4', 'Arsitek Hari5', 'Portofolio: Karya Hari6'])
            ->assertDontSee('Arsitek Hari7')
            ->assertDontSee('Karya Hari8')
            ->assertSee('href="'.route('admin.architects.show', $pending).'"', false)
            ->assertSee('href="'.route('admin-dashboard.portfolios.show', Portfolio::where('title', 'Karya Hari2')->first()).'"', false);
    }

    public function test_empty_queue_shows_friendly_state(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Tidak ada antrean. Semua pengajuan sudah ditinjau.');
    }

    public function test_guest_redirected_and_non_admin_403(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->client()->create())->get('/admin/dashboard')->assertForbidden();
        $this->actingAs(User::factory()->architect()->create())->get('/admin/dashboard')->assertForbidden();
    }
}
