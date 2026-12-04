<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Events\ConsultationAnswered;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ArchitectInboxTest extends TestCase
{
    use RefreshDatabase;

    private const INDEX = '/arsitek/konsultasi';

    private function requested(ArchitectProfile $profile, string $topic = 'Renovasi rumah'): Consultation
    {
        $consultation = Consultation::factory()->forArchitect($profile)->create(['topic' => $topic]);
        $consultation->appendMessage(MessageSenderRole::Client, $consultation->client_id, 'Saya ingin merenovasi rumah tipe 36 menjadi dua lantai.');

        return $consultation;
    }

    public function test_inbox_lists_only_own_paid_consultations_with_counts(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $other = ArchitectProfile::factory()->verified()->create();
        $this->requested($profile, 'Topik pertama');
        Consultation::factory()->awaitingPayment()->forArchitect($profile)->create();
        Consultation::factory()->active()->forArchitect($profile)->create();
        Consultation::factory()->rejected()->forArchitect($profile)->create();
        $this->requested($other, 'Topik arsitek lain');
        Consultation::factory()->quick()->create(['architect_id' => $profile->id, 'topic' => 'Pertanyaan singkat tersebut']);

        $this->actingAs($profile->user)->get(self::INDEX)
            ->assertOk()
            ->assertSee('Permintaan Konsultasi')
            ->assertSee('Topik pertama')
            ->assertSee('Saya ingin merenovasi rumah')
            ->assertDontSee('Topik arsitek lain')
            ->assertDontSee('Pertanyaan singkat tersebut')
            ->assertViewHas('counts', ['requested' => 1, 'awaiting_payment' => 1, 'active' => 1, 'closed' => 1, 'all' => 4]);

        $this->actingAs($profile->user)->get(self::INDEX.'?status=all')->assertOk()->assertViewHas('items', fn ($items) => $items->total() === 4);
    }

    public function test_invalid_filter_redirects_without_query(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($profile->user)->get(self::INDEX.'?status=xyz')->assertRedirect(route('consultation.architect.index'));
    }

    public function test_accept_moves_to_awaiting_payment_when_payment_required(): void
    {
        Event::fake([ConsultationAnswered::class]);
        $profile = ArchitectProfile::factory()->verified()->create();
        $consultation = $this->requested($profile);

        $this->actingAs($profile->user)->post(self::INDEX.'/'.$consultation->id.'/terima')
            ->assertRedirect()
            ->assertSessionHas('status', 'Pengajuan diterima.');

        $consultation->refresh();
        $this->assertSame(ConsultationStatus::AwaitingPayment, $consultation->status);
        $this->assertNotNull($consultation->responded_at);
        $this->assertNull($consultation->started_at);
        $system = $consultation->messages()->where('sender_role', MessageSenderRole::System->value)->first();
        $this->assertStringContainsString('Rp 125.000', $system->body);
        $this->assertStringContainsString('Silakan bayar DP 50%', $system->body);
        Event::assertDispatchedTimes(ConsultationAnswered::class, 1);
    }

    public function test_accept_message_uses_configured_percent(): void
    {
        config(['teman_arsitek.payment.down_payment_percent' => 30]);
        $profile = ArchitectProfile::factory()->verified()->create();
        $consultation = $this->requested($profile);

        $this->actingAs($profile->user)->post(self::INDEX.'/'.$consultation->id.'/terima')->assertRedirect();

        $system = $consultation->messages()->where('sender_role', MessageSenderRole::System->value)->first();
        $this->assertStringContainsString('Silakan bayar DP 30%', $system->body);
    }

    public function test_accept_moves_to_active_when_payment_not_required(): void
    {
        config(['teman_arsitek.consultation.require_payment' => false]);
        $profile = ArchitectProfile::factory()->verified()->create();
        $consultation = $this->requested($profile);

        $this->actingAs($profile->user)->post(self::INDEX.'/'.$consultation->id.'/terima')->assertSessionHasNoErrors();

        $consultation->refresh();
        $this->assertSame(ConsultationStatus::Active, $consultation->status);
        $this->assertNotNull($consultation->started_at);
        $this->assertNotNull($consultation->responded_at);
        $this->assertSame('Arsitek menerima pengajuan. Percakapan dibuka.', $consultation->messages()->get()->last()->body);
    }

    public function test_reject_requires_reason_and_stores_it(): void
    {
        Event::fake([ConsultationAnswered::class]);
        $profile = ArchitectProfile::factory()->verified()->create();
        $consultation = $this->requested($profile);
        $url = self::INDEX.'/'.$consultation->id.'/tolak';

        $this->actingAs($profile->user)->post($url, ['reason' => '  '])
            ->assertSessionHasErrors(['reason' => 'Alasan penolakan wajib diisi.']);
        $this->assertSame(ConsultationStatus::Requested, $consultation->refresh()->status);

        $this->actingAs($profile->user)->post($url, ['reason' => 'Jadwal saya penuh bulan ini.'])
            ->assertSessionHas('status', 'Pengajuan ditolak.');

        $consultation->refresh();
        $this->assertSame(ConsultationStatus::Rejected, $consultation->status);
        $this->assertSame('Jadwal saya penuh bulan ini.', $consultation->rejection_reason);
        $this->assertNotNull($consultation->responded_at);
        $this->assertSame('Arsitek menolak pengajuan: Jadwal saya penuh bulan ini.', $consultation->messages()->get()->last()->body);
        Event::assertDispatchedTimes(ConsultationAnswered::class, 1);
    }

    public function test_double_accept_or_accept_after_cancel_fails(): void
    {
        Event::fake([ConsultationAnswered::class]);
        $profile = ArchitectProfile::factory()->verified()->create();
        $consultation = $this->requested($profile);
        $url = self::INDEX.'/'.$consultation->id.'/terima';

        $this->actingAs($profile->user)->post($url)->assertSessionHasNoErrors();
        $this->actingAs($profile->user)->post($url)
            ->assertSessionHasErrors(['status' => 'Pengajuan ini sudah ditanggapi atau dibatalkan.']);
        Event::assertDispatchedTimes(ConsultationAnswered::class, 1);

        $cancelled = Consultation::factory()->cancelled()->forArchitect($profile)->create();
        $this->actingAs($profile->user)->post(self::INDEX.'/'.$cancelled->id.'/terima')->assertSessionHasErrors(['status']);
        $this->actingAs($profile->user)->post(self::INDEX.'/'.$cancelled->id.'/tolak', ['reason' => 'Penuh'])->assertSessionHasErrors(['status']);
        Event::assertDispatchedTimes(ConsultationAnswered::class, 1);
    }

    public function test_other_architect_gets_403(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $other = ArchitectProfile::factory()->verified()->create();
        $consultation = $this->requested($profile);

        $this->actingAs($other->user)->post(self::INDEX.'/'.$consultation->id.'/terima')->assertForbidden();
        $this->actingAs($other->user)->post(self::INDEX.'/'.$consultation->id.'/tolak', ['reason' => 'x'])->assertForbidden();
        $this->assertSame(ConsultationStatus::Requested, $consultation->refresh()->status);
    }

    public function test_quick_consultation_cannot_be_responded_to(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $quick = Consultation::factory()->quick()->create(['architect_id' => $profile->id]);

        $this->actingAs($profile->user)->post(self::INDEX.'/'.$quick->id.'/terima')->assertForbidden();
    }

    public function test_unknown_or_huge_id_returns_404(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($profile->user)->post(self::INDEX.'/999999/terima')->assertNotFound();
        $this->actingAs($profile->user)->post(self::INDEX.'/99999999999999999999/terima')->assertNotFound();
    }

    public function test_guest_redirected_client_admin_403(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $consultation = $this->requested($profile);

        $this->get(self::INDEX)->assertRedirect(route('login'));
        $this->post(self::INDEX.'/'.$consultation->id.'/terima')->assertRedirect(route('login'));

        foreach ([User::factory()->client()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(self::INDEX)->assertForbidden();
            $this->actingAs($user)->post(self::INDEX.'/'.$consultation->id.'/terima')->assertForbidden();
        }
    }

    public function test_menu_shows_consultation_link(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($profile->user)->get(route('architect.profile.edit'))
            ->assertOk()
            ->assertSee(route('consultation.architect.index'))
            ->assertSee('Permintaan Konsultasi');
    }
}
