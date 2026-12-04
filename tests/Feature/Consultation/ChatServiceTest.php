<?php

namespace Tests\Feature\Consultation;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Events\ConsultationCompleted;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Models\ConsultationMessage;
use App\Modules\Consultation\Services\ChatService;
use App\Modules\Consultation\Services\ConsultationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ChatServiceTest extends TestCase
{
    use RefreshDatabase;

    private function chat(): ChatService
    {
        return app(ChatService::class);
    }

    private function architectUser(Consultation $consultation): User
    {
        return $consultation->architectProfile->user;
    }

    public function test_send_stores_message_with_role_and_updates_read_marker(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $message = $this->chat()->send($consultation, $this->architectUser($consultation), 'Halo, silakan jelaskan kebutuhan Anda.');

        $consultation->refresh();
        $this->assertSame(MessageSenderRole::Architect, $message->sender_role);
        $this->assertSame($this->architectUser($consultation)->id, $message->sender_id);
        $this->assertSame($message->id, $consultation->architect_last_read_message_id);
        $this->assertSame(0, $consultation->client_last_read_message_id);
        $this->assertNotNull($consultation->last_message_at);
    }

    public function test_send_only_when_active(): void
    {
        $factories = [
            Consultation::factory(),
            Consultation::factory()->awaitingPayment(),
            Consultation::factory()->completed(),
            Consultation::factory()->rejected(),
            Consultation::factory()->cancelled(),
            Consultation::factory()->quick(),
        ];

        foreach ($factories as $factory) {
            $consultation = $factory->create();

            try {
                $this->chat()->send($consultation, $consultation->client, 'Apakah masih bisa dibalas?');
                $this->fail('Pesan seharusnya ditolak untuk status '.$consultation->status->value);
            } catch (ValidationException $e) {
                $this->assertSame('Percakapan belum dibuka atau sudah ditutup.', $e->errors()['body'][0]);
            }

            $this->assertSame(0, ConsultationMessage::query()->where('consultation_id', $consultation->id)->count());
        }
    }

    public function test_send_by_non_participant_is_forbidden(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->expectException(AuthorizationException::class);

        $this->chat()->send($consultation, User::factory()->client()->create(), 'Saya bukan peserta percakapan ini.');
    }

    public function test_latest_returns_last_page_in_ascending_order_and_has_older(): void
    {
        config(['teman_arsitek.consultation.messages_page_size' => 3]);
        $consultation = Consultation::factory()->active()->create();
        $ids = [];
        foreach (range(1, 5) as $number) {
            $ids[] = $consultation->appendMessage(MessageSenderRole::Client, $consultation->client_id, "Pesan nomor {$number}")->id;
        }

        $page = $this->chat()->latest($consultation, null);

        $this->assertSame(array_slice($ids, 2), $page->pluck('id')->all());
        $this->assertTrue($this->chat()->hasOlder($consultation, $page->first()->id));

        $older = $this->chat()->latest($consultation, $page->first()->id);

        $this->assertSame(array_slice($ids, 0, 2), $older->pluck('id')->all());
        $this->assertFalse($this->chat()->hasOlder($consultation, $older->first()->id));
    }

    public function test_after_returns_newer_only(): void
    {
        config(['teman_arsitek.consultation.messages_page_size' => 2]);
        $consultation = Consultation::factory()->active()->create();
        $ids = [];
        foreach (range(1, 4) as $number) {
            $ids[] = $consultation->appendMessage(MessageSenderRole::Client, $consultation->client_id, "Pesan nomor {$number}")->id;
        }

        $this->assertSame([$ids[2], $ids[3]], $this->chat()->after($consultation, $ids[1])->pluck('id')->all());
        $this->assertSame([$ids[1], $ids[2]], $this->chat()->after($consultation, $ids[0])->pluck('id')->all());
        $this->assertTrue($this->chat()->after($consultation, $ids[3])->isEmpty());
    }

    public function test_mark_read_resets_unread_count(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $architect = $this->architectUser($consultation);
        $consultation->appendMessage(MessageSenderRole::Architect, $architect->id, 'Selamat datang.');
        $consultation->appendMessage(MessageSenderRole::Architect, $architect->id, 'Silakan mulai bertanya.');
        $before = $consultation->fresh()->updated_at;

        $unread = fn () => Consultation::query()->withUnreadFor($consultation->client)->findOrFail($consultation->id)->unread_count;

        $this->assertSame(2, $unread());

        $this->travel(5)->minutes();
        $this->chat()->markRead($consultation, $consultation->client);

        $this->assertSame(0, $unread());
        $this->assertTrue($before->equalTo($consultation->fresh()->updated_at));
        $this->assertSame(0, $consultation->fresh()->architect_last_read_message_id);
    }

    public function test_complete_and_cancel_reject_non_owner_client(): void
    {
        $other = User::factory()->client()->create();
        $service = app(ConsultationService::class);
        $active = Consultation::factory()->active()->create();
        $requested = Consultation::factory()->create();

        foreach ([fn () => $service->complete($active, $other), fn () => $service->cancel($requested, $other)] as $call) {
            try {
                $call();
                $this->fail('Klien lain seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(ConsultationStatus::Active, $active->fresh()->status);
        $this->assertSame(ConsultationStatus::Requested, $requested->fresh()->status);
    }

    public function test_complete_dispatches_event_once(): void
    {
        Event::fake([ConsultationCompleted::class]);
        $consultation = Consultation::factory()->active()->create();
        $service = app(ConsultationService::class);

        $completed = $service->complete($consultation, $consultation->client);

        $this->assertSame(ConsultationStatus::Completed, $completed->status);
        $this->assertNotNull($completed->completed_at);
        $this->assertSame(
            'Klien menandai konsultasi selesai. Percakapan ditutup.',
            ConsultationMessage::query()->where('consultation_id', $consultation->id)->latest('id')->value('body'),
        );
        Event::assertDispatchedTimes(ConsultationCompleted::class, 1);

        try {
            $service->complete($consultation, $consultation->client);
            $this->fail('Penyelesaian kedua seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame('Hanya konsultasi yang sedang berlangsung yang bisa diselesaikan.', $e->errors()['status'][0]);
        }

        Event::assertDispatchedTimes(ConsultationCompleted::class, 1);
    }
}
