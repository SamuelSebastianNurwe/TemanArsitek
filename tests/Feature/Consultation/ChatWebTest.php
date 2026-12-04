<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Events\ConsultationCompleted;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Models\ConsultationMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ChatWebTest extends TestCase
{
    use RefreshDatabase;

    private function url(Consultation $consultation, string $suffix = ''): string
    {
        return '/konsultasi/'.$consultation->id.$suffix;
    }

    private function architectUser(Consultation $consultation): User
    {
        return $consultation->architectProfile->user;
    }

    private function say(Consultation $consultation, MessageSenderRole $role, string $body): ConsultationMessage
    {
        $senderId = match ($role) {
            MessageSenderRole::Client => $consultation->client_id,
            MessageSenderRole::Architect => $this->architectUser($consultation)->id,
            MessageSenderRole::System => null,
        };

        return $consultation->appendMessage($role, $senderId, $body);
    }

    public function test_client_and_architect_see_conversation_in_their_layouts(): void
    {
        $consultation = Consultation::factory()->active()->create(['topic' => 'Renovasi dapur']);
        $this->say($consultation, MessageSenderRole::Client, 'Mohon bantuannya untuk dapur.');
        $this->architectUser($consultation)->update(['name' => 'Rina Arsitek']);
        $consultation->client->update(['name' => 'Budi Klien']);

        $this->actingAs($consultation->client)->get($this->url($consultation))
            ->assertOk()
            ->assertSee('Renovasi dapur')
            ->assertSee('Rina Arsitek')
            ->assertSee(route('architect.public.show', $consultation->architect_id), false)
            ->assertSee('Konsultasi Saya')
            ->assertDontSee('Permintaan Konsultasi')
            ->assertSee($consultation->package_name)
            ->assertSee('Rp 250.000')
            ->assertSee('Mohon bantuannya untuk dapur.')
            ->assertSee('Selesaikan konsultasi')
            ->assertSee('data-chat-poll-url="'.route('consultation.messages.index', $consultation).'"', false)
            ->assertSee('data-interval="10000"', false)
            ->assertSee('data-status="active"', false)
            ->assertSee('id="pesan-terakhir"', false)
            ->assertSee('Kirim');

        $this->actingAs($this->architectUser($consultation))->get($this->url($consultation))
            ->assertOk()
            ->assertSee('Permintaan Konsultasi')
            ->assertSee('Budi Klien')
            ->assertDontSee('Selesaikan konsultasi')
            ->assertDontSee('Konsultasi Saya');
    }

    public function test_quick_question_shows_automated_answer_banner(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        ServicePackage::factory()->consultation()->create(['architect_id' => $profile->id]);
        $quick = Consultation::factory()->quick()->create(['architect_id' => $profile->id]);
        $this->say($quick, MessageSenderRole::Client, 'Berapa biaya desain rumah?');
        $this->say($quick, MessageSenderRole::System, 'Biaya jasa desain bervariasi.');

        $this->actingAs($quick->client)->get($this->url($quick))
            ->assertOk()
            ->assertSee('Jawaban otomatis dari sistem. Pertanyaan ini tidak diteruskan ke arsitek.')
            ->assertSee('Ajukan konsultasi berbayar')
            ->assertSee(route('consultation.client.create', $profile->id), false)
            ->assertSee('Percakapan tidak menerima pesan baru.')
            ->assertDontSee('Selesaikan konsultasi')
            ->assertDontSee('name="body"', false);

        $withoutPackage = Consultation::factory()->quick()->forClient($quick->client)->create(['architect_id' => ArchitectProfile::factory()->verified()->create()->id]);
        $this->actingAs($quick->client)->get($this->url($withoutPackage))
            ->assertOk()
            ->assertDontSee('Ajukan konsultasi berbayar');
    }

    public function test_status_banners(): void
    {
        $client = User::factory()->client()->create();
        $cases = [
            [Consultation::factory()->forClient($client), 'Menunggu tanggapan arsitek.'],
            [Consultation::factory()->awaitingPayment()->forClient($client), 'Menunggu pembayaran DP Rp 125.000. Percakapan dibuka setelah pembayaran diverifikasi.'],
            [Consultation::factory()->rejected('Jadwal penuh.')->forClient($client), 'Ditolak: Jadwal penuh.'],
            [Consultation::factory()->completed()->forClient($client), 'Percakapan ditutup dan hanya bisa dibaca.'],
            [Consultation::factory()->cancelled()->forClient($client), 'Percakapan ditutup dan hanya bisa dibaca.'],
        ];

        foreach ($cases as [$factory, $text]) {
            $this->actingAs($client)->get($this->url($factory->create()))->assertOk()->assertSee($text);
        }
    }

    public function test_send_message_redirects_to_last_message(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->actingAs($consultation->client)->post($this->url($consultation, '/pesan'), ['body' => 'Halo arsitek, apa kabar?'])
            ->assertRedirect(route('consultation.show', $consultation).'#pesan-terakhir');

        $this->actingAs($this->architectUser($consultation))->post($this->url($consultation, '/pesan'), ['body' => 'Baik, silakan jelaskan.'])
            ->assertRedirect(route('consultation.show', $consultation).'#pesan-terakhir');

        $messages = $consultation->messages()->get();
        $this->assertSame([MessageSenderRole::Client, MessageSenderRole::Architect], $messages->pluck('sender_role')->all());
        $this->assertSame('Halo arsitek, apa kabar?', $messages->first()->body);
    }

    public function test_message_is_escaped(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $this->say($consultation, MessageSenderRole::Client, "<script>alert(1)</script>\nbaris dua");

        $this->actingAs($consultation->client)->get($this->url($consultation))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('<br />', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_blank_or_too_long_message_rejected(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $max = config('teman_arsitek.consultation.message_max_length');

        $this->actingAs($consultation->client)->post($this->url($consultation, '/pesan'), ['body' => '   '])
            ->assertSessionHasErrors(['body' => 'Pesan tidak boleh kosong.']);
        $this->actingAs($consultation->client)->post($this->url($consultation, '/pesan'), ['body' => str_repeat('a', $max + 1)])
            ->assertSessionHasErrors(['body' => "Pesan maksimal {$max} karakter."]);

        $this->assertSame(0, $consultation->messages()->count());
    }

    public function test_closed_consultation_is_read_only(): void
    {
        $consultation = Consultation::factory()->completed()->create();
        $this->say($consultation, MessageSenderRole::Client, 'Terima kasih atas bantuannya.');

        $this->actingAs($consultation->client)->get($this->url($consultation))
            ->assertOk()
            ->assertSee('Percakapan tidak menerima pesan baru.')
            ->assertDontSee('name="body"', false)
            ->assertDontSee('Selesaikan konsultasi');

        $this->actingAs($consultation->client)->post($this->url($consultation, '/pesan'), ['body' => 'Masih bisa dibalas?'])
            ->assertSessionHasErrors(['body' => 'Percakapan belum dibuka atau sudah ditutup.']);

        $this->assertSame(1, $consultation->messages()->count());
    }

    public function test_polling_returns_new_messages_and_marks_read(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $old = $this->say($consultation, MessageSenderRole::Client, 'Pesan lama klien.');
        $new = $this->say($consultation, MessageSenderRole::Architect, 'Pesan baru arsitek.');

        $this->actingAs($consultation->client)
            ->getJson(route('consultation.messages.index', [$consultation, 'after' => $old->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $new->id)
            ->assertJsonPath('data.0.body', 'Pesan baru arsitek.')
            ->assertJsonPath('data.0.is_mine', false)
            ->assertJsonPath('meta.status', 'active')
            ->assertJsonPath('meta.accepts_messages', true)
            ->assertJsonPath('meta.last_id', $new->id);

        $this->assertSame(0, Consultation::query()->withUnreadFor($consultation->client)->find($consultation->id)->unread_count);

        $this->actingAs($this->architectUser($consultation))
            ->getJson(route('consultation.messages.index', [$consultation, 'after' => $new->id]))
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.last_id', $new->id);
    }

    public function test_polling_marks_mine_for_own_messages(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $mine = $this->say($consultation, MessageSenderRole::Client, 'Pesan saya sendiri.');

        $this->actingAs($consultation->client)
            ->getJson(route('consultation.messages.index', $consultation))
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.is_mine', true);
    }

    public function test_invalid_window_params_redirect_without_query(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->actingAs($consultation->client)->get($this->url($consultation).'?before=abc')
            ->assertRedirect(route('consultation.show', $consultation));
        $this->actingAs($consultation->client)->getJson(route('consultation.messages.index', [$consultation, 'after' => 'abc']))
            ->assertUnprocessable();
    }

    public function test_load_older_link(): void
    {
        config(['teman_arsitek.consultation.messages_page_size' => 2]);
        $consultation = Consultation::factory()->active()->create();
        $first = $this->say($consultation, MessageSenderRole::Client, 'Pesan pertama.');
        $second = $this->say($consultation, MessageSenderRole::Client, 'Pesan kedua.');
        $third = $this->say($consultation, MessageSenderRole::Client, 'Pesan ketiga.');

        $this->actingAs($consultation->client)->get($this->url($consultation))
            ->assertOk()
            ->assertSee('Muat pesan sebelumnya')
            ->assertSee('?before='.$second->id, false)
            ->assertDontSee('Pesan pertama.')
            ->assertSee('Pesan ketiga.');

        $this->actingAs($consultation->client)->get($this->url($consultation).'?before='.$second->id)
            ->assertOk()
            ->assertSee('Pesan pertama.')
            ->assertDontSee('Muat pesan sebelumnya')
            ->assertDontSee('Pesan ketiga.');
        $this->assertNotNull($third);
    }

    public function test_opening_page_marks_read(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $this->say($consultation, MessageSenderRole::Architect, 'Silakan kirim denah Anda.');
        $unread = fn () => Consultation::query()->withUnreadFor($consultation->client)->find($consultation->id)->unread_count;

        $this->assertSame(1, $unread());

        $this->actingAs($consultation->client)->get($this->url($consultation))->assertOk();

        $this->assertSame(0, $unread());
    }

    public function test_client_completes_and_review_link_absent_until_route_exists(): void
    {
        Event::fake([ConsultationCompleted::class]);
        $consultation = Consultation::factory()->active()->create();

        $this->actingAs($consultation->client)->post($this->url($consultation, '/selesaikan'))
            ->assertRedirect(route('consultation.show', $consultation))
            ->assertSessionHas('status', 'Konsultasi diselesaikan.');

        $this->assertSame(ConsultationStatus::Completed, $consultation->fresh()->status);
        Event::assertDispatchedTimes(ConsultationCompleted::class, 1);

        $this->actingAs($consultation->client)->get($this->url($consultation))
            ->assertOk()
            ->assertSee('Percakapan ditutup dan hanya bisa dibaca.')
            ->assertDontSee('Beri ulasan');

        $this->actingAs($consultation->client)->post($this->url($consultation, '/selesaikan'))
            ->assertSessionHasErrors(['status' => 'Hanya konsultasi yang sedang berlangsung yang bisa diselesaikan.']);
    }

    public function test_architect_cannot_complete_403(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->actingAs($this->architectUser($consultation))->post($this->url($consultation, '/selesaikan'))->assertForbidden();
        $this->assertSame(ConsultationStatus::Active, $consultation->fresh()->status);
    }

    public function test_other_client_cannot_complete_403(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->actingAs(User::factory()->client()->create())->post($this->url($consultation, '/selesaikan'))->assertForbidden();
        $this->assertSame(ConsultationStatus::Active, $consultation->fresh()->status);
    }

    public function test_outsiders_get_403_on_show_poll_and_send(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $otherArchitect = ArchitectProfile::factory()->verified()->create()->user;
        $outsiders = [User::factory()->client()->create(), $otherArchitect, User::factory()->admin()->create()];

        foreach ($outsiders as $outsider) {
            $this->actingAs($outsider)->get($this->url($consultation))->assertForbidden();
            $this->actingAs($outsider)->getJson($this->url($consultation, '/pesan'))->assertForbidden();
            $this->actingAs($outsider)->post($this->url($consultation, '/pesan'), ['body' => 'Saya mau ikut bicara.'])->assertForbidden();
        }

        $this->assertSame(0, $consultation->messages()->count());
    }

    public function test_quick_consultation_is_hidden_from_its_named_architect(): void
    {
        $quick = Consultation::factory()->quick()->create();

        $this->actingAs($this->architectUser($quick))->get($this->url($quick))->assertForbidden();
    }

    public function test_guest_redirected_to_login(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->get($this->url($consultation))->assertRedirect(route('login'));
        $this->post($this->url($consultation, '/pesan'), ['body' => 'Halo semuanya.'])->assertRedirect(route('login'));
        $this->post($this->url($consultation, '/selesaikan'))->assertRedirect(route('login'));
    }

    public function test_unknown_or_huge_id_returns_404(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get('/konsultasi/999999')->assertNotFound();
        $this->actingAs($client)->get('/konsultasi/99999999999999999999')->assertNotFound();
    }

    public function test_page_has_no_n_plus_one(): void
    {
        $consultation = Consultation::factory()->active()->create();
        foreach (range(1, 4) as $number) {
            $this->say($consultation, $number % 2 ? MessageSenderRole::Client : MessageSenderRole::Architect, "Pesan {$number}");
        }
        $this->say($consultation, MessageSenderRole::System, 'Catatan sistem.');
        $client = $consultation->client;
        $architect = $this->architectUser($consultation);

        Model::preventLazyLoading();

        try {
            $this->actingAs($client)->get($this->url($consultation))->assertOk();
            $this->actingAs($architect)->get($this->url($consultation))->assertOk();
            $this->actingAs($client)->getJson($this->url($consultation, '/pesan'))->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
