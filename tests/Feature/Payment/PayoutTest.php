<?php

namespace Tests\Feature\Payment;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Booking\Models\Booking;
use App\Modules\Payment\Enums\PayoutStatus;
use App\Modules\Payment\Events\PayoutReleased;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Payout;
use App\Modules\Payment\Services\PayoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayoutTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_INDEX = '/admin/penyaluran-dana';

    private const ARCHITECT_INDEX = '/arsitek/dana-saya';

    private const API_ADMIN = '/api/v1/payment/admin/payouts';

    private const API_ARCHITECT = '/api/v1/payment/payouts';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function tokenFor(User $user): string
    {
        return app(AuthService::class)->issueApiToken($user);
    }

    private function service(): PayoutService
    {
        return app(PayoutService::class);
    }

    private function releaseUrl(Payout $payout): string
    {
        return self::ADMIN_INDEX.'/'.$payout->id.'/salurkan';
    }

    /**
     * @return array{0: Booking, 1: Payment}
     */
    private function bookingWithPayment(string $state = 'inProgress'): array
    {
        $booking = Booking::factory()->{$state}(17_500_001)->create();
        $payment = Payment::factory()->forBooking($booking)->verified()->create();

        return [$booking, $payment];
    }

    public function test_admin_releases_pending_payout_with_reference(): void
    {
        Event::fake([PayoutReleased::class]);
        [, $payment] = $this->bookingWithPayment();
        $payout = Payout::factory()->create(['payment_id' => $payment->id]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post($this->releaseUrl($payout), ['transfer_reference' => 'TRX-123', 'note' => 'Lewat BCA'])
            ->assertRedirect(route('payment.admin.payouts.index', ['status' => 'pending']))
            ->assertSessionHas('status', 'Penyaluran Rp 8.750.000 ke '.$payment->architectProfile->user->name.' dicatat.');

        $payout->refresh();
        $this->assertSame(PayoutStatus::Released, $payout->status);
        $this->assertSame('TRX-123', $payout->transfer_reference);
        $this->assertSame('Lewat BCA', $payout->note);
        $this->assertNotNull($payout->released_at);
        $this->assertSame($admin->id, $payout->released_by);
        Event::assertDispatchedTimes(PayoutReleased::class, 1);
    }

    public function test_release_requires_reference(): void
    {
        [, $payment] = $this->bookingWithPayment();
        $payout = Payout::factory()->create(['payment_id' => $payment->id]);

        $this->actingAs($this->admin())->from(self::ADMIN_INDEX)
            ->post($this->releaseUrl($payout), ['transfer_reference' => '  ', 'note' => str_repeat('a', 1001)])
            ->assertRedirect(self::ADMIN_INDEX)
            ->assertSessionHasErrors(['transfer_reference' => 'Nomor referensi transfer wajib diisi.', 'note']);

        $this->assertSame(PayoutStatus::Pending, $payout->refresh()->status);
    }

    public function test_double_release_fails(): void
    {
        Event::fake([PayoutReleased::class]);
        [, $payment] = $this->bookingWithPayment();
        $payout = Payout::factory()->create(['payment_id' => $payment->id]);
        $admin = $this->admin();

        $this->actingAs($admin)->post($this->releaseUrl($payout), ['transfer_reference' => 'TRX-1']);
        $this->actingAs($admin)->from(self::ADMIN_INDEX)->post($this->releaseUrl($payout), ['transfer_reference' => 'TRX-2'])
            ->assertSessionHasErrors(['status' => 'Dana ini sudah disalurkan atau dibatalkan.']);

        $this->assertSame('TRX-1', $payout->refresh()->transfer_reference);
        Event::assertDispatchedTimes(PayoutReleased::class, 1);
    }

    public function test_held_payout_cannot_be_released(): void
    {
        $payout = Payout::factory()->held()->create();

        $this->actingAs($this->admin())->from(self::ADMIN_INDEX)
            ->post($this->releaseUrl($payout), ['transfer_reference' => 'TRX-1'])
            ->assertSessionHasErrors(['status' => 'Dana pelunasan masih ditahan sampai klien mengonfirmasi pekerjaan selesai.']);

        $this->assertSame(PayoutStatus::Held, $payout->refresh()->status);
    }

    public function test_release_blocked_while_booking_disputed(): void
    {
        $booking = Booking::factory()->disputed()->create();
        $payment = Payment::factory()->forBooking($booking)->verified()->create();
        $payout = Payout::factory()->create(['payment_id' => $payment->id]);

        $this->actingAs($this->admin())->from(self::ADMIN_INDEX)
            ->post($this->releaseUrl($payout), ['transfer_reference' => 'TRX-1'])
            ->assertSessionHasErrors(['status' => 'Pesanan sedang dalam sengketa; penyaluran ditunda.']);

        $this->assertSame(PayoutStatus::Pending, $payout->refresh()->status);

        $this->actingAs($this->admin())->get(self::ADMIN_INDEX)
            ->assertOk()
            ->assertSee('Sengketa');
    }

    public function test_cancel_unreleased_for_booking_cancels_held_and_pending_skips_released(): void
    {
        [$booking, $downPayment] = $this->bookingWithPayment();
        $settlement = Payment::factory()->forBooking($booking)->settlement()->verified()->create();
        $third = Payment::factory()->forBooking($booking)->settlement()->verified()->create();
        $pending = Payout::factory()->create(['payment_id' => $downPayment->id]);
        $held = Payout::factory()->held()->create(['payment_id' => $settlement->id]);
        $released = Payout::factory()->released()->create(['payment_id' => $third->id]);
        $other = Payout::factory()->create();

        $count = $this->service()->cancelUnreleasedForBooking($booking->id, 'Pesanan dibatalkan.');

        $this->assertSame(2, $count);
        $this->assertSame(PayoutStatus::Cancelled, $pending->refresh()->status);
        $this->assertSame('Pesanan dibatalkan.', $pending->note);
        $this->assertNotNull($pending->cancelled_at);
        $this->assertSame(PayoutStatus::Cancelled, $held->refresh()->status);
        $this->assertSame(PayoutStatus::Released, $released->refresh()->status);
        $this->assertSame(PayoutStatus::Pending, $other->refresh()->status);
    }

    public function test_make_held_ready_for_booking(): void
    {
        [$booking, $downPayment] = $this->bookingWithPayment();
        $settlement = Payment::factory()->forBooking($booking)->settlement()->verified()->create();
        $held = Payout::factory()->held()->create(['payment_id' => $settlement->id]);
        $pending = Payout::factory()->create(['payment_id' => $downPayment->id, 'ready_at' => now()->subDay()]);
        $otherHeld = Payout::factory()->held()->create();

        $count = $this->service()->makeHeldReadyForBooking($booking->id);

        $this->assertSame(1, $count);
        $held->refresh();
        $this->assertSame(PayoutStatus::Pending, $held->status);
        $this->assertNotNull($held->ready_at);
        $this->assertTrue($pending->refresh()->ready_at->isPast());
        $this->assertSame(PayoutStatus::Held, $otherHeld->refresh()->status);
        $this->assertSame(0, $this->service()->makeHeldReadyForBooking($booking->id));
    }

    public function test_admin_page_totals_and_tabs(): void
    {
        Payout::factory()->create(['amount' => 1_000_000]);
        Payout::factory()->held()->create(['amount' => 2_000_000]);
        Payout::factory()->released()->create(['amount' => 4_000_000]);
        Payout::factory()->cancelled()->create(['amount' => 8_000_000]);

        $this->actingAs($this->admin())->get(self::ADMIN_INDEX)
            ->assertOk()
            ->assertSee('Penyaluran Dana')
            ->assertSee('Catat transfer dana DP dan pelunasan ke rekening arsitek.')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Rp 2.000.000')
            ->assertSee('Rp 4.000.000')
            ->assertSee('Catat penyaluran')
            ->assertDontSee('Menunggu konfirmasi klien');

        $this->actingAs($this->admin())->get(self::ADMIN_INDEX.'?status=held')
            ->assertOk()
            ->assertSee('Menunggu konfirmasi klien')
            ->assertDontSee('Catat penyaluran');

        $this->actingAs($this->admin())->get(self::ADMIN_INDEX.'?status=released')->assertOk()->assertSee('TRX-');
        $this->actingAs($this->admin())->get(self::ADMIN_INDEX.'?status=cancelled')->assertOk()->assertSee('Dibatalkan');
    }

    public function test_invalid_filter_redirects_without_query(): void
    {
        $this->actingAs($this->admin())->get(self::ADMIN_INDEX.'?status=zzz&search=a')
            ->assertRedirect(route('payment.admin.payouts.index'));
    }

    public function test_architect_sees_only_own_payouts_and_totals(): void
    {
        $mine = Payout::factory()->create(['amount' => 1_000_000]);
        $architect = $mine->architectProfile->user;
        Payout::factory()->held()->create(['architect_id' => $mine->architect_id, 'amount' => 2_000_000]);
        Payout::factory()->create(['amount' => 9_999_000]);

        $this->actingAs($architect)->get(self::ARCHITECT_INDEX)
            ->assertOk()
            ->assertSee('Dana Saya')
            ->assertSee('Dana DP dan pelunasan dari klien yang sudah diverifikasi admin.')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Rp 2.000.000')
            ->assertDontSee('9.999.000')
            ->assertDontSee('Catat penyaluran');
    }

    public function test_booking_summary_shows_payout_status_to_architect_not_proof(): void
    {
        [$booking, $payment] = $this->bookingWithPayment();
        Payout::factory()->create(['payment_id' => $payment->id]);

        $this->actingAs($booking->architectProfile->user)->get(route('booking.show', $booking->id))
            ->assertOk()
            ->assertSee('Penyaluran dana:')
            ->assertSee('Siap disalurkan')
            ->assertDontSee(route('payment.proofs.show', $payment->id));

        $this->actingAs($booking->client)->get(route('booking.show', $booking->id))
            ->assertOk()
            ->assertDontSee('Penyaluran dana:');
    }

    public function test_guest_redirected_and_wrong_role_403(): void
    {
        $payout = Payout::factory()->create();

        $this->get(self::ADMIN_INDEX)->assertRedirect(route('login'));
        $this->post($this->releaseUrl($payout), ['transfer_reference' => 'X'])->assertRedirect(route('login'));
        $this->get(self::ARCHITECT_INDEX)->assertRedirect(route('login'));

        foreach ([User::factory()->client()->create(), $payout->architectProfile->user] as $user) {
            $this->actingAs($user)->get(self::ADMIN_INDEX)->assertForbidden();
            $this->actingAs($user)->post($this->releaseUrl($payout), ['transfer_reference' => 'X'])->assertForbidden();
        }

        foreach ([User::factory()->client()->create(), $this->admin()] as $user) {
            $this->actingAs($user)->get(self::ARCHITECT_INDEX)->assertForbidden();
        }

        $this->assertSame(PayoutStatus::Pending, $payout->refresh()->status);
    }

    public function test_api_release_and_index(): void
    {
        $payout = Payout::factory()->create(['amount' => 3_000_000]);
        Payout::factory()->held()->create();
        $admin = $this->tokenFor($this->admin());

        $this->withToken($admin)->getJson(self::API_ADMIN)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('meta.totals.pending', 3_000_000);

        $this->withToken($admin)->postJson(self::API_ADMIN.'/'.$payout->id.'/release', ['transfer_reference' => 'TRX-9'])
            ->assertOk()
            ->assertJsonPath('message', 'Penyaluran dana dicatat.')
            ->assertJsonPath('data.status', 'released')
            ->assertJsonPath('data.transfer_reference', 'TRX-9');

        $this->withToken($admin)->postJson(self::API_ADMIN.'/'.$payout->id.'/release', ['transfer_reference' => 'TRX-9'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->withToken($admin)->postJson(self::API_ADMIN.'/'.$payout->id.'/release', [])
            ->assertUnprocessable()->assertJsonValidationErrors('transfer_reference');
        $this->withToken($admin)->getJson(self::API_ADMIN.'?status=zzz')->assertUnprocessable();
    }

    public function test_api_architect_index_with_totals(): void
    {
        $mine = Payout::factory()->create(['amount' => 1_000_000]);
        Payout::factory()->create(['amount' => 5_000_000]);
        $token = $this->tokenFor($mine->architectProfile->user);

        $this->withToken($token)->getJson(self::API_ARCHITECT)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.totals.pending', 1_000_000)
            ->assertJsonPath('meta.totals.held', 0);
    }

    public function test_api_release_index_401_403(): void
    {
        $payout = Payout::factory()->create();

        $this->getJson(self::API_ADMIN)->assertUnauthorized();
        $this->postJson(self::API_ADMIN.'/'.$payout->id.'/release', ['transfer_reference' => 'X'])->assertUnauthorized();
        $this->getJson(self::API_ARCHITECT)->assertUnauthorized();

        foreach ([User::factory()->client()->create(), $payout->architectProfile->user] as $user) {
            $token = $this->tokenFor($user);
            $this->withToken($token)->getJson(self::API_ADMIN)->assertForbidden();
            $this->withToken($token)->postJson(self::API_ADMIN.'/'.$payout->id.'/release', ['transfer_reference' => 'X'])->assertForbidden();
        }

        foreach ([User::factory()->client()->create(), $this->admin()] as $user) {
            $this->withToken($this->tokenFor($user))->getJson(self::API_ARCHITECT)->assertForbidden();
        }
    }

    public function test_sidebar_and_architect_menu_links(): void
    {
        $this->actingAs($this->admin())->get(self::ADMIN_INDEX)
            ->assertOk()
            ->assertSee('href="'.route('payment.admin.payouts.index').'" class="admin-nav__link is-active" aria-current="page"', false)
            ->assertSee('Segera hadir');

        $architect = Payout::factory()->create()->architectProfile->user;
        $this->actingAs($architect)->get(self::ARCHITECT_INDEX)
            ->assertOk()
            ->assertSee('href="'.route('payment.architect.payouts.index').'" class="topnav__link is-active"', false);
    }
}
