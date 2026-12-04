<?php

namespace Tests\Feature\Booking;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Booking\Models\Booking;
use App\Modules\Payment\Models\Payment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBookingTest extends TestCase
{
    use RefreshDatabase;

    private const INDEX = '/admin/pesanan';

    private const API = '/api/v1/booking/bookings';

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function tokenFor(User $user): string
    {
        return app(AuthService::class)->issueApiToken($user);
    }

    public function test_index_tabs_search_and_counts(): void
    {
        $inProgress = Booking::factory()->inProgress(12_000_000)->create(['package_name' => 'Desain Rumah Tropis']);
        Booking::factory()->completed()->create(['package_name' => 'Renovasi Kafe']);
        Booking::factory()->cancelled()->create(['package_name' => 'Paviliun Batal']);
        Booking::factory()->disputed()->create(['package_name' => 'Villa Bersengketa']);

        $this->actingAs($this->admin())->get(self::INDEX)
            ->assertOk()
            ->assertSee('Pemesanan')
            ->assertSee('Pantau semua pesanan dan selesaikan sengketa.')
            ->assertSee('Desain Rumah Tropis')
            ->assertSee('Renovasi Kafe')
            ->assertSee('Villa Bersengketa')
            ->assertSee(route('booking.show', $inProgress->id), false)
            ->assertSee('Rp 12.000.000');

        $this->actingAs($this->admin())->get(self::INDEX.'?status=completed')
            ->assertOk()->assertSee('Renovasi Kafe')->assertDontSee('Desain Rumah Tropis');

        $this->actingAs($this->admin())->get(self::INDEX.'?search=Tropis')
            ->assertOk()->assertSee('Desain Rumah Tropis')->assertDontSee('Renovasi Kafe');

        $this->actingAs($this->admin())->get(self::INDEX.'?search='.$inProgress->code())
            ->assertOk()->assertSee('Desain Rumah Tropis')->assertDontSee('Renovasi Kafe');

        $this->actingAs($this->admin())->get(self::INDEX.'?search='.urlencode($inProgress->client->name))
            ->assertOk()->assertSee('Desain Rumah Tropis')->assertDontSee('Renovasi Kafe');

        $this->actingAs($this->admin())->get(self::INDEX.'?search='.urlencode($inProgress->architectProfile->user->name))
            ->assertOk()->assertSee('Desain Rumah Tropis')->assertDontSee('Renovasi Kafe');
    }

    public function test_disputes_tab_oldest_first(): void
    {
        $newer = Booking::factory()->disputed()->create(['package_name' => 'Sengketa Baru', 'disputed_at' => now()->subDay()]);
        $older = Booking::factory()->disputed()->create(['package_name' => 'Sengketa Lama', 'disputed_at' => now()->subDays(5)]);
        Booking::factory()->inProgress()->create(['package_name' => 'Pesanan Biasa']);

        $this->actingAs($this->admin())->get(self::INDEX.'?status=disputed')
            ->assertOk()
            ->assertSeeInOrder([$older->package_name, $newer->package_name])
            ->assertDontSee('Pesanan Biasa');

        $this->actingAs($this->admin())->get(self::INDEX)
            ->assertOk()
            ->assertSeeInOrder(['Sengketa Lama', 'Sengketa Baru', 'Pesanan Biasa']);
    }

    public function test_guest_redirected_and_non_admin_403(): void
    {
        $this->get(self::INDEX)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->client()->create())->get(self::INDEX)->assertForbidden();
        $this->actingAs(User::factory()->architect()->create())->get(self::INDEX)->assertForbidden();
    }

    public function test_invalid_status_redirects_without_query(): void
    {
        $this->actingAs($this->admin())->get(self::INDEX.'?status=bogus&search=x')
            ->assertRedirect(route('booking.admin.index'));
    }

    public function test_api_admin_index(): void
    {
        $this->getJson(self::API)->assertUnauthorized();

        $token = $this->tokenFor($this->admin());
        Booking::factory()->inProgress()->create();
        Booking::factory()->completed()->create();
        Booking::factory()->disputed()->create();

        $this->withToken($token)->getJson(self::API)
            ->assertOk()->assertJsonCount(3, 'data');

        $this->withToken($token)->getJson(self::API.'?status=completed')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'completed');

        $this->withToken($token)->getJson(self::API.'?status=all')
            ->assertOk()->assertJsonCount(3, 'data');

        $this->withToken($token)->getJson(self::API.'?status=bogus')
            ->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_index_has_no_n_plus_one(): void
    {
        Booking::factory()->count(3)->inProgress()->create();
        $admin = $this->admin();

        Model::preventLazyLoading();

        try {
            $this->actingAs($admin)->get(self::INDEX)->assertOk();
            $this->withToken($this->tokenFor($admin))->getJson(self::API)->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_sidebar_marks_orders_active(): void
    {
        $this->actingAs($this->admin())
            ->get(route('booking.admin.index'))
            ->assertSee('href="'.route('booking.admin.index').'" class="admin-nav__link is-active" aria-current="page"', false);
    }

    public function test_admin_payment_page_links_to_booking(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $payment = Payment::factory()->forBooking($booking)->create();

        $this->actingAs($this->admin())->get(route('payment.admin.payments.show', $payment->id))
            ->assertOk()->assertSee(route('booking.show', $booking->id), false);
    }
}
