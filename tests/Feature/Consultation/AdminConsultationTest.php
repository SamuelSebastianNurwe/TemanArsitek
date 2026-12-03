<?php

namespace Tests\Feature\Consultation;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminConsultationTest extends TestCase
{
    use RefreshDatabase;

    private const INDEX = '/admin/konsultasi';

    private const API = '/api/v1/consultation/admin/consultations';

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_index_defaults_to_awaiting_payment_without_message_bodies(): void
    {
        $awaiting = Consultation::factory()->awaitingPayment()->create(['topic' => 'Topik menunggu bayar']);
        $awaiting->appendMessage(MessageSenderRole::Client, $awaiting->client_id, 'Rahasia isi pesan klien yang panjang.');
        Consultation::factory()->active()->create(['topic' => 'Topik berjalan']);
        Consultation::factory()->quick()->create(['topic' => 'Topik singkat']);

        $this->actingAs($this->admin())->get(self::INDEX)
            ->assertOk()
            ->assertSee('Konsultasi')
            ->assertSee('Isi percakapan tidak ditampilkan.')
            ->assertSee($awaiting->client->name)
            ->assertSee('Tandai DP diterima')
            ->assertDontSee('Rahasia isi pesan klien')
            ->assertDontSee('Topik berjalan')
            ->assertViewHas('counts', fn ($counts) => $counts['awaiting_payment'] === 1 && $counts['active'] === 1 && $counts['all'] === 2);
    }

    public function test_mark_paid_button_only_when_payment_required(): void
    {
        Consultation::factory()->awaitingPayment()->create();
        config(['teman_arsitek.consultation.require_payment' => false]);

        $this->actingAs($this->admin())->get(self::INDEX)
            ->assertOk()
            ->assertDontSee('Tandai DP diterima');
    }

    public function test_admin_marks_paid(): void
    {
        $consultation = Consultation::factory()->awaitingPayment()->create();

        $this->actingAs($this->admin())->post(self::INDEX.'/'.$consultation->id.'/tandai-dibayar')
            ->assertRedirect()
            ->assertSessionHas('status', 'Pembayaran DP ditandai. Percakapan dibuka.');

        $this->assertSame(ConsultationStatus::Active, $consultation->fresh()->status);
    }

    public function test_mark_paid_again_shows_error(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->actingAs($this->admin())->post(self::INDEX.'/'.$consultation->id.'/tandai-dibayar')
            ->assertSessionHasErrors('status');
    }

    public function test_search_by_client_name(): void
    {
        $match = Consultation::factory()->awaitingPayment()->create(['topic' => 'Topik cocok']);
        $match->client->forceFill(['name' => 'Budi Pencari'])->save();
        Consultation::factory()->awaitingPayment()->create(['topic' => 'Topik lain']);

        $this->actingAs($this->admin())->get(self::INDEX.'?search=Pencari')
            ->assertOk()
            ->assertViewHas('items', fn ($items) => $items->total() === 1 && $items->first()->id === $match->id);
    }

    public function test_invalid_status_redirects_without_query(): void
    {
        $this->actingAs($this->admin())->get(self::INDEX.'?status=xyz')->assertRedirect(route('consultation.admin.index'));
    }

    public function test_guest_redirected_and_non_admin_403(): void
    {
        $consultation = Consultation::factory()->awaitingPayment()->create();

        $this->get(self::INDEX)->assertRedirect('/login');
        $this->post(self::INDEX.'/'.$consultation->id.'/tandai-dibayar')->assertRedirect('/login');
        $this->actingAs($consultation->client)->get(self::INDEX)->assertForbidden();
        $this->actingAs($consultation->architectProfile->user)->post(self::INDEX.'/'.$consultation->id.'/tandai-dibayar')->assertForbidden();
        $this->assertSame(ConsultationStatus::AwaitingPayment, $consultation->fresh()->status);
    }

    public function test_api_index_mark_paid_422_401_403(): void
    {
        $consultation = Consultation::factory()->awaitingPayment()->create();
        $consultation->appendMessage(MessageSenderRole::Client, $consultation->client_id, 'Isi pesan rahasia');
        $token = app(AuthService::class)->issueApiToken($this->admin());

        $this->getJson(self::API)->assertUnauthorized();
        $this->withToken(app(AuthService::class)->issueApiToken($consultation->client))->getJson(self::API)->assertForbidden();

        $this->withToken($token)->getJson(self::API)
            ->assertOk()
            ->assertJsonPath('data.0.id', $consultation->id)
            ->assertJsonMissingPath('data.0.messages');

        $url = self::API.'/'.$consultation->id.'/mark-paid';
        $this->withToken($token)->postJson($url)->assertOk()->assertJsonPath('message', 'Pembayaran DP ditandai.');
        $this->withToken($token)->postJson($url)->assertStatus(422)->assertJsonValidationErrors('status');
        $this->withToken($token)->postJson(self::API.'/999999/mark-paid')->assertStatus(422);
    }

    public function test_sidebar_shows_consultation_menu(): void
    {
        $this->actingAs($this->admin())->get('/admin/dashboard')
            ->assertOk()
            ->assertSee(route('consultation.admin.index'), false);
    }
}
