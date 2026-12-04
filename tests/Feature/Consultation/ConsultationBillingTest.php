<?php

namespace Tests\Feature\Consultation;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Contracts\ConsultationBilling;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Events\ConsultationAnswered;
use App\Modules\Consultation\Events\ConsultationRequested;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Services\ConsultationBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ConsultationBillingTest extends TestCase
{
    use RefreshDatabase;

    private function billing(): ConsultationBilling
    {
        return app(ConsultationBilling::class);
    }

    public function test_contract_is_bound(): void
    {
        $this->assertInstanceOf(ConsultationBillingService::class, $this->billing());
        $this->assertSame($this->billing(), app(ConsultationBilling::class));
    }

    public function test_find_awaiting_payment_returns_only_that_status(): void
    {
        $awaiting = Consultation::factory()->awaitingPayment()->create();
        $active = Consultation::factory()->active()->create();
        $quick = Consultation::factory()->quick()->create();

        $this->assertTrue($this->billing()->findAwaitingPayment($awaiting->id)->is($awaiting));
        $this->assertNull($this->billing()->findAwaitingPayment($active->id));
        $this->assertNull($this->billing()->findAwaitingPayment($quick->id));
        $this->assertNull($this->billing()->findAwaitingPayment(PHP_INT_MAX));
    }

    public function test_mark_paid_activates_and_adds_system_message(): void
    {
        Event::fake([ConsultationRequested::class, ConsultationAnswered::class]);
        $consultation = Consultation::factory()->awaitingPayment()->create();

        $paid = $this->billing()->markPaid($consultation->id);

        $this->assertSame(ConsultationStatus::Active, $paid->status);
        $this->assertNotNull($paid->paid_at);
        $this->assertNotNull($paid->started_at);
        $message = $paid->messages()->first();
        $this->assertSame(MessageSenderRole::System, $message->sender_role);
        $this->assertSame('Pembayaran DP terverifikasi. Percakapan dibuka.', $message->body);
        Event::assertNotDispatched(ConsultationRequested::class);
        Event::assertNotDispatched(ConsultationAnswered::class);
    }

    public function test_mark_paid_twice_fails_without_second_message(): void
    {
        $consultation = Consultation::factory()->awaitingPayment()->create();
        $this->billing()->markPaid($consultation->id);

        try {
            $this->billing()->markPaid($consultation->id);
            $this->fail('Seharusnya gagal.');
        } catch (ValidationException $exception) {
            $this->assertSame('Konsultasi ini tidak sedang menunggu pembayaran.', $exception->errors()['status'][0]);
        }

        $this->assertSame(1, $consultation->messages()->count());
    }

    public function test_find_paid_ignores_quick_questions(): void
    {
        $awaiting = Consultation::factory()->awaitingPayment()->create();
        $completed = Consultation::factory()->completed()->create();
        $quick = Consultation::factory()->quick()->create();

        $this->assertTrue($this->billing()->findPaid($awaiting->id)->is($awaiting));
        $this->assertTrue($this->billing()->findPaid($completed->id)->is($completed));
        $this->assertNull($this->billing()->findPaid($quick->id));
        $this->assertNull($this->billing()->findPaid(PHP_INT_MAX));
    }

    public function test_billable_for_client(): void
    {
        $client = User::factory()->client()->create();
        $awaiting = Consultation::factory()->forClient($client)->awaitingPayment()->create();
        $completed = Consultation::factory()->forClient($client)->completed()->create();
        Consultation::factory()->forClient($client)->active()->create();
        Consultation::factory()->forClient($client)->rejected()->create();
        Consultation::factory()->forClient($client)->quick()->create();
        Consultation::factory()->awaitingPayment()->create();

        $billable = $this->billing()->billableForClient($client);

        $this->assertSame([$awaiting->id, $completed->id], $billable->pluck('id')->all());
        $this->assertTrue($billable->every(fn (Consultation $c) => $c->relationLoaded('architectProfile') && $c->architectProfile->relationLoaded('user')));
    }

    public function test_down_payment_is_half_of_price(): void
    {
        $this->assertSame(125000, Consultation::factory()->make(['price' => 250000])->downPayment());
        $this->assertSame(125000, Consultation::factory()->make(['price' => 250001])->downPayment());
        $this->assertNull(Consultation::factory()->make(['price' => null])->downPayment());
    }
}
