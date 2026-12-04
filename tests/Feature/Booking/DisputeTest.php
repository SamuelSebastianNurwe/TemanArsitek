<?php

namespace Tests\Feature\Booking;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Enums\DisputeOutcome;
use App\Modules\Booking\Models\Booking;
use App\Modules\Payment\Enums\PayoutStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Payout;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DisputeTest extends TestCase
{
    use RefreshDatabase;

    private const REASON = 'Arsitek tidak memberi kabar.';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function tokenFor(User $user): string
    {
        return app(AuthService::class)->issueApiToken($user);
    }

    private function openUrl(Booking $booking): string
    {
        return '/pesanan/'.$booking->id.'/sengketa';
    }

    private function resolveUrl(Booking $booking): string
    {
        return '/admin/pesanan/'.$booking->id.'/putuskan-sengketa';
    }

    /**
     * @return array<string, string>
     */
    private function decision(DisputeOutcome $outcome, string $note = 'Diputuskan admin.'): array
    {
        return ['outcome' => $outcome->value, 'resolution' => $note];
    }

    public function test_client_opens_dispute_in_progress(): void
    {
        $booking = Booking::factory()->inProgress()->create();

        $this->actingAs($booking->client)->get(route('booking.show', $booking))
            ->assertOk()->assertSee('Laporkan masalah');

        $this->actingAs($booking->client)->post($this->openUrl($booking), ['reason' => self::REASON])
            ->assertRedirect()
            ->assertSessionHas('status', 'Sengketa dilaporkan ke admin.');

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Disputed, $fresh->status);
        $this->assertSame(BookingStatus::InProgress, $fresh->status_before_dispute);
        $this->assertSame(self::REASON, $fresh->dispute_reason);
        $this->assertSame($booking->client_id, $fresh->disputed_by);
        $this->assertNotNull($fresh->disputed_at);

        $this->actingAs($booking->client)->get(route('booking.show', $booking))
            ->assertSee('Sengketa dibuka oleh '.$booking->client->name)
            ->assertSee('ditunda sampai admin memutuskan');
    }

    public function test_architect_opens_dispute_when_client_unresponsive(): void
    {
        $booking = Booking::factory()->awaitingSettlement()->create();

        $this->actingAs($booking->architectProfile->user)->post($this->openUrl($booking), ['reason' => 'Klien tidak membayar pelunasan.'])
            ->assertSessionHas('status');

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Disputed, $fresh->status);
        $this->assertSame(BookingStatus::AwaitingSettlement, $fresh->status_before_dispute);
        $this->assertSame($booking->architectProfile->user_id, $fresh->disputed_by);
    }

    public function test_cannot_dispute_pending_completed_or_twice(): void
    {
        foreach ([Booking::factory()->create(), Booking::factory()->completed()->create(), Booking::factory()->disputed()->create()] as $booking) {
            $this->actingAs($booking->client)->from('/asal')->post($this->openUrl($booking), ['reason' => self::REASON])
                ->assertRedirect('/asal')
                ->assertSessionHasErrors(['status' => 'Sengketa hanya bisa dibuka saat proyek berjalan, menunggu konfirmasi, atau menunggu pelunasan.']);
        }

        $booking = Booking::factory()->inProgress()->create();
        $this->actingAs($booking->client)->from('/asal')->post($this->openUrl($booking), ['reason' => ' '])
            ->assertSessionHasErrors('reason');
        $this->assertSame(BookingStatus::InProgress, $booking->fresh()->status);
    }

    public function test_disputed_booking_blocks_progress_payment_and_payout_release(): void
    {
        $booking = Booking::factory()->disputed()->create();
        $architect = $booking->architectProfile->user;

        $this->actingAs($architect)->post('/pesanan/'.$booking->id.'/progres', [
            'title' => 'Denah', 'description' => 'Denah final.', 'percent' => 40,
            'attachments' => [UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg')],
        ])->assertSessionHasErrors();
        $this->assertSame(0, ProjectProgress::query()->count());

        $this->actingAs($booking->client)->post('/pembayaran/pesanan/'.$booking->id, [
            'sender_bank' => 'Bank BCA', 'sender_account_name' => 'Budi', 'transferred_on' => now()->toDateString(),
            'proof' => UploadedFile::fake()->create('bukti.jpg', 10, 'image/jpeg'),
        ])->assertSessionHasErrors();
        $this->assertSame(0, Payment::query()->count());

        $payment = Payment::factory()->forBooking($booking)->verified()->create();
        $payout = Payout::factory()->create(['payment_id' => $payment->id]);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/penyaluran-dana/'.$payout->id.'/salurkan', ['transfer_reference' => 'TRX-1'])
            ->assertSessionHasErrors('status');
        $this->assertSame(PayoutStatus::Pending, $payout->fresh()->status);
    }

    public function test_resolve_continue_restores_previous_status(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->disputed(BookingStatus::AwaitingConfirmation)->create();

        $this->actingAs($admin)->post($this->resolveUrl($booking), $this->decision(DisputeOutcome::Continue, 'Lanjutkan, klien ditegur.'))
            ->assertSessionHas('status', 'Keputusan sengketa disimpan.');

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::AwaitingConfirmation, $fresh->status);
        $this->assertSame(DisputeOutcome::Continue, $fresh->dispute_outcome);
        $this->assertSame('Lanjutkan, klien ditegur.', $fresh->dispute_resolution);
        $this->assertSame($admin->id, $fresh->dispute_resolved_by);
        $this->assertNotNull($fresh->dispute_resolved_at);

        $this->actingAs($admin)->get(route('booking.show', $booking))
            ->assertSee('Keputusan admin: Lanjutkan pekerjaan')
            ->assertSee('Lanjutkan, klien ditegur.');
    }

    public function test_resolve_complete_completes_when_settlement_paid_else_awaits_settlement(): void
    {
        $admin = User::factory()->admin()->create();

        $paid = Booking::factory()->disputed(BookingStatus::AwaitingConfirmation)->create();
        $payment = Payment::factory()->forBooking($paid)->settlement()->verified()->create();
        $payout = Payout::factory()->held()->create(['payment_id' => $payment->id]);

        $this->actingAs($admin)->post($this->resolveUrl($paid), $this->decision(DisputeOutcome::Complete))->assertSessionHasNoErrors();

        $fresh = $paid->fresh();
        $this->assertSame(BookingStatus::Completed, $fresh->status);
        $this->assertNotNull($fresh->completion_confirmed_at);
        $this->assertNotNull($fresh->completed_at);
        $this->assertSame(PayoutStatus::Pending, $payout->fresh()->status);
        $this->assertNotNull($payout->fresh()->ready_at);

        $unpaid = Booking::factory()->disputed(BookingStatus::AwaitingSettlement)->create();
        $this->actingAs($admin)->post($this->resolveUrl($unpaid), $this->decision(DisputeOutcome::Complete))->assertSessionHasNoErrors();

        $fresh = $unpaid->fresh();
        $this->assertSame(BookingStatus::AwaitingSettlement, $fresh->status);
        $this->assertNotNull($fresh->completion_requested_at);
        $this->assertNull($fresh->completed_at);
    }

    public function test_held_funds_frozen_during_dispute(): void
    {
        $booking = Booking::factory()->disputed(BookingStatus::AwaitingConfirmation)->create();
        $payment = Payment::factory()->forBooking($booking)->settlement()->verified()->create();
        $payout = Payout::factory()->held()->create(['payment_id' => $payment->id]);

        $this->actingAs($booking->client)->get(route('booking.show', $booking))->assertOk();

        $this->assertSame(PayoutStatus::Held, $payout->fresh()->status);
        $this->assertSame(BookingStatus::Disputed, $booking->fresh()->status);
    }

    public function test_resolve_cancel_cancels_held_and_pending_payouts_but_keeps_released(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->disputed(BookingStatus::AwaitingConfirmation)->create();
        $dp = Payment::factory()->forBooking($booking)->verified()->create();
        $settlement = Payment::factory()->forBooking($booking)->settlement()->verified()->create();
        $released = Payout::factory()->released()->create(['payment_id' => $dp->id]);
        $held = Payout::factory()->held()->create(['payment_id' => $settlement->id]);

        $this->actingAs($admin)->post($this->resolveUrl($booking), $this->decision(DisputeOutcome::Cancel, 'Dana dikembalikan ke klien lewat transfer.'))
            ->assertSessionHasNoErrors();

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Cancelled, $fresh->status);
        $this->assertSame('Dana dikembalikan ke klien lewat transfer.', $fresh->cancellation_reason);
        $this->assertSame($admin->id, $fresh->cancelled_by);
        $this->assertNotNull($fresh->cancelled_at);
        $this->assertSame(PayoutStatus::Cancelled, $held->fresh()->status);
        $this->assertSame('Pesanan dibatalkan: Dana dikembalikan ke klien lewat transfer.', $held->fresh()->note);
        $this->assertSame(PayoutStatus::Released, $released->fresh()->status);
    }

    public function test_resolve_requires_outcome_and_note(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->disputed()->create();

        $this->actingAs($admin)->get(route('booking.show', $booking))
            ->assertOk()
            ->assertSee('Putuskan Sengketa')
            ->assertSee('Dana DP yang sudah disalurkan tidak ditarik otomatis');
        $this->actingAs($booking->client)->get(route('booking.show', $booking))->assertDontSee('Putuskan Sengketa');

        $this->actingAs($admin)->from('/asal')->post($this->resolveUrl($booking), [])
            ->assertRedirect('/asal')
            ->assertSessionHasErrors(['outcome' => 'Pilih keputusan sengketa.', 'resolution' => 'Catatan keputusan wajib diisi.']);
        $this->actingAs($admin)->from('/asal')->post($this->resolveUrl($booking), ['outcome' => 'bogus', 'resolution' => 'x'])
            ->assertSessionHasErrors(['outcome' => 'Pilih keputusan sengketa.']);

        $this->assertSame(BookingStatus::Disputed, $booking->fresh()->status);
    }

    public function test_double_resolve_fails(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->disputed()->create();

        $this->actingAs($admin)->post($this->resolveUrl($booking), $this->decision(DisputeOutcome::Continue));
        $this->actingAs($admin)->from('/asal')->post($this->resolveUrl($booking), $this->decision(DisputeOutcome::Cancel))
            ->assertSessionHasErrors(['status' => 'Pesanan ini tidak sedang bersengketa.']);

        $this->assertSame(BookingStatus::InProgress, $booking->fresh()->status);
    }

    public function test_outsider_cannot_open_403_and_non_admin_cannot_resolve_403(): void
    {
        $booking = Booking::factory()->inProgress()->create();
        $disputed = Booking::factory()->disputed()->create();
        $otherClient = User::factory()->client()->create();
        $otherArchitect = ArchitectProfile::factory()->verified()->create()->user;

        $this->actingAs($otherClient)->post($this->openUrl($booking), ['reason' => self::REASON])->assertForbidden();
        $this->actingAs($otherArchitect)->post($this->openUrl($booking), ['reason' => self::REASON])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post($this->openUrl($booking), ['reason' => self::REASON])->assertForbidden();
        $this->actingAs($disputed->client)->post($this->resolveUrl($disputed), $this->decision(DisputeOutcome::Continue))->assertForbidden();
        $this->actingAs($disputed->architectProfile->user)->post($this->resolveUrl($disputed), $this->decision(DisputeOutcome::Continue))->assertForbidden();

        $this->assertSame(BookingStatus::InProgress, $booking->fresh()->status);
        $this->assertSame(BookingStatus::Disputed, $disputed->fresh()->status);
    }

    public function test_guest_redirected(): void
    {
        $booking = Booking::factory()->inProgress()->create();

        $this->post($this->openUrl($booking), ['reason' => self::REASON])->assertRedirect('/login');
        $this->post($this->resolveUrl($booking), $this->decision(DisputeOutcome::Continue))->assertRedirect('/login');
    }

    public function test_api_open_resolve_422_401_403(): void
    {
        $booking = Booking::factory()->inProgress()->create();
        $client = $booking->client;
        $admin = User::factory()->admin()->create();
        $open = '/api/v1/booking/bookings/'.$booking->id.'/disputes';
        $resolve = '/api/v1/booking/admin/bookings/'.$booking->id.'/resolve-dispute';

        $this->postJson($open, ['reason' => self::REASON])->assertUnauthorized();
        $this->postJson($resolve, $this->decision(DisputeOutcome::Continue))->assertUnauthorized();
        $this->withToken($this->tokenFor($admin))->postJson($open, ['reason' => self::REASON])->assertForbidden();
        $this->withToken($this->tokenFor($client))->postJson($resolve, $this->decision(DisputeOutcome::Continue))->assertForbidden();
        $this->withToken($this->tokenFor($client))->postJson($open, [])->assertUnprocessable()->assertJsonValidationErrors('reason');

        $this->withToken($this->tokenFor($client))->postJson($open, ['reason' => self::REASON])
            ->assertOk()->assertJsonPath('data.status', 'disputed')->assertJsonPath('data.dispute_reason', self::REASON);
        $this->withToken($this->tokenFor($client))->postJson($open, ['reason' => self::REASON])
            ->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->withToken($this->tokenFor($admin))->postJson($resolve, [])->assertUnprocessable()->assertJsonValidationErrors(['outcome', 'resolution']);
        $this->withToken($this->tokenFor($admin))->postJson($resolve, $this->decision(DisputeOutcome::Continue))
            ->assertOk()->assertJsonPath('data.status', 'in_progress')->assertJsonPath('data.dispute_outcome', 'continue');
        $this->withToken($this->tokenFor($admin))->postJson($resolve, $this->decision(DisputeOutcome::Continue))
            ->assertUnprocessable()->assertJsonValidationErrors('status');
    }
}
