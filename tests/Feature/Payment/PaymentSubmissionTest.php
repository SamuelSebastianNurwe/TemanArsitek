<?php

namespace Tests\Feature\Payment;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Payment\Enums\PaymentStage;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Events\PaymentSubmitted;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Services\PayableResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class PaymentSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payload(array $override = []): array
    {
        return array_merge([
            'sender_bank' => 'Bank BCA',
            'sender_account_name' => 'Budi Santoso',
            'transferred_on' => now()->toDateString(),
            'proof' => UploadedFile::fake()->create('bukti.jpg', 10, 'image/jpeg'),
        ], $override);
    }

    private function bookingUrl(Booking $booking): string
    {
        return '/pembayaran/pesanan/'.$booking->id;
    }

    private function consultationUrl(Consultation $consultation): string
    {
        return '/pembayaran/konsultasi/'.$consultation->id;
    }

    public function test_client_submits_down_payment_for_booking(): void
    {
        Event::fake([PaymentSubmitted::class]);
        $booking = Booking::factory()->awaitingDownPayment(17_500_001)->create();

        $this->actingAs($booking->client)
            ->post($this->bookingUrl($booking), $this->payload())
            ->assertRedirect(route('booking.show', $booking->id))
            ->assertSessionHas('status', 'Bukti pembayaran terkirim dan menunggu verifikasi admin.');

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(8_750_000, $payment->amount);
        $this->assertSame(PaymentStage::DownPayment, $payment->stage);
        $this->assertSame(PaymentStatus::Submitted, $payment->status);
        $this->assertSame($booking->id, $payment->booking_id);
        $this->assertSame($booking->client_id, $payment->client_id);
        $this->assertSame($booking->architect_id, $payment->architect_id);
        $this->assertSame('Bank BCA', $payment->sender_bank);
        $this->assertSame('bukti.jpg', $payment->proof_original_name);
        Storage::disk('local')->assertExists($payment->proof_path);
        Storage::disk('public')->assertMissing($payment->proof_path);
        Event::assertDispatchedTimes(PaymentSubmitted::class, 1);
    }

    public function test_amount_field_from_client_is_ignored(): void
    {
        $booking = Booking::factory()->awaitingDownPayment(18_000_000)->create();

        $this->actingAs($booking->client)
            ->post($this->bookingUrl($booking), $this->payload(['amount' => 1]))
            ->assertRedirect();

        $this->assertSame(9_000_000, Payment::query()->firstOrFail()->amount);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidInputs(): array
    {
        return [
            'tanpa bukti' => [['proof' => null], 'proof', 'Unggah bukti transfer.'],
            'pdf' => [['proof' => 'pdf'], 'proof', 'Format bukti harus JPG atau PNG.'],
            'gif' => [['proof' => 'gif'], 'proof', 'Format bukti harus JPG atau PNG.'],
            'terlalu besar' => [['proof' => 'big'], 'proof', 'Ukuran bukti maksimal 5 MB.'],
            'tanggal besok' => [['transferred_on' => 'tomorrow'], 'transferred_on', 'Tanggal transfer tidak boleh di masa depan.'],
            'bank kosong' => [['sender_bank' => ''], 'sender_bank', 'Nama bank pengirim wajib diisi.'],
            'nama kosong' => [['sender_account_name' => ''], 'sender_account_name', 'Nama pemilik rekening wajib diisi.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidInputs')]
    public function test_validation_errors(array $override, string $field, string $message): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $override = array_map(fn ($value) => match ($value) {
            'pdf' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
            'gif' => UploadedFile::fake()->create('bukti.gif', 10, 'image/gif'),
            'big' => UploadedFile::fake()->create('besar.jpg', 5121, 'image/jpeg'),
            'tomorrow' => now()->addDay()->toDateString(),
            default => $value,
        }, $override);
        $payload = $this->payload($override);
        if ($payload['proof'] === null) {
            unset($payload['proof']);
        }

        $this->actingAs($booking->client)
            ->from($this->bookingUrl($booking))
            ->post($this->bookingUrl($booking), $payload)
            ->assertRedirect($this->bookingUrl($booking))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_second_submission_while_pending_rejected(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $this->actingAs($booking->client)->post($this->bookingUrl($booking), $this->payload())->assertRedirect();

        Event::fake([PaymentSubmitted::class]);
        $this->actingAs($booking->client)
            ->from($this->bookingUrl($booking))
            ->post($this->bookingUrl($booking), $this->payload())
            ->assertSessionHasErrors(['status' => 'Bukti pembayaran sebelumnya masih diverifikasi admin.']);

        $this->assertSame(1, Payment::query()->count());
        $this->assertCount(1, Storage::disk('local')->allFiles('payment-proofs'));
        Event::assertNotDispatched(PaymentSubmitted::class);
    }

    public function test_resubmission_after_rejection_creates_new_row(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        Payment::factory()->forBooking($booking)->rejected()->create();

        $this->actingAs($booking->client)
            ->post($this->bookingUrl($booking), $this->payload())
            ->assertRedirect(route('booking.show', $booking->id));

        $this->assertSame(2, Payment::query()->count());
        $this->assertSame(1, Payment::query()->withStatus(PaymentStatus::Submitted)->count());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unpayableStatuses(): array
    {
        return [
            'pending' => ['pending'],
            'offered' => ['offered'],
            'in_progress' => ['inProgress'],
            'completed' => ['completed'],
        ];
    }

    #[DataProvider('unpayableStatuses')]
    public function test_cannot_pay_pending_offered_in_progress_or_completed_booking(string $state): void
    {
        $factory = $state === 'pending' ? Booking::factory() : Booking::factory()->{$state}();
        $booking = $factory->create();

        $this->actingAs($booking->client)
            ->from($this->bookingUrl($booking))
            ->post($this->bookingUrl($booking), $this->payload())
            ->assertSessionHasErrors(['status' => 'Tidak ada tagihan yang perlu dibayar untuk transaksi ini.']);

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_cannot_pay_disputed_booking(): void
    {
        $booking = Booking::factory()->disputed(BookingStatus::AwaitingSettlement)->create();

        $this->actingAs($booking->client)
            ->from($this->bookingUrl($booking))
            ->post($this->bookingUrl($booking), $this->payload())
            ->assertSessionHasErrors(['status' => 'Pesanan sedang dalam sengketa. Pembayaran ditunda sampai admin memutuskan.']);

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_disputed_booking_form_explains_hold_without_form(): void
    {
        $booking = Booking::factory()->disputed(BookingStatus::AwaitingSettlement)->create();

        $this->actingAs($booking->client)->get($this->bookingUrl($booking))
            ->assertOk()
            ->assertSee('Pesanan sedang dalam sengketa. Pembayaran ditunda sampai admin memutuskan.')
            ->assertDontSee('name="proof"', false);
    }

    public function test_settlement_amount_for_awaiting_settlement(): void
    {
        $booking = Booking::factory()->awaitingSettlement(17_500_001)->create();

        $this->actingAs($booking->client)->post($this->bookingUrl($booking), $this->payload())->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(8_750_001, $payment->amount);
        $this->assertSame(PaymentStage::Settlement, $payment->stage);
    }

    public function test_form_shows_bill_card_with_amount_accounts_and_history(): void
    {
        $booking = Booking::factory()->awaitingDownPayment(17_500_001)->create();
        Payment::factory()->forBooking($booking)->rejected('Nominal pada bukti tidak sesuai.')->create();

        $this->actingAs($booking->client)->get($this->bookingUrl($booking))
            ->assertOk()
            ->assertSee('Bayar DP 50%')
            ->assertSee($booking->code())
            ->assertSee('Rp 8.750.000')
            ->assertSee('Bank BCA')
            ->assertSee('Transfer tepat Rp 8.750.000 dan tulis '.$booking->code().' di berita transfer.')
            ->assertSee('Ditolak')
            ->assertSee('Nominal pada bukti tidak sesuai.')
            ->assertSee('name="proof"', false);
    }

    public function test_consultation_down_payment_and_settlement(): void
    {
        $awaiting = Consultation::factory()->awaitingPayment()->create(['price' => 250_000]);

        $this->actingAs($awaiting->client)->post($this->consultationUrl($awaiting), $this->payload())
            ->assertRedirect(route('consultation.show', $awaiting->id));

        $dp = Payment::query()->firstOrFail();
        $this->assertSame(125_000, $dp->amount);
        $this->assertSame($awaiting->id, $dp->consultation_id);
        $this->assertNull($dp->booking_id);

        $completed = Consultation::factory()->completed()->create(['price' => 250_000]);
        Payment::factory()->forConsultation($completed)->verified()->create();

        $this->actingAs($completed->client)->post($this->consultationUrl($completed), $this->payload())->assertRedirect();

        $settlement = Payment::query()->forSource(\App\Modules\Payment\Enums\PayableType::Consultation, $completed->id)->stage(PaymentStage::Settlement)->firstOrFail();
        $this->assertSame(125_000, $settlement->amount);
    }

    public function test_other_client_403_and_architect_admin_403_on_form(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $other = User::factory()->client()->create();
        $architect = $booking->architectProfile->user;
        $admin = User::factory()->admin()->create();

        foreach ([$other, $architect, $admin] as $user) {
            $this->actingAs($user)->get($this->bookingUrl($booking))->assertForbidden();
            $this->actingAs($user)->post($this->bookingUrl($booking), $this->payload())->assertForbidden();
        }

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_unknown_or_quick_source_404(): void
    {
        $client = User::factory()->client()->create();
        $quick = Consultation::factory()->quick()->create();

        $this->actingAs($client)->get('/pembayaran/pesanan/999999')->assertNotFound();
        $this->actingAs($quick->client)->get($this->consultationUrl($quick))->assertNotFound();
        $this->actingAs($client)->get('/pembayaran/pesanan/99999999999999999999')->assertNotFound();
    }

    public function test_guest_redirected(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();

        $this->get($this->bookingUrl($booking))->assertRedirect(route('login'));
        $this->post($this->bookingUrl($booking), $this->payload())->assertRedirect(route('login'));
        $this->get('/pembayaran')->assertRedirect(route('login'));
    }

    public function test_payments_page_lists_bills_and_history(): void
    {
        $client = User::factory()->client()->create();
        $due = Booking::factory()->forClient($client)->awaitingDownPayment(17_500_001)->create();
        $waiting = Booking::factory()->forClient($client)->awaitingSettlement(10_000_000)->create();
        Payment::factory()->forBooking($waiting)->settlement()->create();
        $consultation = Consultation::factory()->forClient($client)->awaitingPayment()->create(['price' => 300_000]);
        $history = Booking::factory()->forClient($client)->awaitingDownPayment()->create();
        Payment::factory()->forBooking($history)->rejected('Bukti buram.')->create();
        Booking::factory()->awaitingDownPayment()->create();

        $this->actingAs($client)->get('/pembayaran')
            ->assertOk()
            ->assertSee('Pembayaran')
            ->assertSee('Tagihan yang perlu dibayar dan riwayat transaksi Anda.')
            ->assertSee($due->code())
            ->assertSee('Rp 8.750.000')
            ->assertSee(route('payment.bookings.create', $due->id))
            ->assertSee($consultation->topic)
            ->assertSee('Rp 150.000')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Bukti buram.');
    }

    public function test_payments_page_empty_state(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get('/pembayaran')->assertOk()->assertSee('Belum ada tagihan atau transaksi.');
    }

    public function test_payments_page_has_no_n_plus_one(): void
    {
        $client = User::factory()->client()->create();
        foreach (range(1, 3) as $ignored) {
            Booking::factory()->forClient($client)->awaitingDownPayment()->create();
            Consultation::factory()->forClient($client)->awaitingPayment()->create();
            Payment::factory()->forBooking(Booking::factory()->forClient($client)->awaitingDownPayment()->create())->create();
        }

        Model::preventLazyLoading();

        try {
            $this->actingAs($client)->get('/pembayaran')->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_payments_page_forbidden_for_architect_and_admin(): void
    {
        $this->actingAs(User::factory()->architect()->create())->get('/pembayaran')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/pembayaran')->assertForbidden();
    }

    public function test_booking_show_has_payment_summary_and_pay_button(): void
    {
        $booking = Booking::factory()->awaitingDownPayment(17_500_001)->create();

        $this->actingAs($booking->client)->get(route('booking.show', $booking->id))
            ->assertOk()
            ->assertSee('Total kesepakatan')
            ->assertSee('Rp 17.500.001')
            ->assertSee('Rp 8.750.000')
            ->assertSee('Rp 8.750.001')
            ->assertSee('Belum jatuh tempo')
            ->assertSee('Bayar DP')
            ->assertSee(route('payment.bookings.create', $booking->id));

        $this->actingAs($booking->architectProfile->user)->get(route('booking.show', $booking->id))
            ->assertOk()
            ->assertSee('Total kesepakatan')
            ->assertDontSee('Bayar DP');
    }

    public function test_booking_show_before_offer_accepted_has_no_payment_summary_amounts(): void
    {
        $booking = Booking::factory()->offered(10_000_000)->create();

        $this->actingAs($booking->client)->get(route('booking.show', $booking->id))
            ->assertOk()
            ->assertSee('Pembayaran tersedia setelah penawaran disetujui.')
            ->assertDontSee('Bayar DP');
    }

    public function test_booking_show_offered_panel_shows_down_payment_amount_for_client(): void
    {
        $booking = Booking::factory()->offered(17_500_001)->create();

        $this->actingAs($booking->client)->get(route('booking.show', $booking->id))
            ->assertOk()
            ->assertSee('DP 50%')
            ->assertSee('Rp 8.750.000');
    }

    public function test_booking_show_awaiting_settlement_note_for_client(): void
    {
        $booking = Booking::factory()->awaitingSettlement()->create();

        $this->actingAs($booking->client)->get(route('booking.show', $booking->id))
            ->assertOk()
            ->assertSee('Dana pelunasan ditahan admin sampai Anda mengonfirmasi pekerjaan selesai.');
    }

    public function test_consultation_chat_shows_pay_button(): void
    {
        $awaiting = Consultation::factory()->awaitingPayment()->create();
        $payUrl = route('payment.consultations.create', $awaiting->id);

        $this->actingAs($awaiting->client)->get(route('consultation.show', $awaiting->id))
            ->assertOk()
            ->assertSee('Bayar DP')
            ->assertSee($payUrl);

        $architect = $awaiting->architectProfile->user;
        $this->actingAs($architect)->get(route('consultation.show', $awaiting->id))
            ->assertOk()
            ->assertDontSee($payUrl);

        $completed = Consultation::factory()->completed()->create();
        Payment::factory()->forConsultation($completed)->verified()->create();
        $this->actingAs($completed->client)->get(route('consultation.show', $completed->id))
            ->assertOk()
            ->assertSee('Bayar pelunasan')
            ->assertSee(route('payment.consultations.create', $completed->id));

        $active = Consultation::factory()->active()->create();
        $this->actingAs($active->client)->get(route('consultation.show', $active->id))
            ->assertOk()
            ->assertDontSee('Bayar DP')
            ->assertDontSee('Bayar pelunasan');
    }

    public function test_failure_inside_transaction_removes_stored_proof(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $real = app(PayableResolver::class);
        $calls = 0;
        $resolver = Mockery::mock(PayableResolver::class);
        $resolver->shouldReceive('forSource')->andReturnUsing(function (...$args) use ($real, &$calls) {
            if (++$calls > 1) {
                throw new RuntimeException('gagal dalam transaksi');
            }

            return $real->forSource(...$args);
        });
        $this->app->instance(PayableResolver::class, $resolver);
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($booking->client)->post($this->bookingUrl($booking), $this->payload());
            $this->fail('Pengecualian seharusnya terlempar.');
        } catch (RuntimeException) {
            $this->assertSame([], Storage::disk('local')->allFiles());
            $this->assertSame(0, Payment::query()->count());
        }
    }

    public function test_throwing_listener_after_commit_keeps_proof(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        Event::listen(PaymentSubmitted::class, fn () => throw new RuntimeException('listener gagal'));
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($booking->client)->post($this->bookingUrl($booking), $this->payload());
            $this->fail('Pengecualian seharusnya terlempar.');
        } catch (RuntimeException) {
            $payment = Payment::query()->firstOrFail();
            Storage::disk('local')->assertExists($payment->proof_path);
        }
    }

    public function test_public_layout_shows_payment_link(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get('/pembayaran')->assertOk()->assertSee('href="'.route('payment.client.index').'"', false);
    }
}
