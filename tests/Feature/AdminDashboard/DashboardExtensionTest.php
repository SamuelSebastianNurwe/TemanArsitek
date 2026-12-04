<?php

namespace Tests\Feature\AdminDashboard;

use App\Modules\AdminDashboard\Contracts\DashboardExtension;
use App\Modules\AdminDashboard\Services\DashboardQueueItem;
use App\Modules\AdminDashboard\Services\DashboardStat;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Booking\Models\Booking;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Payout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardExtensionTest extends TestCase
{
    use RefreshDatabase;

    public function test_tagged_extension_items_are_merged_and_sorted(): void
    {
        $limit = (int) config('teman_arsitek.admin_dashboard.queue_limit');
        $profile = ArchitectProfile::factory()->pending()->create(['submitted_at' => now()->subDays(3)]);
        $profile->user->update(['name' => 'Arsitek Antre']);

        $this->app->bind(FakeDashboardExtension::class, fn () => new FakeDashboardExtension($limit + 5));
        $this->app->tag([FakeDashboardExtension::class], DashboardExtension::TAG);

        $response = $this->actingAs(User::factory()->admin()->create())->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Antrean tindakan admin')
            ->assertSeeInOrder(['Item palsu 0', 'Item palsu 1'])
            ->assertSee('Statistik palsu')
            ->assertSee('href="/statistik-palsu"', false);

        $this->assertSame($limit, substr_count($response->getContent(), 'class="cell-action"'));
        $response->assertDontSee('Arsitek Antre');
    }

    public function test_payment_and_booking_extensions_registered(): void
    {
        $booking = Booking::factory()->awaitingDownPayment(10_000_000)->create();
        $payment = Payment::factory()->forBooking($booking)->create();
        $disputed = Booking::factory()->disputed()->create();
        Payout::factory()->create(['amount' => 2_500_000]);
        Payout::factory()->held()->create(['amount' => 4_000_000]);

        $this->actingAs(User::factory()->admin()->create())->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Bukti DP 50%: '.$booking->code())
            ->assertSee('Sengketa: '.$disputed->code())
            ->assertSee('href="'.route('payment.admin.payments.show', $payment).'"', false)
            ->assertSee('href="'.route('booking.show', $disputed).'"', false)
            ->assertSeeInOrder(['Bukti menunggu verifikasi', '1'])
            ->assertSeeInOrder(['Dana siap disalurkan', 'Rp 2.500.000'])
            ->assertSeeInOrder(['Dana ditahan', 'Rp 4.000.000'])
            ->assertSee('Pesanan berjalan')
            ->assertSeeInOrder(['Sengketa terbuka', '1']);
    }

    public function test_api_includes_extra_stats_and_new_queue_types(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        Payment::factory()->forBooking($booking)->create();
        Booking::factory()->disputed()->create();
        $admin = User::factory()->admin()->create();

        $response = $this->withToken(app(AuthService::class)->issueApiToken($admin))
            ->getJson('/api/v1/admin-dashboard/stats')
            ->assertOk()
            ->assertJsonStructure(['data' => ['extra_stats' => [['label', 'value', 'hint', 'url']]]]);

        $types = collect($response->json('data.queue'))->pluck('type')->all();
        $this->assertContains('payment', $types);
        $this->assertContains('dispute', $types);
        $this->assertContains('Sengketa terbuka', collect($response->json('data.extra_stats'))->pluck('label')->all());
    }

    public function test_dashboard_without_data_still_renders(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Antrean tindakan admin')
            ->assertSee('Tidak ada antrean. Semua pengajuan sudah ditinjau.')
            ->assertSeeInOrder(['Dana siap disalurkan', 'Rp 0']);
    }

    public function test_no_n_plus_one(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        foreach (range(1, 3) as $i) {
            $booking = Booking::factory()->awaitingDownPayment()->create();
            Payment::factory()->forBooking($booking)->create();
            Booking::factory()->disputed()->create();
        }

        Model::preventLazyLoading();
        DB::enableQueryLog();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $many = count(DB::getQueryLog());
        DB::flushQueryLog();

        Payment::query()->delete();
        Booking::query()->delete();
        $booking = Booking::factory()->awaitingDownPayment()->create();
        Payment::factory()->forBooking($booking)->create();
        Booking::factory()->disputed()->create();
        DB::flushQueryLog();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        $this->assertSame(count(DB::getQueryLog()), $many);
    }
}

final class FakeDashboardExtension implements DashboardExtension
{
    public function __construct(private readonly int $count) {}

    public function queueItems(int $limit): array
    {
        return collect(range(0, $this->count - 1))
            ->map(fn (int $i) => new DashboardQueueItem(
                id: $i + 1,
                type: 'fake',
                typeLabel: 'Item palsu '.$i,
                name: 'Pengaju '.$i,
                city: null,
                photoUrl: null,
                submittedAt: now()->subDays(30 - $i),
                url: '/palsu/'.$i,
            ))
            ->take($limit)
            ->values()
            ->all();
    }

    public function stats(): array
    {
        return [new DashboardStat('Statistik palsu', '42', 'Petunjuk palsu', '/statistik-palsu')];
    }
}
