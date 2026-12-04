<?php

namespace Tests\Feature\Payment;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Events\BookingCompleted;
use App\Modules\Booking\Models\Booking;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Enums\PayoutStatus;
use App\Modules\Payment\Events\PaymentRejected;
use App\Modules\Payment\Events\PaymentVerified;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Payout;
use App\Modules\Payment\Services\PaymentVerificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const INDEX = '/admin/pembayaran';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function service(): PaymentVerificationService
    {
        return app(PaymentVerificationService::class);
    }

    private function url(Payment $payment, string $action = ''): string
    {
        return self::INDEX.'/'.$payment->id.$action;
    }

    public function test_verify_booking_down_payment_starts_project_and_creates_pending_payout(): void
    {
        Event::fake([PaymentVerified::class]);
        $booking = Booking::factory()->awaitingDownPayment(17_500_001)->create();
        $payment = Payment::factory()->forBooking($booking)->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post($this->url($payment, '/verifikasi'))
            ->assertRedirect(route('payment.admin.payments.show', $payment->id))
            ->assertSessionHas('status', "Pembayaran {$payment->reference()} terverifikasi.");

        $payment->refresh();
        $this->assertSame(PaymentStatus::Verified, $payment->status);
        $this->assertSame($admin->id, $payment->reviewed_by);
        $this->assertNotNull($payment->reviewed_at);
        $booking->refresh();
        $this->assertSame(BookingStatus::InProgress, $booking->status);
        $this->assertNotNull($booking->started_at);
        $payout = Payout::query()->sole();
        $this->assertSame(PayoutStatus::Pending, $payout->status);
        $this->assertSame(8_750_000, $payout->amount);
        $this->assertSame($payment->architect_id, $payout->architect_id);
        $this->assertNotNull($payout->ready_at);
        Event::assertDispatchedTimes(PaymentVerified::class, 1);
    }

    public function test_verify_settlement_holds_payout_until_confirmation(): void
    {
        Event::fake([BookingCompleted::class]);
        $booking = Booking::factory()->awaitingSettlement(17_500_001)->create();
        $payment = Payment::factory()->forBooking($booking)->settlement()->create();

        $this->actingAs($this->admin())->post($this->url($payment, '/verifikasi'))->assertRedirect();

        $booking->refresh();
        $this->assertSame(BookingStatus::AwaitingConfirmation, $booking->status);
        $this->assertNotNull($booking->settlement_paid_at);
        $payout = Payout::query()->sole();
        $this->assertSame(PayoutStatus::Held, $payout->status);
        $this->assertSame(8_750_001, $payout->amount);
        $this->assertNull($payout->ready_at);
        Event::assertNotDispatched(BookingCompleted::class);
    }

    public function test_verify_consultation_down_payment_activates_chat(): void
    {
        $consultation = Consultation::factory()->awaitingPayment()->create();
        $payment = Payment::factory()->forConsultation($consultation)->create();

        $this->actingAs($this->admin())->post($this->url($payment, '/verifikasi'))->assertRedirect();

        $consultation->refresh();
        $this->assertSame(ConsultationStatus::Active, $consultation->status);
        $this->assertTrue($consultation->messages()->where('body', 'like', '%Pembayaran DP terverifikasi%')->exists());
        $this->assertSame(PayoutStatus::Pending, Payout::query()->sole()->status);
    }

    public function test_verify_consultation_settlement_creates_pending_payout(): void
    {
        $consultation = Consultation::factory()->completed()->create();
        Payment::factory()->forConsultation($consultation)->verified()->create();
        $settlement = Payment::factory()->forConsultation($consultation)->settlement()->create();

        $this->actingAs($this->admin())->post($this->url($settlement, '/verifikasi'))->assertRedirect();

        $this->assertSame(ConsultationStatus::Completed, $consultation->fresh()->status);
        $payout = Payout::query()->where('payment_id', $settlement->id)->sole();
        $this->assertSame(PayoutStatus::Pending, $payout->status);
        $this->assertSame($settlement->amount, $payout->amount);
    }

    public function test_double_verify_fails_without_second_payout(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $payment = Payment::factory()->forBooking($booking)->create();
        $admin = $this->admin();
        $stale = Payment::query()->findOrFail($payment->id);

        $this->service()->verify($payment, $admin);

        try {
            $this->service()->verify($stale, $admin);
            $this->fail('Verifikasi kedua seharusnya ditolak.');
        } catch (ValidationException $failure) {
            $this->assertSame('Pembayaran ini sudah diproses.', $failure->errors()['status'][0]);
        }
        $this->assertSame(1, Payout::query()->count());
    }

    public function test_double_verify_via_web_shows_status_error(): void
    {
        $payment = Payment::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post($this->url($payment, '/verifikasi'));
        $this->actingAs($admin)->post($this->url($payment, '/verifikasi'))->assertSessionHasErrors('status');

        $this->assertSame(1, Payout::query()->count());
    }

    public function test_verify_after_booking_cancelled_rolls_back(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $payment = Payment::factory()->forBooking($booking)->create();
        $booking->forceFill(['status' => BookingStatus::Cancelled])->save();

        $response = $this->actingAs($this->admin())->post($this->url($payment, '/verifikasi'));

        $response->assertSessionHasErrors('status');
        $this->assertStringContainsString('Tolak bukti ini bila pesanan sudah berubah.', session('errors')->first('status'));
        $this->assertSame(PaymentStatus::Submitted, $payment->fresh()->status);
        $this->assertSame(0, Payout::query()->count());
    }

    public function test_reject_requires_reason_and_allows_resubmission(): void
    {
        Event::fake([PaymentRejected::class]);
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $payment = Payment::factory()->forBooking($booking)->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post($this->url($payment, '/tolak'), ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Alasan penolakan wajib diisi.']);
        $this->assertSame(PaymentStatus::Submitted, $payment->fresh()->status);

        $this->actingAs($admin)->post($this->url($payment, '/tolak'), ['reason' => 'Nominal tidak sesuai.'])
            ->assertRedirect(route('payment.admin.payments.show', $payment->id))
            ->assertSessionHas('status', 'Pembayaran ditolak. Klien diminta mengunggah ulang.');

        $payment->refresh();
        $this->assertSame(PaymentStatus::Rejected, $payment->status);
        $this->assertSame('Nominal tidak sesuai.', $payment->rejection_reason);
        $this->assertSame($admin->id, $payment->reviewed_by);
        $this->assertSame(BookingStatus::AwaitingDownPayment, $booking->fresh()->status);
        $this->assertSame(0, Payout::query()->count());
        Event::assertDispatchedTimes(PaymentRejected::class, 1);

        $this->actingAs($booking->client)->get('/pembayaran/pesanan/'.$booking->id)->assertOk()->assertSee('Nominal tidak sesuai.');
    }

    public function test_reject_after_verify_fails(): void
    {
        $payment = Payment::factory()->create();
        $admin = $this->admin();
        $this->service()->verify($payment, $admin);

        $this->actingAs($admin)->post($this->url($payment, '/tolak'), ['reason' => 'Terlambat.'])
            ->assertSessionHasErrors('status');

        $this->assertSame(PaymentStatus::Verified, $payment->fresh()->status);
    }

    public function test_index_defaults_to_submitted_oldest_first_and_search_by_reference(): void
    {
        $newer = Payment::factory()->create(['created_at' => now()->subHour()]);
        $older = Payment::factory()->create(['created_at' => now()->subDays(2)]);
        Payment::factory()->verified()->create();
        $consultation = Consultation::factory()->awaitingPayment()->create();
        $forConsultation = Payment::factory()->forConsultation($consultation)->create();

        $this->actingAs($this->admin())->get(self::INDEX)
            ->assertOk()
            ->assertSee('Verifikasi bukti transfer DP dan pelunasan.')
            ->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [$newer->id, $older->id, $forConsultation->id]
                && $items->total() === 3)
            ->assertViewHas('counts', fn ($counts) => $counts['submitted'] === 3 && $counts['verified'] === 1 && $counts['all'] === 4);

        $this->get(self::INDEX.'?status=all&search='.$forConsultation->reference())
            ->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [$forConsultation->id]);
        $this->get(self::INDEX.'?type=booking')
            ->assertViewHas('items', fn ($items) => $items->total() === 2);
        $this->get(self::INDEX.'?search='.$newer->client->name)
            ->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [$newer->id]);
        $this->get(self::INDEX.'?status=all&search='.$older->reference())
            ->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [$older->id]);
    }

    public function test_invalid_filter_redirects_without_query(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(self::INDEX.'?status=xyz')->assertRedirect(route('payment.admin.payments.index'));
        $this->actingAs($admin)->get(self::INDEX.'?type=xyz')->assertRedirect(route('payment.admin.payments.index'));
    }

    public function test_index_has_no_n_plus_one(): void
    {
        Payment::factory()->count(3)->create();
        $admin = $this->admin();
        Model::preventLazyLoading();

        try {
            $this->actingAs($admin)->get(self::INDEX)->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_show_displays_expected_amount_and_proof_preview(): void
    {
        $booking = Booking::factory()->awaitingDownPayment(17_500_001)->create();
        $payment = Payment::factory()->forBooking($booking)->create();

        $this->actingAs($this->admin())->get($this->url($payment))
            ->assertOk()
            ->assertSee('Nominal seharusnya')
            ->assertSee('Rp 8.750.000')
            ->assertSee('Rp 17.500.001')
            ->assertSee('Bank BCA')
            ->assertSee('<img src="'.route('payment.proofs.show', $payment->id).'"', false)
            ->assertSee('Verifikasi pembayaran Rp 8.750.000? Dana akan dicatat siap disalurkan ke arsitek.')
            ->assertSee('Tolak');
    }

    public function test_show_settlement_confirm_text_and_processed_state(): void
    {
        $booking = Booking::factory()->awaitingSettlement(17_500_001)->create();
        $payment = Payment::factory()->forBooking($booking)->settlement()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->get($this->url($payment))
            ->assertSee('Verifikasi pelunasan Rp 8.750.001? Dana ditahan sampai klien mengonfirmasi pekerjaan selesai.');

        $this->service()->verify($payment, $admin);

        $this->get($this->url($payment))->assertOk()->assertDontSee('data-modal-open', false)->assertSee('Penyaluran dana: Ditahan.');
    }

    public function test_guest_redirected_and_non_admin_403(): void
    {
        $payment = Payment::factory()->create();

        $this->get(self::INDEX)->assertRedirect('/login');
        $this->post($this->url($payment, '/verifikasi'))->assertRedirect('/login');
        $this->actingAs($payment->client)->get(self::INDEX)->assertForbidden();
        $this->actingAs($payment->client)->post($this->url($payment, '/verifikasi'))->assertForbidden();
        $this->actingAs($payment->architectProfile->user)->get($this->url($payment))->assertForbidden();
        $this->actingAs($payment->architectProfile->user)->post($this->url($payment, '/tolak'), ['reason' => 'x'])->assertForbidden();
        $this->assertSame(PaymentStatus::Submitted, $payment->fresh()->status);
    }

    public function test_unknown_payment_404(): void
    {
        $this->actingAs($this->admin())->get(self::INDEX.'/999999')->assertNotFound();
    }

    public function test_sidebar_links_payment_menus(): void
    {
        $this->actingAs($this->admin())->get(self::INDEX)
            ->assertOk()
            ->assertSee('href="'.route('payment.admin.payments.index').'" class="admin-nav__link is-active" aria-current="page"', false)
            ->assertSee('href="'.route('payment.admin.payouts.index').'"', false)
            ->assertSee('Segera hadir');
    }
}
