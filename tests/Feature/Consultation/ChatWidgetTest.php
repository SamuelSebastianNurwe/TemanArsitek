<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChatWidgetTest extends TestCase
{
    use RefreshDatabase;

    private const INDEX = '/konsultasi/obrolan';

    private function architectUser(Consultation $consultation): User
    {
        return $consultation->architectProfile->user;
    }

    public function test_client_gets_open_paid_conversations_with_unread_counts(): void
    {
        $active = Consultation::factory()->active()->create(['topic' => 'Renovasi dapur']);
        $client = $active->client;
        $this->architectUser($active)->update(['name' => 'Rina Arsitek']);
        $active->appendMessage(MessageSenderRole::Architect, $this->architectUser($active)->id, 'Halo, ada yang bisa saya bantu soal dapurnya?');
        $active->appendMessage(MessageSenderRole::Architect, $this->architectUser($active)->id, 'Kirim fotonya ya.');
        $requested = Consultation::factory()->create(['client_id' => $client->id]);
        Consultation::factory()->completed()->create(['client_id' => $client->id]);
        Consultation::factory()->quick()->create(['client_id' => $client->id]);
        Consultation::factory()->active()->create();

        $response = $this->actingAs($client)->getJson(self::INDEX)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total_unread', 2);

        $first = collect($response->json('data'))->firstWhere('id', $active->id);
        $this->assertSame('Rina Arsitek', $first['counterpart']['name']);
        $this->assertSame('RA', $first['counterpart']['initials']);
        $this->assertSame('Arsitek', $first['counterpart']['role_label']);
        $this->assertSame(2, $first['unread_count']);
        $this->assertTrue($first['accepts_messages']);
        $this->assertNull($first['status_note']);
        $this->assertSame('Kirim fotonya ya.', $first['last_message']['preview']);
        $this->assertFalse($first['last_message']['is_mine']);
        $this->assertSame(route('consultation.messages.store', $active->id), $first['urls']['store']);

        $pending = collect($response->json('data'))->firstWhere('id', $requested->id);
        $this->assertFalse($pending['accepts_messages']);
        $this->assertSame('Menunggu tanggapan arsitek.', $pending['status_note']);
    }

    public function test_architect_sees_client_as_counterpart_and_only_own_conversations(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $consultation->client->update(['name' => 'Budi Klien']);
        Consultation::factory()->active()->create();
        Consultation::factory()->quick()->create(['architect_id' => $consultation->architect_id]);

        $this->actingAs($this->architectUser($consultation))->getJson(self::INDEX)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.counterpart.name', 'Budi Klien')
            ->assertJsonPath('data.0.counterpart.role_label', 'Klien')
            ->assertJsonPath('data.0.counterpart.photo_url', null);
    }

    public function test_attachment_only_message_preview_and_limit(): void
    {
        config(['teman_arsitek.consultation.widget_limit' => 2]);
        $consultation = Consultation::factory()->active()->create();
        $consultation->appendMessage(MessageSenderRole::Client, $consultation->client_id, '', [
            'attachment_path' => 'x/a.mp4', 'attachment_type' => 'video', 'attachment_name' => 'a.mp4', 'attachment_mime' => 'video/mp4', 'attachment_size' => 10,
        ]);
        $consultation->forceFill(['last_message_at' => now()->addMinute()])->save();
        Consultation::factory()->active()->count(2)->create(['client_id' => $consultation->client_id]);

        $this->actingAs($consultation->client)->getJson(self::INDEX)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $consultation->id)
            ->assertJsonPath('data.0.last_message.preview', 'Mengirim video')
            ->assertJsonPath('data.0.last_message.is_mine', true);
    }

    public function test_index_query_count_does_not_grow_with_conversations(): void
    {
        $client = User::factory()->client()->create();
        $count = function () use ($client): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($client)->getJson(self::INDEX)->assertOk();

            return count(DB::getQueryLog());
        };
        Consultation::factory()->active()->create(['client_id' => $client->id]);
        $one = $count();
        Consultation::factory()->active()->count(3)->create(['client_id' => $client->id]);

        $this->assertSame($one, $count());
    }

    public function test_access_rules(): void
    {
        $this->getJson(self::INDEX)->assertUnauthorized();
        $this->actingAs(User::factory()->admin()->create())->getJson(self::INDEX)->assertForbidden();
    }

    public function test_send_from_widget_returns_json_message(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->actingAs($consultation->client)
            ->postJson('/konsultasi/'.$consultation->id.'/pesan', ['body' => 'Dari bubble chat'])
            ->assertCreated()
            ->assertJsonPath('body', 'Dari bubble chat')
            ->assertJsonPath('is_mine', true)
            ->assertJsonPath('sender_role', 'client');
        $this->actingAs($consultation->client)
            ->postJson('/konsultasi/'.$consultation->id.'/pesan', ['body' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body' => 'Pesan tidak boleh kosong.']);
        $this->actingAs(User::factory()->client()->create())
            ->postJson('/konsultasi/'.$consultation->id.'/pesan', ['body' => 'Penyusup'])
            ->assertForbidden();

        $this->assertSame(1, $consultation->messages()->count());
    }

    public function test_widget_is_attached_to_client_and_architect_pages_only(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $marker = 'id="ta-bubble"';

        $this->actingAs($consultation->client)->get('/konsultasi')
            ->assertOk()
            ->assertSee($marker, false)
            ->assertSee('data-index-url="'.route('consultation.widget.index').'"', false)
            ->assertSee('consultation-bubble.css', false)
            ->assertSee('consultation-bubble.js', false);
        $this->actingAs($this->architectUser($consultation))->get('/arsitek/konsultasi')
            ->assertOk()
            ->assertSee($marker, false);

        $this->actingAs($consultation->client)->get('/konsultasi/'.$consultation->id)
            ->assertOk()
            ->assertDontSee($marker, false);
        $this->actingAs(User::factory()->admin()->create())->get('/admin/konsultasi')
            ->assertOk()
            ->assertDontSee($marker, false);
        Auth::logout();
        $this->get('/arsitek')->assertOk()->assertDontSee($marker, false);
    }

    public function test_widget_is_pushed_once_per_page(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $client = User::factory()->client()->create();

        $html = $this->actingAs($client)->get(route('architect.public.show', $profile->id))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'id="ta-bubble"'));
        $this->assertSame(1, substr_count($html, 'consultation-bubble.js'));
    }
}
