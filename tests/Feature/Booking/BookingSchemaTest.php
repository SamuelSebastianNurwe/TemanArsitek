<?php

namespace Tests\Feature\Booking;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Support\BookingCode;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class BookingSchemaTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'app/Modules/Booking/database/migrations/2026_12_04_200000_create_bookings_table.php';

    public function test_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('bookings', [
            'id', 'client_id', 'architect_id', 'service_id', 'design_id',
            'package_name', 'package_price_label', 'design_title', 'status',
            'site_location', 'land_area', 'building_area', 'budget', 'requirements',
            'offer_amount', 'offer_scope', 'offer_duration_days',
            'rejection_reason', 'cancellation_reason', 'revision_note', 'dispute_reason', 'dispute_resolution',
            'cancelled_by', 'disputed_by', 'dispute_resolved_by',
            'status_before_dispute', 'dispute_outcome',
            'responded_at', 'offer_accepted_at', 'started_at', 'completion_requested_at',
            'settlement_paid_at', 'completion_confirmed_at', 'completed_at', 'cancelled_at',
            'disputed_at', 'dispute_resolved_at', 'created_at', 'updated_at',
        ]));
    }

    public function test_default_status_is_pending_with_factory_snapshot(): void
    {
        $booking = Booking::factory()->create();

        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
        $this->assertSame($booking->servicePackage->name, $booking->package_name);
        $this->assertSame($booking->servicePackage->priceLabel(), $booking->package_price_label);
        $this->assertSame($booking->architect_id, $booking->servicePackage->architect_id);
    }

    public function test_snapshot_survives_package_and_design_deletion(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create();
        $design = Design::factory()->create(['architect_id' => $architect->id]);
        $booking = Booking::factory()->forArchitect($architect)->withDesign($design)->create();
        $packageName = $booking->package_name;
        $designTitle = $booking->design_title;

        $this->assertSame($design->title, $designTitle);

        ServicePackage::query()->whereKey($booking->service_id)->delete();
        $design->delete();

        $booking->refresh();
        $this->assertNull($booking->service_id);
        $this->assertNull($booking->design_id);
        $this->assertSame($packageName, $booking->package_name);
        $this->assertSame($designTitle, $booking->design_title);
    }

    public function test_client_and_architect_cannot_be_deleted_while_booked(): void
    {
        $booking = Booking::factory()->create();

        try {
            $booking->client()->first()->delete();
            $this->fail('Klien yang masih punya pesanan tidak boleh terhapus.');
        } catch (QueryException) {
            $this->assertDatabaseHas('bookings', ['id' => $booking->id]);
        }

        $this->expectException(QueryException::class);

        $booking->architectProfile()->first()->delete();
    }

    public function test_for_architect_state_repoints_package_to_that_architect(): void
    {
        $architect = ArchitectProfile::factory()->verified()->create();

        $booking = Booking::factory()->forArchitect($architect)->create();

        $this->assertSame($architect->id, $booking->architect_id);
        $this->assertSame($architect->id, $booking->servicePackage->architect_id);
        $this->assertSame($booking->servicePackage->name, $booking->package_name);
    }

    public function test_scopes_and_participant(): void
    {
        $client = User::factory()->client()->create();
        $architect = ArchitectProfile::factory()->verified()->create();
        $mine = Booking::factory()->forClient($client)->forArchitect($architect)->create();
        $closed = Booking::factory()->forClient($client)->cancelled()->create();
        $other = Booking::factory()->inProgress()->create();

        $this->assertEqualsCanonicalizing([$mine->id, $closed->id], Booking::forClient($client)->pluck('id')->all());
        $this->assertSame([$mine->id], Booking::forArchitect($architect)->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$mine->id, $other->id], Booking::open()->pluck('id')->all());
        $this->assertSame([$other->id], Booking::withStatus(BookingStatus::InProgress, BookingStatus::Disputed)->pluck('id')->all());

        $this->assertTrue($mine->isParticipant($client));
        $this->assertTrue($mine->isParticipant($architect->user));
        $this->assertFalse($mine->isParticipant(User::factory()->client()->create()));
        $this->assertFalse($mine->isParticipant(ArchitectProfile::factory()->verified()->create()->user));
        $this->assertFalse($mine->isParticipant(User::factory()->admin()->create()));
    }

    public function test_code_is_zero_padded(): void
    {
        $booking = Booking::factory()->make();
        $booking->id = 12;

        $this->assertSame('PSN-000012', $booking->code());
        $this->assertSame('PSN-000012', BookingCode::for(12));
    }

    public function test_move_to_rejects_illegal_transition(): void
    {
        $booking = Booking::factory()->create();

        try {
            $booking->moveTo(BookingStatus::Completed);
            $this->fail('Transisi tidak sah harus ditolak.');
        } catch (LogicException) {
            $this->assertSame(BookingStatus::Pending, $booking->status);
        }

        $booking->moveTo(BookingStatus::Offered);

        $this->assertSame(BookingStatus::Offered, $booking->status);
    }

    public function test_offer_label(): void
    {
        $this->assertNull(Booking::factory()->make()->offerLabel());
        $this->assertSame('Rp 18.000.000', Booking::factory()->offered()->make()->offerLabel());
    }

    public function test_every_factory_state_creates_a_consistent_row(): void
    {
        $this->assertSame(BookingStatus::Offered, Booking::factory()->offered()->create()->status);
        $this->assertNotNull(Booking::factory()->rejected()->create()->rejection_reason);
        $this->assertNotNull(Booking::factory()->awaitingDownPayment()->create()->offer_accepted_at);
        $this->assertNotNull(Booking::factory()->inProgress()->create()->started_at);
        $this->assertNotNull(Booking::factory()->awaitingConfirmation()->create()->settlement_paid_at);
        $this->assertNull(Booking::factory()->awaitingSettlement()->create()->settlement_paid_at);
        $this->assertNotNull(Booking::factory()->completed()->create()->completed_at);
        $this->assertNotNull(Booking::factory()->cancelled()->create()->cancelled_at);

        $disputed = Booking::factory()->disputed(BookingStatus::AwaitingSettlement)->create();
        $this->assertSame(BookingStatus::Disputed, $disputed->status);
        $this->assertSame(BookingStatus::AwaitingSettlement, $disputed->status_before_dispute);
        $this->assertNotNull($disputed->disputed_at);
        $this->assertNotNull($disputed->disputed_by);
    }

    public function test_cancelled_and_disputed_states_use_the_booking_client_without_extra_users(): void
    {
        $client = User::factory()->client()->create();
        $architect = ArchitectProfile::factory()->verified()->create();
        $before = User::query()->count();

        $cancelled = Booking::factory()->forClient($client)->forArchitect($architect)->cancelled()->create();
        $disputed = Booking::factory()->forClient($client)->forArchitect($architect)
            ->disputed(BookingStatus::AwaitingConfirmation)->create();

        $this->assertSame($client->id, $cancelled->cancelled_by);
        $this->assertSame($client->id, $disputed->disputed_by);
        $this->assertNotNull($disputed->settlement_paid_at);
        $this->assertSame($before, User::query()->count());

        $defaults = Booking::factory()->cancelled()->create();
        $this->assertSame($defaults->client_id, $defaults->cancelled_by);
    }

    public function test_migration_is_reversible(): void
    {
        $migration = require base_path(self::MIGRATION);

        $migration->down();
        $this->assertFalse(Schema::hasTable('bookings'));

        $migration->up();
        $this->assertTrue(Schema::hasTable('bookings'));
    }
}
