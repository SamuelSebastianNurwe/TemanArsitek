<?php

namespace Tests\Feature\Consultation;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Models\ConsultationMessage;
use App\Modules\Consultation\Services\ChatService;
use App\Modules\Consultation\Support\ChatTimeline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ChatBubbleLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function architectUser(Consultation $consultation): User
    {
        return $consultation->architectProfile->user;
    }

    private function sayAt(Consultation $consultation, MessageSenderRole $role, string $body, string $at): ConsultationMessage
    {
        Carbon::setTestNow($at);
        $senderId = match ($role) {
            MessageSenderRole::Client => $consultation->client_id,
            MessageSenderRole::Architect => $this->architectUser($consultation)->id,
            MessageSenderRole::System => null,
        };

        return $consultation->appendMessage($role, $senderId, $body);
    }

    /**
     * @return list<string>
     */
    private function positions(Consultation $consultation): array
    {
        $items = ChatTimeline::build($consultation->messages()->orderBy('id')->get());

        return array_values(array_map(
            fn (array $item) => $item['type'] === 'day' ? 'day:'.$item['label'] : $item['position'],
            $items,
        ));
    }

    public function test_consecutive_messages_are_grouped_within_gap_and_split_by_sender_day_and_system(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $this->sayAt($consultation, MessageSenderRole::Client, 'Halo', '2026-12-10 09:00:00');
        $this->sayAt($consultation, MessageSenderRole::Client, 'Saya mau tanya', '2026-12-10 09:01:00');
        $this->sayAt($consultation, MessageSenderRole::Client, 'soal dapur', '2026-12-10 09:02:00');
        $this->sayAt($consultation, MessageSenderRole::Client, 'Masih di sana?', '2026-12-10 09:30:00');
        $this->sayAt($consultation, MessageSenderRole::Architect, 'Ya, silakan', '2026-12-10 09:31:00');
        $this->sayAt($consultation, MessageSenderRole::System, 'Pembayaran diverifikasi.', '2026-12-10 09:32:00');
        $this->sayAt($consultation, MessageSenderRole::System, 'Percakapan dibuka.', '2026-12-10 09:32:30');
        $this->sayAt($consultation, MessageSenderRole::Architect, 'Besoknya', '2026-12-11 08:00:00');
        Carbon::setTestNow('2026-12-11 12:00:00');

        $this->assertSame([
            'day:Kemarin', 'first', 'middle', 'last', 'single', 'single', 'single', 'single',
            'day:Hari ini', 'single',
        ], $this->positions($consultation));
    }

    public function test_page_renders_bubble_groups_day_divider_and_avatar_only_at_group_end(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $this->architectUser($consultation)->update(['name' => 'Rina Arsitek']);
        $this->sayAt($consultation, MessageSenderRole::Architect, 'Pesan satu', '2026-12-12 10:00:00');
        $this->sayAt($consultation, MessageSenderRole::Architect, 'Pesan dua', '2026-12-12 10:01:00');
        Carbon::setTestNow('2026-12-12 11:00:00');

        $html = $this->actingAs($consultation->client)->get('/konsultasi/'.$consultation->id)
            ->assertOk()
            ->assertSee('class="chat-day"', false)
            ->assertSee('Hari ini')
            ->assertSee('chat-message--other chat-message--first', false)
            ->assertSee('chat-message--other chat-message--last', false)
            ->assertSee('data-group-gap="300"', false)
            ->assertSee('id="chat-avatar-template"', false)
            ->assertSee('class="chat-composer"', false)
            ->getContent();

        $list = substr($html, strpos($html, 'class="chat-list"'), strpos($html, 'id="chat-avatar-template"') - strpos($html, 'class="chat-list"'));
        $this->assertSame(1, substr_count($list, 'class="avatar '), 'Avatar hanya pada gelembung terakhir kelompok.');
        $this->assertSame(1, substr_count($list, 'class="chat-message__time"'), 'Waktu hanya pada gelembung terakhir kelompok.');
    }

    public function test_receipt_shows_sent_then_seen_after_counterpart_reads(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $mine = app(ChatService::class)->send($consultation, $consultation->client, 'Sudah saya kirim denahnya.');
        $url = '/konsultasi/'.$consultation->id;

        $this->actingAs($consultation->client)->get($url)
            ->assertSee('data-receipt-id="'.$mine->id.'"', false)
            ->assertSee('Terkirim')
            ->assertDontSee('Dilihat');
        $this->actingAs($consultation->client)->getJson($url.'/pesan?after='.$mine->id)
            ->assertJsonPath('meta.counterpart_read_id', 0);

        $this->actingAs($this->architectUser($consultation))->get($url)->assertOk();

        $this->actingAs($consultation->client)->get($url)
            ->assertSee('chat-receipt--seen', false)
            ->assertSee('Dilihat');
        $this->actingAs($consultation->client)->getJson($url.'/pesan?after='.$mine->id)
            ->assertJsonPath('meta.counterpart_read_id', $mine->id);
    }

    public function test_polling_payload_carries_grouping_fields(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $message = $this->sayAt($consultation, MessageSenderRole::Architect, 'Halo klien', '2026-12-13 08:15:00');
        Carbon::setTestNow('2026-12-13 09:00:00');

        $this->actingAs($consultation->client)->getJson('/konsultasi/'.$consultation->id.'/pesan?after=0')
            ->assertOk()
            ->assertJsonPath('data.0.sender_key', 'architect:'.$message->sender_id)
            ->assertJsonPath('data.0.time_label', '15:15')
            ->assertJsonPath('data.0.day', '2026-12-13')
            ->assertJsonPath('data.0.day_label', 'Hari ini');
    }

    public function test_times_are_shown_in_wib_and_day_follows_wib_midnight(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $this->sayAt($consultation, MessageSenderRole::Architect, 'Malam', '2026-12-12 16:30:00');
        $this->sayAt($consultation, MessageSenderRole::Architect, 'Lewat tengah malam WIB', '2026-12-12 17:10:00');
        Carbon::setTestNow('2026-12-13 03:00:00');

        $this->actingAs($consultation->client)->get('/konsultasi/'.$consultation->id)
            ->assertSee('23:30')
            ->assertSee('00:10')
            ->assertSee('Kemarin')
            ->assertSee('Hari ini')
            ->assertSee('13 Des 2026, 00:10 WIB');
    }

    public function test_closed_chat_shows_note_instead_of_composer(): void
    {
        $consultation = Consultation::factory()->completed()->create();

        $this->actingAs($consultation->client)->get('/konsultasi/'.$consultation->id)
            ->assertSee('Percakapan tidak menerima pesan baru.')
            ->assertDontSee('class="chat-composer"', false)
            ->assertSee('Belum ada pesan.');
    }
}
