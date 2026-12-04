<?php

namespace Tests\Feature\Booking;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Booking\Models\Booking;
use App\Modules\Payment\Models\Payment;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function tokenFor(User $user): string
    {
        return app(AuthService::class)->issueApiToken($user);
    }

    private function currentStepLabel(string $html): ?string
    {
        preg_match('~aria-current="step".*?step__title">\s*([^<]+?)\s*<~s', $html, $matches);

        return $matches[1] ?? null;
    }

    public function test_summary_shows_status_dp_progress_and_settlement(): void
    {
        $booking = Booking::factory()->inProgress()->create();
        Payment::factory()->forBooking($booking)->verified()->create();
        ProjectProgress::factory()->create(['booking_id' => $booking->id, 'percent' => 60]);

        $this->actingAs($booking->client)->get(route('booking.show', $booking))
            ->assertOk()
            ->assertSee('Tahapan pesanan')
            ->assertSee('DP 50%')
            ->assertSee('Terverifikasi')
            ->assertSee('60%')
            ->assertSee('Pelunasan 50%')
            ->assertSee('Belum jatuh tempo');
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function stepProvider(): array
    {
        return [
            'pending' => ['pending', 'Diajukan'],
            'offered' => ['offered', 'Penawaran'],
            'awaiting_down_payment' => ['awaitingDownPayment', 'DP'],
            'in_progress' => ['inProgress', 'Dikerjakan'],
            'awaiting_settlement' => ['awaitingSettlement', 'Pelunasan'],
            'awaiting_confirmation' => ['awaitingConfirmation', 'Konfirmasi selesai'],
            'completed' => ['completed', 'Selesai'],
        ];
    }

    #[DataProvider('stepProvider')]
    public function test_stepper_marks_current_step(string $state, string $label): void
    {
        $factory = Booking::factory();
        $booking = ($state === 'pending' ? $factory : $factory->{$state}())->create();

        $html = $this->actingAs($booking->client)->get(route('booking.show', $booking))
            ->assertOk()
            ->assertSee('aria-label="Tahapan pesanan"', false)
            ->getContent();

        $this->assertSame($label, $this->currentStepLabel($html));
        $this->assertSame(1, substr_count($html, 'aria-current="step"'));
    }

    public function test_disputed_marks_step_before_dispute(): void
    {
        $booking = Booking::factory()->disputed()->create();

        $html = $this->actingAs($booking->client)->get(route('booking.show', $booking))->assertOk()->getContent();

        $this->assertSame('Dikerjakan', $this->currentStepLabel($html));
        $this->assertStringContainsString('Sengketa', $html);
    }

    public function test_rejected_and_cancelled_show_reason_instead_of_stepper(): void
    {
        $rejected = Booking::factory()->rejected('Jadwal penuh sampai akhir tahun.')->create();
        $cancelled = Booking::factory()->cancelled()->create();

        $this->actingAs($rejected->client)->get(route('booking.show', $rejected))
            ->assertOk()
            ->assertDontSee('Tahapan pesanan')
            ->assertSee('Jadwal penuh sampai akhir tahun.');

        $this->actingAs($cancelled->client)->get(route('booking.show', $cancelled))
            ->assertOk()
            ->assertDontSee('Tahapan pesanan')
            ->assertSee('Rencana pembangunan ditunda.');
    }

    public function test_admin_sees_proof_link_architect_does_not(): void
    {
        $booking = Booking::factory()->inProgress()->create();
        $payment = Payment::factory()->forBooking($booking)->verified()->create();
        $proofUrl = route('payment.proofs.show', $payment->id);

        $this->actingAs(User::factory()->admin()->create())->get(route('booking.show', $booking))
            ->assertOk()->assertSee($proofUrl, false);

        $this->actingAs($booking->architectProfile->user)->get(route('booking.show', $booking))
            ->assertOk()->assertDontSee($proofUrl, false);
    }

    public function test_completed_client_sees_review_link(): void
    {
        $completed = Booking::factory()->completed()->create();
        $inProgress = Booking::factory()->inProgress()->create();
        $reviewUrl = route('engagement.reviews.edit', $completed->architect_id);

        $this->actingAs($completed->client)->get(route('booking.show', $completed))
            ->assertOk()->assertSee('Beri ulasan')->assertSee($reviewUrl, false);

        $this->actingAs($completed->architectProfile->user)->get(route('booking.show', $completed))
            ->assertOk()->assertDontSee('Beri ulasan');

        $this->actingAs($inProgress->client)->get(route('booking.show', $inProgress))
            ->assertOk()->assertDontSee('Beri ulasan');
    }

    public function test_api_show_includes_bill_payments_and_progress(): void
    {
        $booking = Booking::factory()->inProgress(18_000_000)->create();
        Payment::factory()->forBooking($booking)->verified()->create();
        ProjectProgress::factory()->create(['booking_id' => $booking->id, 'percent' => 40, 'title' => 'Denah awal']);
        $url = '/api/v1/booking/bookings/'.$booking->id;

        $this->withToken($this->tokenFor($booking->client))->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.code', $booking->code())
            ->assertJsonPath('data.bill.total', 18_000_000)
            ->assertJsonPath('data.bill.amount_due', null)
            ->assertJsonPath('data.payments.0.stage', 'down_payment')
            ->assertJsonPath('data.payments.0.status', 'verified')
            ->assertJsonPath('data.progress.latest_percent', 40)
            ->assertJsonPath('data.progress.updates.0.title', 'Denah awal')
            ->assertJsonStructure(['data' => ['payments' => [['proof_url']]]]);

        $this->withToken($this->tokenFor($booking->architectProfile->user))->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.payments.0.stage', 'down_payment')
            ->assertJsonMissingPath('data.payments.0.proof_url');
    }

    public function test_api_show_bill_amount_due_for_awaiting_down_payment(): void
    {
        $booking = Booking::factory()->awaitingDownPayment(18_000_000)->create();

        $this->withToken($this->tokenFor($booking->client))->getJson('/api/v1/booking/bookings/'.$booking->id)
            ->assertOk()
            ->assertJsonPath('data.bill.amount_due', 9_000_000)
            ->assertJsonPath('data.progress.latest_percent', 0)
            ->assertJsonPath('data.progress.updates', []);
    }

    public function test_api_show_guest_401_and_outsider_403(): void
    {
        $booking = Booking::factory()->inProgress()->create();
        $url = '/api/v1/booking/bookings/'.$booking->id;

        $this->getJson($url)->assertUnauthorized();
        $this->withToken($this->tokenFor(User::factory()->client()->create()))->getJson($url)->assertForbidden();
    }

    public function test_show_has_no_n_plus_one(): void
    {
        $booking = Booking::factory()->inProgress()->create(['design_id' => null]);
        Payment::factory()->forBooking($booking)->verified()->create();
        ProjectProgress::factory()->count(2)->create(['booking_id' => $booking->id, 'percent' => 30]);
        $viewers = [
            $booking->client,
            $booking->architectProfile->user,
            User::factory()->admin()->create(),
        ];

        Model::preventLazyLoading();

        try {
            foreach ($viewers as $viewer) {
                $this->actingAs($viewer)->get(route('booking.show', $booking))->assertOk();
                $this->withToken($this->tokenFor($viewer))->getJson('/api/v1/booking/bookings/'.$booking->id)->assertOk();
            }
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
