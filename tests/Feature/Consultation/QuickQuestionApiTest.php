<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickQuestionApiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/consultation/quick-questions';

    private const QUESTION = 'Berapa kira-kira biaya desain rumah 100 meter persegi?';

    private function asUser(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    public function test_quota_endpoint(): void
    {
        $client = User::factory()->client()->create();
        Consultation::factory()->quick()->forClient($client)->count(2)->create();

        $this->asUser($client)->getJson(self::BASE.'/quota')
            ->assertOk()
            ->assertJsonPath('message', 'OK')
            ->assertJsonPath('data.limit', 5)
            ->assertJsonPath('data.used', 2)
            ->assertJsonPath('data.remaining', 3)
            ->assertJsonPath('data.renews_at', fn ($value) => is_string($value));
    }

    public function test_quota_endpoint_has_null_renewal_when_unused(): void
    {
        $this->asUser(User::factory()->client()->create())->getJson(self::BASE.'/quota')
            ->assertOk()
            ->assertJsonPath('data.renews_at', null);
    }

    public function test_ask_returns_201_with_system_answer(): void
    {
        $client = User::factory()->client()->create();

        $this->asUser($client)->postJson(self::BASE, ['topic' => 'cost', 'question' => self::QUESTION])
            ->assertCreated()
            ->assertJsonPath('data.type', 'quick')
            ->assertJsonPath('data.status', 'answered')
            ->assertJsonPath('data.quick_topic', 'cost')
            ->assertJsonCount(2, 'data.messages')
            ->assertJsonPath('data.messages.0.sender_role', 'client')
            ->assertJsonPath('data.messages.0.sender_name', $client->name)
            ->assertJsonPath('data.messages.1.sender_role', 'system')
            ->assertJsonPath('data.messages.1.sender_name', 'Sistem Teman Arsitek')
            ->assertJsonPath('data.messages.1.body', config('teman_arsitek.consultation.quick_answers.cost'));
    }

    public function test_ask_with_architect(): void
    {
        $client = User::factory()->client()->create();
        $profile = ArchitectProfile::factory()->verified()->create();

        $this->asUser($client)->postJson(self::BASE, ['topic' => 'cost', 'question' => self::QUESTION, 'architect_id' => $profile->id])
            ->assertCreated()
            ->assertJsonPath('data.architect.id', $profile->id);
    }

    public function test_422_on_validation_and_hidden_architect(): void
    {
        $client = User::factory()->client()->create();
        $pending = ArchitectProfile::factory()->pending()->create();

        $this->asUser($client)->postJson(self::BASE, ['question' => 'pendek'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['topic', 'question']);
        $this->asUser($client)->postJson(self::BASE, ['topic' => 'cost', 'question' => self::QUESTION, 'architect_id' => $pending->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('architect_id');
    }

    public function test_422_when_quota_exhausted(): void
    {
        $client = User::factory()->client()->create();
        Consultation::factory()->quick()->forClient($client)->count(5)->create();

        $this->asUser($client)->postJson(self::BASE, ['topic' => 'cost', 'question' => self::QUESTION])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('question');
        $this->assertSame(5, Consultation::query()->count());
    }

    public function test_401_without_token(): void
    {
        $this->getJson(self::BASE.'/quota')->assertUnauthorized();
        $this->postJson(self::BASE, [])->assertUnauthorized();
    }

    public function test_403_for_architect(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create()->user;
        $admin = User::factory()->admin()->create();

        $this->asUser($architect)->getJson(self::BASE.'/quota')->assertForbidden();
        $this->asUser($architect)->postJson(self::BASE, ['topic' => 'cost', 'question' => self::QUESTION])->assertForbidden();
        $this->asUser($admin)->getJson(self::BASE.'/quota')->assertForbidden();
    }
}
