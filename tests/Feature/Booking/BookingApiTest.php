<?php

namespace Tests\Feature\Booking;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Booking\Models\Booking;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/booking/bookings';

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
    private function payload(ServicePackage $package): array
    {
        return [
            'service_id' => $package->id,
            'site_location' => 'Kota Bandung',
            'requirements' => 'Rumah dua lantai dengan empat kamar tidur.',
            'budget' => 150000000,
        ];
    }

    public function test_store_201(): void
    {
        $client = User::factory()->client()->create();
        $profile = ArchitectProfile::factory()->verified()->create();
        $package = ServicePackage::factory()->create(['architect_id' => $profile->id]);

        $this->asUser($client)->postJson(self::BASE, $this->payload($package))
            ->assertCreated()
            ->assertJsonPath('message', 'Pesanan terkirim.')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.package_name', $package->name)
            ->assertJsonPath('data.budget', 150000000)
            ->assertJsonPath('data.architect.id', $profile->id);

        $this->assertSame(1, Booking::query()->forClient($client)->count());
    }

    public function test_store_422_for_consultation_package(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $package = ServicePackage::factory()->consultation()->create(['architect_id' => $profile->id]);

        $this->asUser(User::factory()->client()->create())->postJson(self::BASE, $this->payload($package))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_id']);

        $this->asUser(User::factory()->client()->create())->postJson(self::BASE, ['service_id' => $package->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['site_location', 'requirements']);
    }

    public function test_index_lists_only_own(): void
    {
        $client = User::factory()->client()->create();
        $mine = Booking::factory()->forClient($client)->create();
        Booking::factory()->create();

        $this->asUser($client)->getJson(self::BASE)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.code', $mine->code());

        $this->asUser($client)->getJson(self::BASE.'?filter=xyz')->assertUnprocessable()->assertJsonValidationErrors(['filter']);
    }

    public function test_show_403_for_outsider(): void
    {
        $booking = Booking::factory()->create();

        $this->asUser($booking->client)->getJson(self::BASE.'/'.$booking->id)->assertOk()->assertJsonPath('data.id', $booking->id);
        $this->asUser(User::factory()->client()->create())->getJson(self::BASE.'/'.$booking->id)->assertForbidden();
    }

    public function test_architect_offer_and_reject(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $first = Booking::factory()->forArchitect($profile)->create();
        $second = Booking::factory()->forArchitect($profile)->create();

        $this->asUser($profile->user)->postJson(self::BASE.'/'.$first->id.'/accept', [
            'offer_amount' => 17500001,
            'offer_scope' => 'Denah dan gambar kerja.',
            'offer_duration_days' => 30,
        ])->assertOk()
            ->assertJsonPath('message', 'Penawaran terkirim.')
            ->assertJsonPath('data.status', 'offered')
            ->assertJsonPath('data.offer_amount', 17500001);

        $this->asUser($profile->user)->postJson(self::BASE.'/'.$second->id.'/reject', ['reason' => 'Jadwal penuh.'])
            ->assertOk()
            ->assertJsonPath('message', 'Pesanan ditolak.')
            ->assertJsonPath('data.status', 'rejected');

        $this->asUser($profile->user)->postJson(self::BASE.'/'.$first->id.'/accept', [
            'offer_amount' => 1, 'offer_scope' => 'x', 'offer_duration_days' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['status']);

        $this->asUser($profile->user)->getJson(self::BASE.'?filter=all')->assertOk()->assertJsonCount(2, 'data');
        $this->asUser($profile->user)->getJson(self::BASE.'?filter=open')->assertUnprocessable();
    }

    public function test_offer_422(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $booking = Booking::factory()->forArchitect($profile)->create();

        $this->asUser($profile->user)->postJson(self::BASE.'/'.$booking->id.'/accept', ['offer_duration_days' => 400])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['offer_amount', 'offer_scope', 'offer_duration_days']);
        $this->asUser($profile->user)->postJson(self::BASE.'/'.$booking->id.'/reject', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['reason']);
    }

    public function test_client_accept_decline_cancel(): void
    {
        $toAccept = Booking::factory()->offered()->create();
        $toDecline = Booking::factory()->offered()->create();
        $toCancel = Booking::factory()->create();

        $this->asUser($toAccept->client)->postJson(self::BASE.'/'.$toAccept->id.'/accept-offer')
            ->assertOk()->assertJsonPath('data.status', 'awaiting_down_payment');
        $this->asUser($toDecline->client)->postJson(self::BASE.'/'.$toDecline->id.'/decline-offer')
            ->assertOk()->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.cancellation_reason', 'Klien menolak penawaran.');
        $this->asUser($toCancel->client)->postJson(self::BASE.'/'.$toCancel->id.'/cancel', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['reason']);
        $this->asUser($toCancel->client)->postJson(self::BASE.'/'.$toCancel->id.'/cancel', ['reason' => 'Tidak jadi.'])
            ->assertOk()->assertJsonPath('message', 'Pesanan dibatalkan.');
        $this->asUser($toAccept->client)->postJson(self::BASE.'/'.$toAccept->id.'/accept-offer')
            ->assertUnprocessable()->assertJsonValidationErrors(['status']);
    }

    public function test_401_without_token(): void
    {
        $this->getJson(self::BASE)->assertUnauthorized();
        $this->postJson(self::BASE, [])->assertUnauthorized();
    }

    public function test_response_endpoints_401_without_token(): void
    {
        foreach (['accept', 'reject', 'accept-offer', 'decline-offer', 'cancel'] as $action) {
            $this->postJson(self::BASE.'/1/'.$action)->assertUnauthorized();
        }
    }

    public function test_403_wrong_role_and_owner(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $pending = Booking::factory()->forArchitect($profile)->create();
        $offered = Booking::factory()->offered()->create();
        $stranger = ArchitectProfile::factory()->verified()->create()->user;

        $this->asUser($pending->client)->postJson(self::BASE.'/'.$pending->id.'/accept', [])->assertForbidden();
        $this->asUser($stranger)->postJson(self::BASE.'/'.$pending->id.'/reject', ['reason' => 'x'])->assertForbidden();
        $this->asUser($profile->user)->postJson(self::BASE.'/'.$offered->id.'/accept-offer')->assertForbidden();
        $this->asUser(User::factory()->client()->create())->postJson(self::BASE.'/'.$offered->id.'/decline-offer')->assertForbidden();
        $this->asUser(User::factory()->client()->create())->postJson(self::BASE.'/'.$pending->id.'/cancel', ['reason' => 'x'])->assertForbidden();
    }

    public function test_403_for_architect_on_store(): void
    {
        $this->asUser(User::factory()->architect()->create())->postJson(self::BASE, [])->assertForbidden();
    }
}
