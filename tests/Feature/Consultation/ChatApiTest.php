<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/consultation/consultations';

    private function asUser(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    private function architectUser(Consultation $consultation): User
    {
        return $consultation->architectProfile->user;
    }

    public function test_show_marks_read(): void
    {
        config(['teman_arsitek.consultation.messages_page_size' => 2]);
        $consultation = Consultation::factory()->active()->create();
        foreach (range(1, 3) as $number) {
            $consultation->appendMessage(MessageSenderRole::Architect, $this->architectUser($consultation)->id, "Pesan {$number}");
        }

        $this->asUser($consultation->client)->getJson(self::BASE.'/'.$consultation->id)
            ->assertOk()
            ->assertJsonPath('data.id', $consultation->id)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonCount(2, 'data.messages')
            ->assertJsonPath('data.messages.1.body', 'Pesan 3')
            ->assertJsonPath('data.messages.1.is_mine', false);

        $this->assertSame(0, Consultation::query()->withUnreadFor($consultation->client)->find($consultation->id)->unread_count);
    }

    public function test_messages_after_and_before(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $ids = [];
        foreach (range(1, 4) as $number) {
            $ids[] = $consultation->appendMessage(MessageSenderRole::Client, $consultation->client_id, "Pesan {$number}")->id;
        }

        $this->asUser($consultation->client)->getJson(self::BASE.'/'.$consultation->id.'/messages?after='.$ids[1])
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $ids[2])
            ->assertJsonPath('data.0.is_mine', true)
            ->assertJsonPath('meta.last_id', $ids[3])
            ->assertJsonPath('meta.accepts_messages', true);

        $this->asUser($consultation->client)->getJson(self::BASE.'/'.$consultation->id.'/messages?before='.$ids[2])
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $ids[0]);

        $this->asUser($consultation->client)->getJson(self::BASE.'/'.$consultation->id.'/messages?after=abc')->assertUnprocessable();
    }

    public function test_send_201_and_422_when_not_active(): void
    {
        $active = Consultation::factory()->active()->create();

        $this->asUser($this->architectUser($active))->postJson(self::BASE.'/'.$active->id.'/messages', ['body' => 'Halo, ada yang bisa dibantu?'])
            ->assertCreated()
            ->assertJsonPath('sender_role', 'architect')
            ->assertJsonPath('body', 'Halo, ada yang bisa dibantu?')
            ->assertJsonPath('is_mine', true);

        $this->asUser($active->client)->postJson(self::BASE.'/'.$active->id.'/messages', ['body' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $closed = Consultation::factory()->completed()->create();
        $this->asUser($closed->client)->postJson(self::BASE.'/'.$closed->id.'/messages', ['body' => 'Apakah masih bisa?'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.body.0', 'Percakapan belum dibuka atau sudah ditutup.');
    }

    public function test_complete(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->asUser($this->architectUser($consultation))->postJson(self::BASE.'/'.$consultation->id.'/complete')->assertForbidden();

        $this->asUser($consultation->client)->postJson(self::BASE.'/'.$consultation->id.'/complete')
            ->assertOk()
            ->assertJsonPath('message', 'Konsultasi diselesaikan.')
            ->assertJsonPath('data.status', 'completed');

        $this->assertSame(ConsultationStatus::Completed, $consultation->fresh()->status);

        $this->asUser($consultation->client)->postJson(self::BASE.'/'.$consultation->id.'/complete')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_401_without_token(): void
    {
        $consultation = Consultation::factory()->active()->create();

        $this->getJson(self::BASE.'/'.$consultation->id)->assertUnauthorized();
        $this->getJson(self::BASE.'/'.$consultation->id.'/messages')->assertUnauthorized();
        $this->postJson(self::BASE.'/'.$consultation->id.'/messages', ['body' => 'Halo'])->assertUnauthorized();
        $this->postJson(self::BASE.'/'.$consultation->id.'/complete')->assertUnauthorized();
    }

    public function test_403_for_outsiders(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $outsiders = [User::factory()->client()->create(), ArchitectProfile::factory()->verified()->create()->user, User::factory()->admin()->create()];

        foreach ($outsiders as $outsider) {
            $this->asUser($outsider)->getJson(self::BASE.'/'.$consultation->id)->assertForbidden();
            $this->asUser($outsider)->getJson(self::BASE.'/'.$consultation->id.'/messages')->assertForbidden();
            $this->asUser($outsider)->postJson(self::BASE.'/'.$consultation->id.'/messages', ['body' => 'Halo semuanya.'])->assertForbidden();
            $this->asUser($outsider)->postJson(self::BASE.'/'.$consultation->id.'/complete')->assertForbidden();
        }

        $this->assertSame(0, $consultation->messages()->count());
        $this->assertSame(ConsultationStatus::Active, $consultation->fresh()->status);
    }
}
