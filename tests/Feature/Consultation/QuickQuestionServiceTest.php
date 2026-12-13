<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\ConsultationType;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Enums\QuickTopic;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Services\QuickQuestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class QuickQuestionServiceTest extends TestCase
{
    use RefreshDatabase;

    private const QUESTION = 'Berapa kira-kira biaya desain rumah 100 meter persegi?';

    private function service(): QuickQuestionService
    {
        return app(QuickQuestionService::class);
    }

    public function test_ask_creates_answered_quick_consultation_with_two_messages(): void
    {
        $client = User::factory()->client()->create();

        $consultation = $this->service()->ask($client, QuickTopic::Cost, self::QUESTION, null);

        $this->assertSame(ConsultationType::Quick, $consultation->type);
        $this->assertSame(ConsultationStatus::Answered, $consultation->status);
        $this->assertSame(QuickTopic::Cost, $consultation->quick_topic);
        $this->assertSame(self::QUESTION, $consultation->topic);
        $this->assertNull($consultation->architect_id);

        $messages = $consultation->messages;
        $this->assertCount(2, $messages);
        $this->assertSame(MessageSenderRole::Client, $messages[0]->sender_role);
        $this->assertSame($client->id, $messages[0]->sender_id);
        $this->assertSame(self::QUESTION, $messages[0]->body);
        $this->assertSame(MessageSenderRole::System, $messages[1]->sender_role);
        $this->assertNull($messages[1]->sender_id);
        $this->assertSame(config('teman_arsitek.consultation.quick_answers.cost'), $messages[1]->body);
        $this->assertSame($messages[1]->id, $consultation->client_last_read_message_id);
        $this->assertNotNull($consultation->last_message_at);
    }

    public function test_topic_is_truncated_to_configured_length(): void
    {
        $client = User::factory()->client()->create();
        $long = str_repeat('a', 400);

        $consultation = $this->service()->ask($client, QuickTopic::Other, $long, null);

        $this->assertSame(150, mb_strlen($consultation->topic));
    }

    public function test_answer_adds_paid_consultation_call_to_action(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $profile->user->update(['name' => 'Budi Santoso']);
        ServicePackage::factory()->consultation()->create(['architect_id' => $profile->id, 'price_min' => 250000]);
        ServicePackage::factory()->consultation()->create(['architect_id' => $profile->id, 'price_min' => 400000]);
        ServicePackage::factory()->consultation()->inactive()->create(['architect_id' => $profile->id, 'price_min' => 100000]);

        $answer = $this->service()->answerFor(QuickTopic::Cost, $profile);

        $this->assertStringContainsString(config('teman_arsitek.consultation.quick_answers.cost'), $answer);
        $this->assertStringContainsString("\nIngin jawaban langsung dari Budi Santoso? Ajukan konsultasi berbayar mulai Rp 250.000.", $answer);
    }

    public function test_payment_answer_uses_configured_percent(): void
    {
        config(['teman_arsitek.payment.down_payment_percent' => 30]);

        $answer = $this->service()->answerFor(QuickTopic::Payment, null);

        $this->assertStringContainsString('DP 30%', $answer);
        $this->assertStringContainsString('pelunasan 70%', $answer);
        $this->assertStringNotContainsString(':dp', $answer);
        $this->assertStringNotContainsString(':settlement', $answer);
    }

    public function test_no_call_to_action_without_active_consultation_package(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        ServicePackage::factory()->create(['architect_id' => $profile->id]);

        $this->assertSame(
            config('teman_arsitek.consultation.quick_answers.permit'),
            $this->service()->answerFor(QuickTopic::Permit, $profile),
        );
        $this->assertSame(
            config('teman_arsitek.consultation.quick_answers.permit'),
            $this->service()->answerFor(QuickTopic::Permit, null),
        );
    }

    public function test_quota_counts_only_own_quick_questions_in_period(): void
    {
        $client = User::factory()->client()->create();
        Consultation::factory()->quick()->forClient($client)->create();
        Consultation::factory()->quick()->forClient($client)->create(['created_at' => now()->subDays(31)]);
        Consultation::factory()->forClient($client)->create();
        Consultation::factory()->quick()->create();

        $quota = $this->service()->quotaFor($client);

        $this->assertSame(5, $quota->limit);
        $this->assertSame(1, $quota->used);
        $this->assertSame(4, $quota->remaining);
        $this->assertFalse($quota->isExhausted());
        $this->assertNotNull($quota->renewsAt);
    }

    public function test_quota_without_questions_has_no_renewal_date(): void
    {
        $quota = $this->service()->quotaFor(User::factory()->client()->create());

        $this->assertSame(0, $quota->used);
        $this->assertNull($quota->renewsAt);
    }

    public function test_sixth_question_is_rejected_with_renew_date(): void
    {
        config(['teman_arsitek.consultation.quick_limit' => 5]);
        $client = User::factory()->client()->create();
        $this->travelTo(now()->setDate(2026, 1, 10)->setTime(8, 30));

        for ($i = 0; $i < 5; $i++) {
            $this->service()->ask($client, QuickTopic::Other, self::QUESTION, null);
        }

        try {
            $this->service()->ask($client, QuickTopic::Other, self::QUESTION, null);
            $this->fail('Pertanyaan ke-6 seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Kuota Tanya Singkat Anda habis. Kuota pulih pada 09 Februari 2026 15:30 WIB.', $e->errors()['question'][0]);
        }

        $this->assertSame(5, Consultation::query()->quick()->count());
    }

    public function test_quota_recovers_after_period(): void
    {
        $client = User::factory()->client()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->service()->ask($client, QuickTopic::Other, self::QUESTION, null);
        }

        $this->travel(31)->days();

        $this->assertSame(5, $this->service()->quotaFor($client)->remaining);
        $this->service()->ask($client, QuickTopic::Other, self::QUESTION, null);
        $this->assertSame(4, $this->service()->quotaFor($client)->remaining);
    }

    public function test_non_visible_architect_is_rejected(): void
    {
        $client = User::factory()->client()->create();
        $pending = ArchitectProfile::factory()->pending()->create();

        try {
            $this->service()->ask($client, QuickTopic::Cost, self::QUESTION, $pending);
            $this->fail('Arsitek tidak publik seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame('Arsitek tidak ditemukan.', $e->errors()['architect_id'][0]);
        }

        $this->assertSame(0, Consultation::query()->count());
    }
}
