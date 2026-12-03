<?php

namespace Tests\Feature\Consultation;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Models\ConsultationMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ConsultationSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('consultations', [
            'id', 'type', 'status', 'client_id', 'architect_id', 'service_id', 'package_name', 'price',
            'topic', 'quick_topic', 'rejection_reason', 'responded_at', 'paid_at', 'started_at',
            'completed_at', 'cancelled_at', 'last_message_at', 'client_last_read_message_id',
            'architect_last_read_message_id', 'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumns('consultation_messages', [
            'id', 'consultation_id', 'sender_id', 'sender_role', 'body', 'created_at', 'updated_at',
        ]));
    }

    public function test_factory_defaults_to_paid_requested_with_snapshot(): void
    {
        $consultation = Consultation::factory()->create();

        $this->assertSame(ConsultationStatus::Requested, $consultation->status);
        $this->assertSame($consultation->architect_id, $consultation->servicePackage->architect_id);
        $this->assertSame($consultation->servicePackage->name, $consultation->package_name);
        $this->assertSame($consultation->servicePackage->price_min, $consultation->price);
        $this->assertSame('Rp 250.000', $consultation->priceLabel());
        $this->assertSame(125_000, $consultation->downPayment());
    }

    public function test_deleting_consultation_cascades_messages(): void
    {
        $consultation = Consultation::factory()->create();
        ConsultationMessage::factory()->create(['consultation_id' => $consultation->id]);

        $consultation->delete();

        $this->assertSame(0, ConsultationMessage::count());
    }

    public function test_deleting_service_package_keeps_consultation_with_snapshot(): void
    {
        $consultation = Consultation::factory()->create();
        $name = $consultation->package_name;
        $price = $consultation->price;

        $consultation->servicePackage->delete();
        $consultation->refresh();

        $this->assertNull($consultation->service_id);
        $this->assertSame($name, $consultation->package_name);
        $this->assertSame($price, $consultation->price);
    }

    public function test_open_scope_and_status_helpers(): void
    {
        $open = [
            Consultation::factory()->create(),
            Consultation::factory()->awaitingPayment()->create(),
            Consultation::factory()->active()->create(),
        ];
        $closed = [
            Consultation::factory()->completed()->create(),
            Consultation::factory()->rejected()->create(),
            Consultation::factory()->cancelled()->create(),
            Consultation::factory()->quick()->create(),
        ];

        $ids = Consultation::open()->pluck('id')->all();

        foreach ($open as $consultation) {
            $this->assertContains($consultation->id, $ids);
            $this->assertTrue($consultation->status->isOpen());
        }
        foreach ($closed as $consultation) {
            $this->assertNotContains($consultation->id, $ids);
            $this->assertFalse($consultation->status->isOpen());
        }
        $this->assertTrue(Consultation::factory()->active()->make()->status->acceptsMessages());
        $this->assertFalse(Consultation::factory()->awaitingPayment()->make()->status->acceptsMessages());
    }

    public function test_is_participant(): void
    {
        $consultation = Consultation::factory()->create();
        $architectUser = $consultation->architectProfile->user;

        $this->assertTrue($consultation->isParticipant($consultation->client));
        $this->assertTrue($consultation->isParticipant($architectUser));
        $this->assertFalse($consultation->isParticipant(User::factory()->client()->create()));
        $this->assertFalse($consultation->isParticipant(ArchitectProfile::factory()->verified()->create()->user));
        $this->assertFalse($consultation->isParticipant(User::factory()->admin()->create()));

        $quick = Consultation::factory()->quick()->forArchitect($consultation->architectProfile)->create();
        $this->assertTrue($quick->isParticipant($quick->client));
        $this->assertFalse($quick->isParticipant($architectUser));
    }

    public function test_viewer_role(): void
    {
        $consultation = Consultation::factory()->create();

        $this->assertSame(MessageSenderRole::Client, $consultation->viewerRole($consultation->client));
        $this->assertSame(MessageSenderRole::Architect, $consultation->viewerRole($consultation->architectProfile->user));
        $this->assertNull($consultation->viewerRole(User::factory()->admin()->create()));
    }

    public function test_unread_count_per_viewer(): void
    {
        $consultation = Consultation::factory()->active()->create();
        $architect = [];
        for ($i = 0; $i < 3; $i++) {
            $architect[] = ConsultationMessage::factory()->fromArchitect()->create(['consultation_id' => $consultation->id]);
        }
        ConsultationMessage::factory()->fromSystem()->create(['consultation_id' => $consultation->id]);
        ConsultationMessage::factory()->count(2)->create(['consultation_id' => $consultation->id]);

        $consultation->forceFill(['client_last_read_message_id' => $architect[0]->id])->save();

        $forClient = Consultation::query()->withUnreadFor($consultation->client)->find($consultation->id);
        $forArchitect = Consultation::query()->withUnreadFor($consultation->architectProfile->user)->find($consultation->id);

        $this->assertSame(3, (int) $forClient->unread_count);
        $this->assertSame(3, (int) $forArchitect->unread_count);
    }

    public function test_client_and_architect_scopes(): void
    {
        $consultation = Consultation::factory()->create();
        $quick = Consultation::factory()->quick()->forArchitect($consultation->architectProfile)->create();

        $this->assertEqualsCanonicalizing(
            [$consultation->id],
            Consultation::forArchitect($consultation->architectProfile)->pluck('id')->all(),
        );
        $this->assertSame([$consultation->id], Consultation::forClient($consultation->client)->pluck('id')->all());
        $this->assertSame([$quick->id], Consultation::quick()->pluck('id')->all());
        $this->assertSame([$consultation->id], Consultation::paid()->pluck('id')->all());
        $this->assertInstanceOf(ServicePackage::class, $consultation->servicePackage);
    }
}
