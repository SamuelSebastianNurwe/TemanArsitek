<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationApiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/consultation/consultations';

    private const MESSAGE = 'Saya ingin merenovasi rumah tipe 36 menjadi dua lantai.';

    private function asUser(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    private function package(?ArchitectProfile $profile = null): ServicePackage
    {
        $profile ??= ArchitectProfile::factory()->verified()->create();

        return ServicePackage::factory()->consultation()->create(['architect_id' => $profile->id]);
    }

    public function test_store_201(): void
    {
        $client = User::factory()->client()->create();
        $package = $this->package();

        $this->asUser($client)->postJson(self::BASE, ['service_id' => $package->id, 'topic' => 'Renovasi', 'message' => self::MESSAGE])
            ->assertCreated()
            ->assertJsonPath('message', 'Pengajuan konsultasi terkirim.')
            ->assertJsonPath('data.status', 'requested')
            ->assertJsonPath('data.price', 250000)
            ->assertJsonPath('data.package_name', $package->name)
            ->assertJsonCount(1, 'data.messages');

        $this->assertSame(1, Consultation::query()->forClient($client)->count());
    }

    public function test_store_422_for_project_package(): void
    {
        $client = User::factory()->client()->create();
        $profile = ArchitectProfile::factory()->verified()->create();
        $project = ServicePackage::factory()->create(['architect_id' => $profile->id]);

        $this->asUser($client)->postJson(self::BASE, ['service_id' => $project->id, 'topic' => 'Renovasi', 'message' => self::MESSAGE])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_id']);
    }

    public function test_store_422_for_unknown_or_non_public_architect_package(): void
    {
        $client = User::factory()->client()->create();
        $pending = ArchitectProfile::factory()->pending()->create();
        $package = $this->package($pending);

        foreach ([$package->id, 999999] as $id) {
            $this->asUser($client)->postJson(self::BASE, ['service_id' => $id, 'topic' => 'Renovasi', 'message' => self::MESSAGE])
                ->assertUnprocessable()
                ->assertJsonPath('errors.service_id.0', 'Pilih paket konsultasi arsitek ini.');
        }

        $this->assertSame(0, Consultation::query()->count());
    }

    public function test_store_422_for_validation_errors(): void
    {
        $this->asUser(User::factory()->client()->create())->postJson(self::BASE, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_id', 'topic', 'message']);
    }

    public function test_cancel(): void
    {
        $client = User::factory()->client()->create();
        $consultation = Consultation::factory()->forClient($client)->create();

        $this->asUser($client)->postJson(self::BASE.'/'.$consultation->id.'/cancel')
            ->assertOk()
            ->assertJsonPath('message', 'Konsultasi dibatalkan.')
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(ConsultationStatus::Cancelled, $consultation->fresh()->status);

        $this->asUser($client)->postJson(self::BASE.'/'.$consultation->id.'/cancel')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_cancel_of_other_clients_consultation_is_403(): void
    {
        $consultation = Consultation::factory()->create();

        $this->asUser(User::factory()->client()->create())->postJson(self::BASE.'/'.$consultation->id.'/cancel')->assertForbidden();
        $this->asUser(User::factory()->client()->create())->postJson(self::BASE.'/99999999999999999999/cancel')->assertNotFound();
    }

    public function test_index_lists_only_own(): void
    {
        $client = User::factory()->client()->create();
        Consultation::factory()->forClient($client)->create(['topic' => 'Milik saya']);
        Consultation::factory()->completed()->forClient($client)->create(['topic' => 'Sudah selesai']);
        Consultation::factory()->create(['topic' => 'Milik orang lain']);

        $this->asUser($client)->getJson(self::BASE)
            ->assertOk()
            ->assertJsonPath('message', 'OK')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.topic', 'Milik saya');

        $this->asUser($client)->getJson(self::BASE.'?status=all')->assertJsonCount(2, 'data');
        $this->asUser($client)->getJson(self::BASE.'?status=bogus')->assertUnprocessable()->assertJsonValidationErrors(['status']);
    }

    public function test_401_without_token(): void
    {
        $this->getJson(self::BASE)->assertUnauthorized();
        $this->postJson(self::BASE, [])->assertUnauthorized();
        $this->postJson(self::BASE.'/1/cancel')->assertUnauthorized();
    }

    public function test_403_for_architect_on_store(): void
    {
        $architect = User::factory()->architect()->create();

        $this->asUser($architect)->postJson(self::BASE, ['service_id' => 1, 'topic' => 'x', 'message' => self::MESSAGE])->assertForbidden();
        $this->asUser(User::factory()->admin()->create())->getJson(self::BASE)->assertForbidden();
    }

    public function test_architect_index_accept_reject(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $first = Consultation::factory()->forArchitect($profile)->create(['topic' => 'Masuk satu']);
        $second = Consultation::factory()->forArchitect($profile)->create(['topic' => 'Masuk dua']);
        Consultation::factory()->active()->forArchitect($profile)->create(['topic' => 'Sudah berjalan']);
        Consultation::factory()->create(['topic' => 'Milik arsitek lain']);

        $this->asUser($profile->user)->getJson(self::BASE)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.client.id', $second->client_id);
        $this->asUser($profile->user)->getJson(self::BASE.'?status=all')->assertJsonCount(3, 'data');
        $this->asUser($profile->user)->getJson(self::BASE.'?status=bogus')->assertUnprocessable()->assertJsonValidationErrors(['status']);

        $this->asUser($profile->user)->postJson(self::BASE.'/'.$first->id.'/accept')
            ->assertOk()
            ->assertJsonPath('message', 'Pengajuan diterima.')
            ->assertJsonPath('data.status', 'awaiting_payment');

        $this->asUser($profile->user)->postJson(self::BASE.'/'.$second->id.'/reject', ['reason' => 'Jadwal penuh.'])
            ->assertOk()
            ->assertJsonPath('message', 'Pengajuan ditolak.')
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Jadwal penuh.');

        $this->asUser($profile->user)->postJson(self::BASE.'/'.$first->id.'/accept')
            ->assertUnprocessable()->assertJsonValidationErrors(['status']);
    }

    public function test_accept_403_for_other_architect_and_client(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $consultation = Consultation::factory()->forArchitect($profile)->create();
        $other = ArchitectProfile::factory()->verified()->create();

        $this->asUser($other->user)->postJson(self::BASE.'/'.$consultation->id.'/accept')->assertForbidden();
        $this->asUser($consultation->client)->postJson(self::BASE.'/'.$consultation->id.'/accept')->assertForbidden();
        $this->asUser($consultation->client)->postJson(self::BASE.'/'.$consultation->id.'/reject', ['reason' => 'x'])->assertForbidden();
        $this->flushHeaders()->postJson(self::BASE.'/'.$consultation->id.'/accept')->assertUnauthorized();
        $this->assertSame(ConsultationStatus::Requested, $consultation->refresh()->status);
    }

    public function test_reject_422_without_reason(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $consultation = Consultation::factory()->forArchitect($profile)->create();

        $this->asUser($profile->user)->postJson(self::BASE.'/'.$consultation->id.'/reject')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
        $this->assertSame(ConsultationStatus::Requested, $consultation->refresh()->status);
    }
}
