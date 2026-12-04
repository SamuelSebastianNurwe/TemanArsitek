<?php

namespace Tests\Feature\Booking;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Events\BookingAccepted;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Events\BookingRejected;
use App\Modules\Booking\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class BookingResponseTest extends TestCase
{
    use RefreshDatabase;

    private function pendingFor(ArchitectProfile $profile): Booking
    {
        return Booking::factory()->forArchitect($profile)->create();
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function offer(array $extra = []): array
    {
        return $extra + [
            'offer_amount' => 'Rp 17.500.001',
            'offer_scope' => 'Denah, tampak, dan gambar kerja.',
            'offer_duration_days' => 30,
        ];
    }

    public function test_architect_sends_offer_with_dotted_amount(): void
    {
        Event::fake([BookingAccepted::class]);
        $profile = ArchitectProfile::factory()->verified()->create();
        $booking = $this->pendingFor($profile);

        $this->actingAs($profile->user)->post(route('booking.architect.offer', $booking->id), $this->offer())
            ->assertRedirect()
            ->assertSessionHas('status', 'Penawaran terkirim.');

        $booking->refresh();
        $this->assertSame(BookingStatus::Offered, $booking->status);
        $this->assertSame(17500001, $booking->offer_amount);
        $this->assertSame(30, $booking->offer_duration_days);
        $this->assertNotNull($booking->responded_at);
        Event::assertDispatchedTimes(BookingAccepted::class, 1);
    }

    public function test_offer_validation(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $booking = $this->pendingFor($profile);
        $url = route('booking.architect.offer', $booking->id);

        $this->actingAs($profile->user)->post($url, [])
            ->assertSessionHasErrors(['offer_amount', 'offer_scope', 'offer_duration_days']);
        $this->post($url, $this->offer(['offer_amount' => '0']))->assertSessionHasErrors('offer_amount');
        $this->post($url, $this->offer(['offer_duration_days' => 400]))
            ->assertSessionHasErrors(['offer_duration_days' => 'Durasi pengerjaan 1–365 hari.']);
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_offer_outside_package_range_is_allowed(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $booking = $this->pendingFor($profile);

        $this->actingAs($profile->user)->post(route('booking.architect.offer', $booking->id), $this->offer(['offer_amount' => '999999999']))
            ->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Offered, $booking->fresh()->status);
    }

    public function test_reject_requires_reason(): void
    {
        Event::fake([BookingRejected::class]);
        $profile = ArchitectProfile::factory()->verified()->create();
        $booking = $this->pendingFor($profile);
        $url = route('booking.architect.reject', $booking->id);

        $this->actingAs($profile->user)->post($url, [])->assertSessionHasErrors(['reason' => 'Alasan wajib diisi.']);
        $this->post($url, ['reason' => 'Jadwal penuh.'])->assertSessionHas('status', 'Pesanan ditolak.');

        $booking->refresh();
        $this->assertSame(BookingStatus::Rejected, $booking->status);
        $this->assertSame('Jadwal penuh.', $booking->rejection_reason);
        Event::assertDispatchedTimes(BookingRejected::class, 1);
    }

    public function test_double_offer_or_offer_after_cancel_fails(): void
    {
        Event::fake([BookingAccepted::class]);
        $profile = ArchitectProfile::factory()->verified()->create();
        $booking = $this->pendingFor($profile);
        $cancelled = Booking::factory()->forArchitect($profile)->cancelled()->create();

        $this->actingAs($profile->user)->post(route('booking.architect.offer', $booking->id), $this->offer())->assertSessionHasNoErrors();
        $this->post(route('booking.architect.offer', $booking->id), $this->offer())
            ->assertSessionHasErrors(['status' => 'Pesanan ini sudah ditanggapi atau dibatalkan.']);
        $this->post(route('booking.architect.offer', $cancelled->id), $this->offer())->assertSessionHasErrors('status');

        Event::assertDispatchedTimes(BookingAccepted::class, 1);
    }

    public function test_client_accepts_offer_once(): void
    {
        $booking = Booking::factory()->offered()->create();

        $this->actingAs($booking->client)->post(route('booking.client.accept-offer', $booking->id))
            ->assertSessionHas('status', 'Penawaran disetujui. Silakan bayar DP.');
        $this->assertSame(BookingStatus::AwaitingDownPayment, $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->offer_accepted_at);

        $this->post(route('booking.client.accept-offer', $booking->id))
            ->assertSessionHasErrors(['status' => 'Penawaran ini tidak bisa disetujui lagi.']);
    }

    public function test_client_declines_offer_with_default_reason(): void
    {
        Event::fake([BookingCancelled::class]);
        $booking = Booking::factory()->offered()->create();

        $this->actingAs($booking->client)->post(route('booking.client.decline-offer', $booking->id))
            ->assertSessionHas('status', 'Penawaran ditolak.');

        $booking->refresh();
        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertSame('Klien menolak penawaran.', $booking->cancellation_reason);
        $this->assertSame($booking->client_id, $booking->cancelled_by);
        Event::assertDispatchedTimes(BookingCancelled::class, 1);
    }

    public function test_client_cancels_pending_and_awaiting_down_payment(): void
    {
        $pending = Booking::factory()->create();
        $awaiting = Booking::factory()->awaitingDownPayment()->create();

        $this->actingAs($pending->client)->post(route('booking.client.cancel', $pending->id), [])
            ->assertSessionHasErrors(['reason' => 'Alasan wajib diisi.']);
        $this->post(route('booking.client.cancel', $pending->id), ['reason' => 'Berubah rencana.'])
            ->assertSessionHas('status', 'Pesanan dibatalkan.');
        $this->actingAs($awaiting->client)->post(route('booking.client.cancel', $awaiting->id), ['reason' => 'Tidak jadi.']);

        $this->assertSame(BookingStatus::Cancelled, $pending->fresh()->status);
        $this->assertSame('Berubah rencana.', $pending->fresh()->cancellation_reason);
        $this->assertSame(BookingStatus::Cancelled, $awaiting->fresh()->status);
    }

    public function test_cannot_cancel_in_progress(): void
    {
        $booking = Booking::factory()->inProgress()->create();
        $offered = Booking::factory()->offered()->create();

        $this->actingAs($booking->client)->post(route('booking.client.cancel', $booking->id), ['reason' => 'Tidak jadi.'])
            ->assertSessionHasErrors(['status' => 'Pesanan ini tidak bisa dibatalkan lagi.']);
        $this->actingAs($offered->client)->post(route('booking.client.cancel', $offered->id), ['reason' => 'Tidak jadi.'])
            ->assertSessionHasErrors('status');
        $this->assertSame(BookingStatus::InProgress, $booking->fresh()->status);
    }

    public function test_other_architect_and_other_client_403(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $booking = $this->pendingFor($profile);
        $offered = Booking::factory()->offered()->create();
        $otherArchitect = ArchitectProfile::factory()->verified()->create()->user;

        $this->actingAs($otherArchitect)->post(route('booking.architect.offer', $booking->id), $this->offer())->assertForbidden();
        $this->post(route('booking.architect.reject', $booking->id), ['reason' => 'x'])->assertForbidden();
        $this->actingAs(User::factory()->client()->create())->post(route('booking.client.accept-offer', $offered->id))->assertForbidden();
        $this->post(route('booking.client.decline-offer', $offered->id))->assertForbidden();
        $this->post(route('booking.client.cancel', $booking->id), ['reason' => 'x'])->assertForbidden();
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_inbox_tabs_counts_and_only_own(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $pending = $this->pendingFor($profile);
        $offered = Booking::factory()->forArchitect($profile)->offered()->create();
        Booking::factory()->forArchitect($profile)->inProgress()->create();
        Booking::factory()->forArchitect($profile)->rejected()->create();
        $foreign = Booking::factory()->create();

        $this->actingAs($profile->user)->get(route('booking.architect.index'))
            ->assertOk()
            ->assertSee('Pesanan Masuk')
            ->assertSee($pending->code())
            ->assertDontSee($offered->code())
            ->assertDontSee($foreign->code());

        $this->get(route('booking.architect.index', ['filter' => 'offered']))->assertSee($offered->code())->assertDontSee($pending->code());
        $this->get(route('booking.architect.index', ['filter' => 'all']))->assertSee($pending->code())->assertSee($offered->code());
        $this->assertSame(
            ['pending' => 1, 'offered' => 1, 'active' => 1, 'closed' => 1, 'all' => 4],
            app(\App\Modules\Booking\Services\BookingService::class)->countForArchitect($profile),
        );
    }

    public function test_inbox_invalid_filter_redirects_without_query(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($profile->user)->get(route('booking.architect.index', ['filter' => 'xyz']))
            ->assertRedirect(route('booking.architect.index'));
    }

    public function test_menu_shows_incoming_orders_link(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($profile->user)->get(route('booking.architect.index'))
            ->assertSee(route('booking.architect.index'), false)
            ->assertSee('Pesanan Masuk');
    }

    public function test_show_renders_action_panels_per_role(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $pending = $this->pendingFor($profile);

        $this->actingAs($profile->user)->get(route('booking.show', $pending->id))
            ->assertSee('Kirim Penawaran')->assertSee('Acuan paket: '.$pending->package_price_label);
        $this->actingAs($pending->client)->get(route('booking.show', $pending->id))
            ->assertSee('Batalkan Pesanan')->assertDontSee('Kirim Penawaran');

        $offered = Booking::factory()->offered()->create();
        $this->actingAs($offered->client)->get(route('booking.show', $offered->id))
            ->assertSee('Setujui Penawaran')->assertSee('Tolak Penawaran');
    }

    public function test_guest_redirected_client_cannot_respond_403(): void
    {
        $booking = Booking::factory()->create();

        $this->post(route('booking.architect.offer', $booking->id), $this->offer())->assertRedirect(route('login'));
        $this->get(route('booking.architect.index'))->assertRedirect(route('login'));
        $this->actingAs($booking->client)->post(route('booking.architect.offer', $booking->id), $this->offer())->assertForbidden();
        $this->get(route('booking.architect.index'))->assertForbidden();
    }
}
