<?php

namespace Tests\Feature\Booking;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Booking\Models\Booking;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class BookingRequestTest extends TestCase
{
    use RefreshDatabase;

    private const REQUIREMENTS = 'Rumah dua lantai dengan empat kamar tidur dan carport.';

    private function architect(): ArchitectProfile
    {
        return ArchitectProfile::factory()->verified()->create();
    }

    private function package(ArchitectProfile $profile, int $price = 3_500_000): ServicePackage
    {
        return ServicePackage::factory()->create(['architect_id' => $profile->id, 'price_min' => $price]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(ServicePackage $package, array $extra = []): array
    {
        return $extra + [
            'service_id' => $package->id,
            'site_location' => 'Kota Bandung, Antapani',
            'requirements' => self::REQUIREMENTS,
        ];
    }

    public function test_client_books_project_package_with_snapshot(): void
    {
        Event::fake([BookingCreated::class]);
        $client = User::factory()->client()->create();
        $profile = $this->architect();
        $package = $this->package($profile);

        $response = $this->actingAs($client)->post(route('booking.client.store', $profile->id), $this->payload($package, [
            'budget' => 'Rp 150.000.000',
            'land_area' => '120',
            'building_area' => '90',
        ]));

        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('booking.show', $booking))
            ->assertSessionHas('status', 'Pesanan terkirim. Arsitek akan menanggapi pesanan Anda.');
        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame($client->id, $booking->client_id);
        $this->assertSame($profile->id, $booking->architect_id);
        $this->assertSame($package->name, $booking->package_name);
        $this->assertSame('Mulai dari Rp 3.500.000', $booking->package_price_label);
        $this->assertSame(150_000_000, $booking->budget);
        $this->assertSame(120, $booking->land_area);
        $this->assertSame(90, $booking->building_area);
        Event::assertDispatchedTimes(BookingCreated::class, 1);
    }

    public function test_booking_with_design_copies_title(): void
    {
        $client = User::factory()->client()->create();
        $profile = $this->architect();
        $design = Design::factory()->create(['architect_id' => $profile->id]);

        $this->actingAs($client)->post(route('booking.client.store', $profile->id), $this->payload($this->package($profile), ['design_id' => $design->id]));

        $booking = Booking::query()->firstOrFail();
        $this->assertSame($design->id, $booking->design_id);
        $this->assertSame($design->title, $booking->design_title);
    }

    public function test_package_must_be_active_project_package_of_that_architect(): void
    {
        $client = User::factory()->client()->create();
        $profile = $this->architect();
        $cases = [
            ServicePackage::factory()->consultation()->create(['architect_id' => $profile->id]),
            ServicePackage::factory()->inactive()->create(['architect_id' => $profile->id]),
            $this->package($this->architect()),
        ];

        foreach ($cases as $package) {
            $this->actingAs($client)->post(route('booking.client.store', $profile->id), $this->payload($package))
                ->assertSessionHasErrors(['service_id' => 'Pilih paket proyek arsitek ini.']);
        }

        $this->assertSame(0, Booking::query()->count());
    }

    public function test_hidden_or_foreign_design_rejected(): void
    {
        $client = User::factory()->client()->create();
        $profile = $this->architect();
        $package = $this->package($profile);
        $hidden = Design::factory()->hidden()->create(['architect_id' => $profile->id]);
        $foreign = Design::factory()->create(['architect_id' => $this->architect()->id]);

        foreach ([$hidden, $foreign] as $design) {
            $this->actingAs($client)->post(route('booking.client.store', $profile->id), $this->payload($package, ['design_id' => $design->id]))
                ->assertSessionHasErrors(['design_id' => 'Desain tidak tersedia untuk dipesan.']);
        }

        $this->assertSame(0, Booking::query()->count());
    }

    public function test_second_pending_booking_with_same_architect_rejected(): void
    {
        Event::fake([BookingCreated::class]);
        $client = User::factory()->client()->create();
        $profile = $this->architect();
        $package = $this->package($profile);
        $url = route('booking.client.store', $profile->id);

        $this->actingAs($client)->post($url, $this->payload($package))->assertRedirect();
        $this->actingAs($client)->post($url, $this->payload($package))
            ->assertSessionHasErrors(['service_id' => 'Anda masih punya pesanan yang menunggu tanggapan arsitek ini.']);

        $this->assertSame(1, Booking::query()->count());
        Event::assertDispatchedTimes(BookingCreated::class, 1);
    }

    public function test_new_booking_allowed_after_previous_rejected(): void
    {
        $client = User::factory()->client()->create();
        $profile = $this->architect();
        $package = $this->package($profile);
        Booking::factory()->forClient($client)->forArchitect($profile)->rejected()->create();

        $this->actingAs($client)->post(route('booking.client.store', $profile->id), $this->payload($package))->assertRedirect();

        $this->assertSame(2, Booking::query()->count());
    }

    public function test_non_visible_architect_404(): void
    {
        $client = User::factory()->client()->create();
        $pending = ArchitectProfile::factory()->pending()->create();
        $package = $this->package($pending);
        $inactive = $this->architect();
        $inactive->user->forceFill(['status' => 'inactive'])->save();

        foreach ([$pending, $inactive] as $profile) {
            $this->actingAs($client)->get(route('booking.client.create', $profile->id))->assertNotFound();
            $this->actingAs($client)->post(route('booking.client.store', $profile->id), $this->payload($package))->assertNotFound();
        }
    }

    public function test_form_without_project_package_shows_empty_state(): void
    {
        $profile = $this->architect();
        ServicePackage::factory()->consultation()->create(['architect_id' => $profile->id]);

        $this->actingAs(User::factory()->client()->create())->get(route('booking.client.create', $profile->id))
            ->assertOk()
            ->assertSee('Arsitek ini belum membuka paket proyek.')
            ->assertSee('Ajukan konsultasi')
            ->assertSee(route('consultation.client.create', ['architect' => $profile->id]), false)
            ->assertDontSee('Kirim Pesanan');
    }

    public function test_form_shows_packages_preselects_and_ignores_invalid_design(): void
    {
        $profile = $this->architect();
        $first = $this->package($profile);
        $second = $this->package($profile, 9_000_000);
        $foreign = Design::factory()->create(['architect_id' => $this->architect()->id]);
        $own = Design::factory()->create(['architect_id' => $profile->id]);
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get(route('booking.client.create', ['architectProfile' => $profile->id, 'paket' => $second->id, 'desain' => $foreign->id]))
            ->assertOk()
            ->assertSee('Pesan Jasa Arsitek')
            ->assertSee($first->name)
            ->assertSee('Harga paket adalah acuan.')
            ->assertSee('Kirim Pesanan')
            ->assertDontSee('Hapus pilihan desain')
            ->assertSee('value="'.$second->id.'" checked', false);

        $this->actingAs($client)->get(route('booking.client.create', ['architectProfile' => $profile->id, 'desain' => $own->id]))
            ->assertSee($own->title)
            ->assertSee('name="design_id" value="'.$own->id.'"', false)
            ->assertSee('Hapus pilihan desain');
    }

    public function test_validation_errors_keep_input(): void
    {
        $client = User::factory()->client()->create();
        $profile = $this->architect();
        $package = $this->package($profile);

        $this->actingAs($client)->from(route('booking.client.create', $profile->id))
            ->post(route('booking.client.store', $profile->id), [
                'service_id' => $package->id,
                'site_location' => '',
                'requirements' => 'pendek',
                'budget' => 'Rp 0',
            ])
            ->assertRedirect(route('booking.client.create', $profile->id))
            ->assertSessionHasErrors(['site_location', 'requirements', 'budget']);

        $this->followingRedirects()->actingAs($client)->from(route('booking.client.create', $profile->id))
            ->post(route('booking.client.store', $profile->id), ['service_id' => $package->id, 'site_location' => '', 'requirements' => 'pendek'])
            ->assertSee('Lokasi lahan wajib diisi.')
            ->assertSee('Jelaskan kebutuhan proyek minimal 20 karakter.')
            ->assertSee('pendek');
    }

    public function test_index_tabs_and_action_label(): void
    {
        $client = User::factory()->client()->create();
        Booking::factory()->forClient($client)->offered()->create();
        Booking::factory()->forClient($client)->create();
        Booking::factory()->forClient($client)->rejected()->create();
        Booking::factory()->create();

        $this->actingAs($client)->get(route('booking.client.index'))
            ->assertOk()
            ->assertSee('Pesanan Saya')
            ->assertSee('Perlu tindakan Anda')
            ->assertSee('Menunggu persetujuan')
            ->assertDontSee('Ditolak');

        $this->actingAs($client)->get(route('booking.client.index', ['filter' => 'closed']))
            ->assertSee('Ditolak')
            ->assertDontSee('Perlu tindakan Anda');

        $this->actingAs(User::factory()->client()->create())->get(route('booking.client.index'))
            ->assertSee('Belum ada pesanan. Pilih arsitek lalu tekan Pesan Jasa Arsitek.');
    }

    public function test_invalid_filter_redirects_without_query(): void
    {
        $this->actingAs(User::factory()->client()->create())->get('/pesanan?filter=xyz')
            ->assertRedirect(route('booking.client.index'));
    }

    public function test_show_visible_to_participants_and_admin(): void
    {
        $booking = Booking::factory()->offered()->create();

        foreach ([$booking->client, $booking->architectProfile->user, User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('booking.show', $booking))
                ->assertOk()
                ->assertSee($booking->code())
                ->assertSee($booking->package_name)
                ->assertSee('Rp 18.000.000');
        }
    }

    public function test_show_403_for_other_client_and_architect(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs(User::factory()->client()->create())->get(route('booking.show', $booking))->assertForbidden();
        $this->actingAs(ArchitectProfile::factory()->verified()->create()->user)->get(route('booking.show', $booking))->assertForbidden();
    }

    public function test_show_still_available_after_architect_deactivated(): void
    {
        $booking = Booking::factory()->create();
        $booking->architectProfile->user->forceFill(['status' => 'inactive'])->save();

        $this->actingAs($booking->client)->get(route('booking.show', $booking))->assertOk()->assertSee($booking->code());
    }

    public function test_guest_redirected_architect_admin_403_on_create(): void
    {
        $profile = $this->architect();
        $url = route('booking.client.create', $profile->id);

        $this->get($url)->assertRedirect(route('login'));
        $this->get(route('booking.client.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->architect()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertForbidden();
    }

    public function test_index_has_no_n_plus_one(): void
    {
        $client = User::factory()->client()->create();
        Booking::factory()->count(3)->forClient($client)->offered()->create();

        Model::preventLazyLoading();

        try {
            $this->actingAs($client)->get(route('booking.client.index'))->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
