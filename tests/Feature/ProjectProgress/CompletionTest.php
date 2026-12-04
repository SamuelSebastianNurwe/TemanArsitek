<?php

namespace Tests\Feature\ProjectProgress;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Payment\Services\PayableResolver;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompletionTest extends TestCase
{
    use RefreshDatabase;

    private User $architect;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->architect = ArchitectProfile::factory()->verified()->create()->user;
        $this->client = User::factory()->client()->create();
    }

    private function booking(string $state = 'inProgress', int $percent = 100): Booking
    {
        $booking = Booking::factory()->{$state}(17_500_001)
            ->forArchitect($this->architect->architectProfile)
            ->forClient($this->client)
            ->create();

        if ($percent > 0) {
            ProjectProgress::factory()->create(['booking_id' => $booking->id, 'author_id' => $this->architect->id, 'percent' => $percent]);
        }

        return $booking;
    }

    private function url(Booking $booking): string
    {
        return '/pesanan/'.$booking->id.'/ajukan-selesai';
    }

    private function tokenFor(User $user): string
    {
        return app(AuthService::class)->issueApiToken($user);
    }

    public function test_request_completion_requires_100_percent(): void
    {
        $booking = $this->booking(percent: 40);

        $this->actingAs($this->architect)
            ->from('/pesanan/'.$booking->id)
            ->post($this->url($booking))
            ->assertSessionHasErrors(['percent' => 'Unggah pembaruan progres 100% sebelum mengajukan selesai.']);
        $this->assertSame(BookingStatus::InProgress, $booking->fresh()->status);

        ProjectProgress::factory()->create(['booking_id' => $booking->id, 'author_id' => $this->architect->id, 'percent' => 100]);

        $this->actingAs($this->architect)
            ->post($this->url($booking))
            ->assertRedirect(route('booking.show', $booking).'#progres')
            ->assertSessionHas('status', 'Pengajuan selesai terkirim ke klien.');

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::AwaitingSettlement, $fresh->status);
        $this->assertNotNull($fresh->completion_requested_at);
    }

    public function test_request_completion_after_revision_skips_second_payment(): void
    {
        $booking = $this->booking();
        $booking->forceFill(['settlement_paid_at' => now(), 'revision_note' => 'Perbaiki denah.'])->save();

        $this->actingAs($this->architect)->post($this->url($booking))->assertSessionHasNoErrors();

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::AwaitingConfirmation, $fresh->status);
        $this->assertNull($fresh->revision_note);
        $this->assertNull(app(PayableResolver::class)->forBooking($booking->id)->dueStage);
    }

    public function test_request_completion_twice_fails(): void
    {
        $booking = $this->booking();

        $this->actingAs($this->architect)->post($this->url($booking))->assertSessionHasNoErrors();
        $this->actingAs($this->architect)
            ->from('/pesanan/'.$booking->id)
            ->post($this->url($booking))
            ->assertSessionHasErrors(['status' => 'Proyek tidak sedang dikerjakan.']);
    }

    public function test_button_shown_only_at_100_percent(): void
    {
        $full = $this->booking();
        $this->actingAs($this->architect)->get(route('booking.show', $full))
            ->assertSee('Ajukan Selesai')
            ->assertSee('data-confirm', false);

        $partial = $this->booking(percent: 60);
        $this->actingAs($this->architect)->get(route('booking.show', $partial))->assertDontSee('Ajukan Selesai');
    }

    public function test_other_architect_and_client_get_403_and_guest_redirects(): void
    {
        $booking = $this->booking();
        $other = ArchitectProfile::factory()->verified()->create()->user;

        $this->actingAs($other)->post($this->url($booking))->assertForbidden();
        $this->actingAs($this->client)->post($this->url($booking))->assertForbidden();
        $this->assertSame(BookingStatus::InProgress, $booking->fresh()->status);

        auth()->logout();
        $this->post($this->url($booking))->assertRedirect('/login');
    }

    public function test_api_completion_401_403(): void
    {
        $booking = $this->booking();
        $url = '/api/v1/project-progress/bookings/'.$booking->id.'/completion';

        $this->postJson($url)->assertUnauthorized();
        $this->withToken($this->tokenFor($this->client))->postJson($url)->assertForbidden();
        $this->withToken($this->tokenFor(ArchitectProfile::factory()->verified()->create()->user))->postJson($url)->assertForbidden();

        $this->withToken($this->tokenFor($this->architect))->postJson($url)
            ->assertOk()
            ->assertJsonPath('data.status', 'awaiting_settlement');

        $this->withToken($this->tokenFor($this->architect))->postJson($url)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_api_completion_requires_100_percent(): void
    {
        $booking = $this->booking(percent: 10);

        $this->withToken($this->tokenFor($this->architect))
            ->postJson('/api/v1/project-progress/bookings/'.$booking->id.'/completion')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('percent');
    }
}
