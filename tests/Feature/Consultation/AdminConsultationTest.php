<?php

namespace Tests\Feature\Consultation;

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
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
            ->assertDontSee('Tandai DP diterima')
            ->assertDontSee('Rahasia isi pesan klien')
            ->assertDontSee('Topik berjalan')
            ->assertViewHas('counts', fn ($counts) => $counts['awaiting_payment'] === 1 && $counts['active'] === 1 && $counts['all'] === 2);
    }

    public function test_temporary_mark_paid_route_is_removed(): void
    {
        $consultation = Consultation::factory()->awaitingPayment()->create();
        $admin = $this->admin();

        $this->assertFalse(Route::has('consultation.admin.mark-paid'));
        $this->actingAs($admin)->post(self::INDEX.'/'.$consultation->id.'/tandai-dibayar')->assertStatus(404);
        $this->withToken(app(AuthService::class)->issueApiToken($admin))
            ->postJson(self::API.'/'.$consultation->id.'/mark-paid')
            ->assertStatus(404);
        $this->assertSame(ConsultationStatus::AwaitingPayment, $consultation->fresh()->status);
    }

    public function test_index_links_to_consultation_payments(): void
    {
        $consultation = Consultation::factory()->awaitingPayment()->create();

        $this->actingAs($this->admin())->get(self::INDEX)
            ->assertOk()
            ->assertSee('Lihat pembayaran')
            ->assertSee('/admin/pembayaran?type=consultation', false)
            ->assertSee('KSL-'.str_pad((string) $consultation->id, 6, '0', STR_PAD_LEFT));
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
        $this->actingAs($consultation->client)->get(self::INDEX)->assertForbidden();
        $this->actingAs($consultation->architectProfile->user)->get(self::INDEX)->assertForbidden();
    }

    public function test_api_index_401_403(): void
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
    }

    public function test_sidebar_shows_consultation_menu(): void
    {
        $this->actingAs($this->admin())->get('/admin/dashboard')
            ->assertOk()
            ->assertSee(route('consultation.admin.index'), false);
    }
}
