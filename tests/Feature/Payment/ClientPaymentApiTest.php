<?php

namespace Tests\Feature\Payment;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Booking\Models\Booking;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Payment\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientPaymentApiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/payment';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function tokenFor(User $user): string
    {
        return app(AuthService::class)->issueApiToken($user);
    }

    private function asUser(User $user): static
    {
        return $this->withToken($this->tokenFor($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'sender_bank' => 'Bank BCA',
            'sender_account_name' => 'Budi Santoso',
            'transferred_on' => now()->toDateString(),
            'proof' => UploadedFile::fake()->create('bukti.jpg', 10, 'image/jpeg'),
        ];
    }

    public function test_bills_and_history(): void
    {
        $client = User::factory()->client()->create();
        $booking = Booking::factory()->forClient($client)->awaitingDownPayment(17_500_001)->create();
        $payment = Payment::factory()->forBooking(Booking::factory()->forClient($client)->awaitingDownPayment()->create())->rejected()->create();

        $this->asUser($client)->getJson(self::BASE.'/bills')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.type', 'booking')
            ->assertJsonPath('data.0.id', $booking->id)
            ->assertJsonPath('data.0.reference', $booking->code())
            ->assertJsonPath('data.0.stage', 'down_payment')
            ->assertJsonPath('data.0.stage_label', 'DP 50%')
            ->assertJsonPath('data.0.total', 17_500_001)
            ->assertJsonPath('data.0.amount_due', 8_750_000)
            ->assertJsonPath('data.0.amount_due_label', 'Rp 8.750.000')
            ->assertJsonPath('data.0.on_hold', false);

        $this->asUser($client)->getJson(self::BASE.'/payments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $payment->id)
            ->assertJsonPath('data.0.status', 'rejected')
            ->assertJsonPath('data.0.status_label', 'Ditolak')
            ->assertJsonPath('data.0.stage_label', 'DP 50%')
            ->assertJsonPath('data.0.rejection_reason', $payment->rejection_reason)
            ->assertJsonPath('data.0.type', 'booking')
            ->assertJsonPath('data.0.proof_url', url(self::BASE.'/payments/'.$payment->id.'/proof'));
    }

    public function test_submit_201_multipart(): void
    {
        $booking = Booking::factory()->awaitingDownPayment(17_500_001)->create();

        $this->asUser($booking->client)
            ->post(self::BASE.'/bookings/'.$booking->id.'/payments', $this->payload(), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('message', 'Bukti pembayaran terkirim dan menunggu verifikasi admin.')
            ->assertJsonPath('data.amount', 8_750_000)
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.reference', $booking->code());

        $this->assertSame(1, Payment::query()->count());
    }

    public function test_submit_consultation_201(): void
    {
        $consultation = Consultation::factory()->awaitingPayment()->create(['price' => 250_000]);

        $this->asUser($consultation->client)
            ->post(self::BASE.'/consultations/'.$consultation->id.'/payments', $this->payload(), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.amount', 125_000)
            ->assertJsonPath('data.type', 'consultation');
    }

    public function test_submit_422_when_pending_exists(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        Payment::factory()->forBooking($booking)->create();

        $this->asUser($booking->client)
            ->post(self::BASE.'/bookings/'.$booking->id.'/payments', $this->payload(), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertSame(1, Payment::query()->count());
    }

    public function test_submit_422_for_invalid_proof(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $payload = array_merge($this->payload(), ['proof' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')]);

        $this->asUser($booking->client)
            ->post(self::BASE.'/bookings/'.$booking->id.'/payments', $payload, ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.proof.0', 'Format bukti harus JPG atau PNG.');
    }

    public function test_submit_403_for_other_client(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $other = User::factory()->client()->create();

        $this->asUser($other)
            ->post(self::BASE.'/bookings/'.$booking->id.'/payments', $this->payload(), ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_proof_endpoint_owner_ok_architect_403(): void
    {
        $payment = Payment::factory()->create();
        $payment->forceFill(['proof_path' => 'payment-proofs/abc123.jpg'])->save();
        Storage::disk('local')->put('payment-proofs/abc123.jpg', 'isi');

        $this->asUser($payment->client)->get(self::BASE.'/payments/'.$payment->id.'/proof')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->asUser($payment->architectProfile->user)->getJson(self::BASE.'/payments/'.$payment->id.'/proof')->assertForbidden();
        $this->asUser(User::factory()->client()->create())->getJson(self::BASE.'/payments/'.$payment->id.'/proof')->assertForbidden();
    }

    public function test_401_without_token(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();

        $this->getJson(self::BASE.'/bills')->assertUnauthorized();
        $this->getJson(self::BASE.'/payments')->assertUnauthorized();
        $this->postJson(self::BASE.'/bookings/'.$booking->id.'/payments', [])->assertUnauthorized();
        $this->getJson(self::BASE.'/payments/1/proof')->assertUnauthorized();
    }

    public function test_403_for_architect_on_submit(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();

        $this->asUser($booking->architectProfile->user)
            ->postJson(self::BASE.'/bookings/'.$booking->id.'/payments', [])
            ->assertForbidden();
        $this->asUser($booking->architectProfile->user)->getJson(self::BASE.'/bills')->assertForbidden();
    }
}
