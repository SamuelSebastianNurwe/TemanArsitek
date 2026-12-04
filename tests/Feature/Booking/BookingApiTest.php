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

    public function test_401_without_token(): void
    {
        $this->getJson(self::BASE)->assertUnauthorized();
        $this->postJson(self::BASE, [])->assertUnauthorized();
    }

    public function test_403_for_architect_on_store(): void
    {
        $this->asUser(User::factory()->architect()->create())->postJson(self::BASE, [])->assertForbidden();
    }
}
