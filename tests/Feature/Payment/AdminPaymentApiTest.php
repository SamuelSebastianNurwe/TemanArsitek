<?php

namespace Tests\Feature\Payment;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Booking\Models\Booking;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Payout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPaymentApiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/payment/admin/payments';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function tokenFor(User $user): string
    {
        return app(AuthService::class)->issueApiToken($user);
    }

    private function asAdmin(): static
    {
        return $this->withToken($this->tokenFor(User::factory()->admin()->create()));
    }

    public function test_index_show_verify_reject(): void
    {
        $booking = Booking::factory()->awaitingDownPayment(17_500_001)->create();
        $first = Payment::factory()->forBooking($booking)->create();
        $second = Payment::factory()->create();
        $admin = $this->asAdmin();

        $admin->getJson(self::BASE)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.0.client.id', $first->client_id)
            ->assertJsonPath('data.0.architect.name', $first->architectProfile->user->name);

        $admin->getJson(self::BASE.'/'.$first->id)
            ->assertOk()
            ->assertJsonPath('data.reference', $first->reference())
            ->assertJsonPath('data.amount', 8_750_000)
            ->assertJsonPath('data.payable.total', 17_500_001)
            ->assertJsonPath('data.payable.stage', 'down_payment')
            ->assertJsonStructure(['data' => ['proof_url', 'client', 'architect', 'payable']]);

        $admin->postJson(self::BASE.'/'.$first->id.'/verify')
            ->assertOk()
            ->assertJsonPath('message', 'Pembayaran terverifikasi.')
            ->assertJsonPath('data.status', 'verified')
            ->assertJsonPath('data.payout.status', 'pending');
        $this->assertSame(1, Payout::query()->count());

        $admin->postJson(self::BASE.'/'.$second->id.'/reject', ['reason' => 'Bukti buram.'])
            ->assertOk()
            ->assertJsonPath('message', 'Pembayaran ditolak.')
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Bukti buram.');
        $this->assertSame(PaymentStatus::Rejected, $second->fresh()->status);

        $admin->getJson(self::BASE.'?status=verified')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_422_double_verify_reject_without_reason_and_bad_filter(): void
    {
        $payment = Payment::factory()->create();
        $admin = $this->asAdmin();

        $admin->postJson(self::BASE.'/'.$payment->id.'/reject', [])->assertStatus(422)->assertJsonValidationErrors('reason');
        $admin->postJson(self::BASE.'/'.$payment->id.'/verify')->assertOk();
        $admin->postJson(self::BASE.'/'.$payment->id.'/verify')->assertStatus(422)->assertJsonValidationErrors('status');
        $admin->postJson(self::BASE.'/'.$payment->id.'/reject', ['reason' => 'Terlambat.'])->assertStatus(422)->assertJsonValidationErrors('status');
        $admin->getJson(self::BASE.'?status=xyz')->assertStatus(422)->assertJsonValidationErrors('status');
        $admin->getJson(self::BASE.'/999999')->assertNotFound();
        $this->assertSame(1, Payout::query()->count());
    }

    public function test_401(): void
    {
        $payment = Payment::factory()->create();

        $this->getJson(self::BASE)->assertUnauthorized();
        $this->getJson(self::BASE.'/'.$payment->id)->assertUnauthorized();
        $this->postJson(self::BASE.'/'.$payment->id.'/verify')->assertUnauthorized();
        $this->postJson(self::BASE.'/'.$payment->id.'/reject', ['reason' => 'x'])->assertUnauthorized();
    }

    public function test_403_client_and_architect(): void
    {
        $payment = Payment::factory()->create();

        foreach ([$payment->client, $payment->architectProfile->user] as $user) {
            $actor = $this->withToken($this->tokenFor($user));
            $actor->getJson(self::BASE)->assertForbidden();
            $actor->getJson(self::BASE.'/'.$payment->id)->assertForbidden();
            $actor->postJson(self::BASE.'/'.$payment->id.'/verify')->assertForbidden();
            $actor->postJson(self::BASE.'/'.$payment->id.'/reject', ['reason' => 'x'])->assertForbidden();
        }
        $this->assertSame(PaymentStatus::Submitted, $payment->fresh()->status);
    }
}
