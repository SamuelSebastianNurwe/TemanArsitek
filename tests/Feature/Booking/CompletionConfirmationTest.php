<?php

namespace Tests\Feature\Booking;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Events\BookingCompleted;
use App\Modules\Booking\Models\Booking;
use App\Modules\Payment\Enums\PayoutStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Payout;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompletionConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private const TOTAL = 17_500_001;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function tokenFor(User $user): string
    {
        return app(AuthService::class)->issueApiToken($user);
    }

    private function confirmUrl(Booking $booking): string
    {
        return '/pesanan/'.$booking->id.'/konfirmasi-selesai';
    }

    private function revisionUrl(Booking $booking): string
    {
        return '/pesanan/'.$booking->id.'/minta-revisi';
    }

    /**
     * Pesanan menunggu konfirmasi dengan pelunasan terverifikasi dan dana ditahan.
     *
     * @return array{0: Booking, 1: Payout}
     */
    private function confirmable(): array
    {
        $booking = Booking::factory()->awaitingConfirmation(self::TOTAL)->create();
        $payment = Payment::factory()->forBooking($booking)->settlement()->verified()->create();
        $payout = Payout::factory()->held()->create(['payment_id' => $payment->id]);

        return [$booking, $payout];
    }

    public function test_settlement_payable_after_completion_request(): void
    {
        $booking = Booking::factory()->awaitingSettlement(self::TOTAL)->create();
        Payment::factory()->forBooking($booking)->verified()->create();

        $this->actingAs($booking->client)->get(route('booking.show', $booking))
            ->assertOk()
            ->assertSee('Bayar pelunasan')
            ->assertSee('Rp 8.750.001')
            ->assertSee('Dana pelunasan ditahan admin sampai Anda mengonfirmasi pekerjaan selesai.')
            ->assertSee('Arsitek mengajukan pekerjaan selesai.');

        $this->actingAs($booking->architectProfile->user)->get(route('booking.show', $booking))
            ->assertSee('Menunggu pelunasan klien.');
    }

    public function test_client_confirms_completes_booking_and_readies_held_payout(): void
    {
        [$booking, $payout] = $this->confirmable();
        $count = 0;
        Event::listen(BookingCompleted::class, function () use (&$count) {
            $count++;
        });

        $this->actingAs($booking->client)
            ->post($this->confirmUrl($booking))
            ->assertSessionHas('status', 'Pekerjaan dikonfirmasi selesai. Terima kasih!');

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Completed, $fresh->status);
        $this->assertNotNull($fresh->completion_confirmed_at);
        $this->assertNotNull($fresh->completed_at);
        $this->assertSame(1, $count);
        $this->assertSame(PayoutStatus::Pending, $payout->fresh()->status);
        $this->assertNotNull($payout->fresh()->ready_at);
    }

    public function test_client_requests_revision_funds_stay_held(): void
    {
        [$booking, $payout] = $this->confirmable();

        $this->actingAs($booking->client)
            ->post($this->revisionUrl($booking), ['reason' => 'Denah dapur perlu diperbaiki.'])
            ->assertSessionHas('status', 'Permintaan revisi terkirim.');

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::InProgress, $fresh->status);
        $this->assertSame('Denah dapur perlu diperbaiki.', $fresh->revision_note);
        $this->assertSame(PayoutStatus::Held, $payout->fresh()->status);

        $architect = $booking->architectProfile->user;
        $this->actingAs($architect)->get(route('booking.show', $booking))
            ->assertSee('Klien meminta revisi: Denah dapur perlu diperbaiki.');

        ProjectProgress::factory()->create(['booking_id' => $booking->id, 'author_id' => $architect->id, 'percent' => 100]);
        $this->actingAs($architect)
            ->post('/pesanan/'.$booking->id.'/progres', ['title' => 'Revisi denah', 'description' => 'Denah dapur diperbaiki.', 'percent' => 100])
            ->assertSessionHasNoErrors();
    }

    public function test_revision_requires_note(): void
    {
        [$booking] = $this->confirmable();

        $this->actingAs($booking->client)
            ->from('/pesanan/'.$booking->id)
            ->post($this->revisionUrl($booking), ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Alasan wajib diisi.']);
        $this->assertSame(BookingStatus::AwaitingConfirmation, $booking->fresh()->status);
    }

    public function test_confirmation_panel_shown_to_client_and_info_to_architect(): void
    {
        [$booking] = $this->confirmable();

        $this->actingAs($booking->client)->get(route('booking.show', $booking))
            ->assertSee('Konfirmasi Pekerjaan Selesai')
            ->assertSee('Minta Revisi')
            ->assertSee('Konfirmasi pekerjaan selesai? Dana pelunasan akan disalurkan ke arsitek.')
            ->assertSee('Dana pelunasan tetap ditahan selama revisi.');

        $this->actingAs($booking->architectProfile->user)->get(route('booking.show', $booking))
            ->assertSee('Pelunasan sudah diverifikasi dan ditahan admin. Menunggu konfirmasi klien.')
            ->assertDontSee('Konfirmasi Pekerjaan Selesai');
    }

    public function test_confirm_before_settlement_verified_fails(): void
    {
        foreach (['awaitingSettlement', 'inProgress'] as $state) {
            $booking = Booking::factory()->{$state}(self::TOTAL)->create();

            $this->actingAs($booking->client)
                ->from('/pesanan/'.$booking->id)
                ->post($this->confirmUrl($booking))
                ->assertSessionHasErrors(['status' => 'Pesanan ini tidak sedang menunggu konfirmasi selesai.']);
            $this->assertSame($state === 'inProgress' ? BookingStatus::InProgress : BookingStatus::AwaitingSettlement, $booking->fresh()->status);
        }
    }

    public function test_architect_and_other_client_cannot_confirm_403(): void
    {
        [$booking] = $this->confirmable();

        $this->actingAs($booking->architectProfile->user)->post($this->confirmUrl($booking))->assertForbidden();
        $this->actingAs($booking->architectProfile->user)->post($this->revisionUrl($booking), ['reason' => 'x'])->assertForbidden();
        $this->actingAs(User::factory()->client()->create())->post($this->confirmUrl($booking))->assertForbidden();
        $this->assertSame(BookingStatus::AwaitingConfirmation, $booking->fresh()->status);

        auth()->logout();
        $this->post($this->confirmUrl($booking))->assertRedirect('/login');
    }

    public function test_no_settlement_payment_while_awaiting_confirmation(): void
    {
        [$booking] = $this->confirmable();

        $this->actingAs($booking->client)
            ->from('/pesanan/'.$booking->id)
            ->post('/pembayaran/pesanan/'.$booking->id, [
                'sender_bank' => 'Bank BCA',
                'sender_account_name' => 'Budi Santoso',
                'transferred_on' => now()->toDateString(),
                'proof' => UploadedFile::fake()->create('bukti.jpg', 10, 'image/jpeg'),
            ])
            ->assertSessionHasErrors('status');
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_api_confirm_and_revision_422_401_403(): void
    {
        [$booking, $payout] = $this->confirmable();
        $base = '/api/v1/booking/bookings/'.$booking->id;
        $client = $this->tokenFor($booking->client);

        $this->postJson($base.'/confirm-completion')->assertUnauthorized();
        $this->postJson($base.'/request-revision', ['reason' => 'x'])->assertUnauthorized();
        $this->withToken($this->tokenFor($booking->architectProfile->user))->postJson($base.'/confirm-completion')->assertForbidden();
        $this->withToken($this->tokenFor(User::factory()->client()->create()))->postJson($base.'/request-revision', ['reason' => 'x'])->assertForbidden();

        $this->withToken($client)->postJson($base.'/request-revision', ['reason' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->withToken($client)->postJson($base.'/request-revision', ['reason' => 'Perbaiki fasad.'])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress');
        $this->withToken($client)->postJson($base.'/confirm-completion')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $booking->fresh()->forceFill(['status' => BookingStatus::AwaitingConfirmation])->save();
        $this->withToken($client)->postJson($base.'/confirm-completion')
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');
        $this->assertSame(PayoutStatus::Pending, $payout->fresh()->status);
    }
}
