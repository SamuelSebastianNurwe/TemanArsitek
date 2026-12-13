<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Events\ConsultationRequested;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Models\ConsultationMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ConsultationRequestTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = 'Saya ingin merenovasi rumah tipe 36 menjadi dua lantai.';

    private function architectWithPackage(int $price = 250_000): array
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $package = ServicePackage::factory()->consultation($price)->create(['architect_id' => $profile->id]);

        return [$profile, $package];
    }

    private function payload(ServicePackage $package, array $override = []): array
    {
        return array_merge(['service_id' => $package->id, 'topic' => 'Renovasi rumah', 'message' => self::MESSAGE], $override);
    }

    private function createUrl(ArchitectProfile $profile): string
    {
        return '/konsultasi/ajukan/'.$profile->id;
    }

    public function test_client_requests_paid_consultation_with_snapshot(): void
    {
        Event::fake([ConsultationRequested::class]);
        $client = User::factory()->client()->create();
        [$profile, $package] = $this->architectWithPackage();

        $this->actingAs($client)->post($this->createUrl($profile), $this->payload($package))
            ->assertRedirect(route('consultation.show', Consultation::query()->paid()->firstOrFail()))
            ->assertSessionHas('status', 'Pengajuan konsultasi terkirim. Arsitek akan menanggapi pengajuan Anda.');

        $consultation = Consultation::query()->paid()->firstOrFail();
        $this->assertSame(ConsultationStatus::Requested, $consultation->status);
        $this->assertSame($client->id, $consultation->client_id);
        $this->assertSame($profile->id, $consultation->architect_id);
        $this->assertSame(250_000, $consultation->price);
        $this->assertSame($package->name, $consultation->package_name);
        $this->assertSame('Renovasi rumah', $consultation->topic);

        $messages = $consultation->messages;
        $this->assertCount(1, $messages);
        $this->assertSame(MessageSenderRole::Client, $messages[0]->sender_role);
        $this->assertSame(self::MESSAGE, $messages[0]->body);
        $this->assertSame($messages[0]->id, $consultation->client_last_read_message_id);
        Event::assertDispatchedTimes(ConsultationRequested::class, 1);
    }

    public function test_package_must_be_active_consultation_of_that_architect(): void
    {
        $client = User::factory()->client()->create();
        [$profile] = $this->architectWithPackage();
        $project = ServicePackage::factory()->create(['architect_id' => $profile->id]);
        $inactive = ServicePackage::factory()->consultation()->inactive()->create(['architect_id' => $profile->id]);
        [, $otherPackage] = $this->architectWithPackage();

        foreach ([$project, $inactive, $otherPackage] as $package) {
            $this->actingAs($client)->post($this->createUrl($profile), $this->payload($package))
                ->assertSessionHasErrors(['service_id' => 'Pilih paket konsultasi arsitek ini.']);
        }

        $this->assertSame(0, Consultation::query()->count());
    }

    public function test_second_open_consultation_with_same_architect_is_rejected(): void
    {
        Event::fake([ConsultationRequested::class]);
        $client = User::factory()->client()->create();
        [$profile, $package] = $this->architectWithPackage();

        $this->actingAs($client)->post($this->createUrl($profile), $this->payload($package))->assertSessionHasNoErrors();
        $this->actingAs($client)->post($this->createUrl($profile), $this->payload($package))
            ->assertSessionHasErrors(['service_id' => 'Anda masih punya konsultasi yang berjalan dengan arsitek ini.']);

        $this->assertSame(1, Consultation::query()->count());
        Event::assertDispatchedTimes(ConsultationRequested::class, 1);
    }

    public function test_new_request_allowed_after_previous_completed(): void
    {
        $client = User::factory()->client()->create();
        [$profile, $package] = $this->architectWithPackage();
        Consultation::factory()->completed()->forClient($client)->forArchitect($profile)->create();

        $this->actingAs($client)->post($this->createUrl($profile), $this->payload($package))->assertSessionHasNoErrors();

        $this->assertSame(2, Consultation::query()->count());
    }

    public function test_non_visible_architect_returns_404(): void
    {
        $client = User::factory()->client()->create();
        $pending = ArchitectProfile::factory()->pending()->create();
        $deactivated = ArchitectProfile::factory()->verified()->create();
        $deactivated->user->forceFill(['status' => UserStatus::Inactive])->save();

        foreach ([$pending, $deactivated] as $profile) {
            $package = ServicePackage::factory()->consultation()->create(['architect_id' => $profile->id]);
            $this->actingAs($client)->get($this->createUrl($profile))->assertNotFound();
            $this->actingAs($client)->post($this->createUrl($profile), $this->payload($package))->assertNotFound();
        }

        $this->actingAs($client)->get('/konsultasi/ajukan/99999999999999999999')->assertNotFound();
        $this->assertSame(0, Consultation::query()->count());
    }

    public function test_form_lists_packages_and_payment_note(): void
    {
        $client = User::factory()->client()->create();
        [$profile, $package] = $this->architectWithPackage();

        $this->actingAs($client)->get($this->createUrl($profile))
            ->assertOk()
            ->assertSee('Ajukan Konsultasi')
            ->assertSee($package->name)
            ->assertSee('Rp 250.000')
            ->assertSee('Setelah arsitek menerima, Anda membayar DP 50% lewat transfer bank; percakapan dibuka setelah pembayaran diverifikasi admin.');

        config(['teman_arsitek.consultation.require_payment' => false]);

        $this->actingAs($client)->get($this->createUrl($profile))
            ->assertSee('Percakapan dibuka setelah arsitek menerima pengajuan.')
            ->assertDontSee('membayar DP 50%');
    }

    public function test_form_without_consultation_package_shows_empty_state(): void
    {
        $client = User::factory()->client()->create();
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($client)->get($this->createUrl($profile))
            ->assertOk()
            ->assertSee('Arsitek ini belum membuka konsultasi berbayar.')
            ->assertSee(route('consultation.quick.create', ['arsitek' => $profile->id]), false)
            ->assertDontSee('Kirim Pengajuan');
    }

    public function test_validation_errors_keep_input(): void
    {
        $client = User::factory()->client()->create();
        [$profile, $package] = $this->architectWithPackage();

        $this->actingAs($client)->from($this->createUrl($profile))
            ->post($this->createUrl($profile), ['service_id' => '', 'topic' => '', 'message' => 'pendek'])
            ->assertRedirect($this->createUrl($profile))
            ->assertSessionHasErrors([
                'service_id' => 'Pilih paket konsultasi.',
                'topic' => 'Topik konsultasi wajib diisi.',
                'message' => 'Jelaskan kebutuhan Anda minimal 10 karakter.',
            ])
            ->assertSessionHasInput('message', 'pendek');

        $this->assertSame(0, Consultation::query()->count());
        $this->assertNotNull($package->id);
    }

    public function test_cancel_requested_and_awaiting_payment(): void
    {
        $client = User::factory()->client()->create();

        foreach ([Consultation::factory()->forClient($client), Consultation::factory()->awaitingPayment()->forClient($client)] as $factory) {
            $consultation = $factory->create();

            $this->actingAs($client)->from('/konsultasi')->post('/konsultasi/'.$consultation->id.'/batalkan')
                ->assertRedirect('/konsultasi')
                ->assertSessionHas('status', 'Konsultasi dibatalkan.');

            $consultation->refresh();
            $this->assertSame(ConsultationStatus::Cancelled, $consultation->status);
            $this->assertNotNull($consultation->cancelled_at);
            $last = ConsultationMessage::query()->where('consultation_id', $consultation->id)->latest('id')->first();
            $this->assertSame(MessageSenderRole::System, $last->sender_role);
            $this->assertSame('Konsultasi dibatalkan oleh klien.', $last->body);
        }
    }

    public function test_cannot_cancel_active_or_twice(): void
    {
        $client = User::factory()->client()->create();
        $active = Consultation::factory()->active()->forClient($client)->create();
        $cancelled = Consultation::factory()->cancelled()->forClient($client)->create();

        foreach ([$active, $cancelled] as $consultation) {
            $status = $consultation->status;
            $this->actingAs($client)->from('/konsultasi')->post('/konsultasi/'.$consultation->id.'/batalkan')
                ->assertSessionHasErrors(['status' => 'Konsultasi ini tidak bisa dibatalkan lagi.']);
            $this->assertSame($status, $consultation->fresh()->status);
        }

        $this->actingAs($client)->from('/konsultasi')->followingRedirects()
            ->post('/konsultasi/'.$active->id.'/batalkan')
            ->assertSee('Konsultasi ini tidak bisa dibatalkan lagi.');

        $this->assertSame(0, ConsultationMessage::query()->count());
    }

    public function test_other_client_cannot_cancel_403(): void
    {
        $consultation = Consultation::factory()->create();
        $other = User::factory()->client()->create();

        $this->actingAs($other)->post('/konsultasi/'.$consultation->id.'/batalkan')->assertForbidden();
        $this->actingAs($other)->post('/konsultasi/99999999999999999999/batalkan')->assertNotFound();

        $this->assertSame(ConsultationStatus::Requested, $consultation->fresh()->status);
    }

    public function test_index_tabs_unread_badge_and_quick_questions(): void
    {
        $client = User::factory()->client()->create();
        $open = Consultation::factory()->forClient($client)->create(['topic' => 'Topik berjalan']);
        $unread = new ConsultationMessage(['body' => 'Halo dari arsitek']);
        $unread->forceFill(['consultation_id' => $open->id, 'sender_id' => $open->architectProfile->user_id, 'sender_role' => MessageSenderRole::Architect])->save();
        Consultation::factory()->completed()->forClient($client)->create(['topic' => 'Topik selesai']);
        Consultation::factory()->quick()->forClient($client)->create(['topic' => 'Topik singkat', 'architect_id' => null]);
        Consultation::factory()->create(['topic' => 'Milik orang lain']);

        $this->actingAs($client)->get('/konsultasi')
            ->assertOk()
            ->assertSee('Konsultasi Saya')
            ->assertSee('Topik berjalan')
            ->assertSee('1 baru')
            ->assertSee('Batalkan')
            ->assertSee('Batalkan pengajuan konsultasi ini?')
            ->assertDontSee('Topik selesai')
            ->assertDontSee('Topik singkat')
            ->assertDontSee('Milik orang lain');

        $this->actingAs($client)->get('/konsultasi?status=closed')
            ->assertSee('Topik selesai')
            ->assertSee('Topik singkat')
            ->assertSee('Sistem')
            ->assertDontSee('Topik berjalan');

        $this->actingAs($client)->get('/konsultasi?status=all')
            ->assertSee('Topik berjalan')
            ->assertSee('Topik selesai')
            ->assertSee('Topik singkat');
    }

    public function test_index_empty_state_and_invalid_filter_redirects_without_query(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get('/konsultasi')
            ->assertOk()
            ->assertSee('Belum ada konsultasi. Mulai dari profil arsitek atau Tanya Singkat.')
            ->assertSee(route('consultation.quick.create'), false);

        $this->actingAs($client)->get('/konsultasi?status=bogus')->assertRedirect(route('consultation.client.index'));
    }

    public function test_guest_redirected_architect_admin_403(): void
    {
        [$profile] = $this->architectWithPackage();
        $consultation = Consultation::factory()->create();
        $urls = [
            ['get', '/konsultasi'],
            ['get', $this->createUrl($profile)],
            ['post', $this->createUrl($profile)],
            ['post', '/konsultasi/'.$consultation->id.'/batalkan'],
        ];

        foreach ($urls as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('login'));
            $this->actingAs(User::factory()->architect()->create())->{$method}($url)->assertForbidden();
            $this->actingAs(User::factory()->admin()->create())->{$method}($url)->assertForbidden();
            Auth::logout();
        }
    }
}
