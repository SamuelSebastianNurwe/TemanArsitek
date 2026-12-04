<?php

namespace Tests\Feature\Booking;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Booking\Models\Booking;
use App\Modules\Engagement\Models\Review;
use App\Modules\Engagement\Services\ReviewEligibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingReviewEligibilityTest extends TestCase
{
    use RefreshDatabase;

    private const COMMENT = 'Hasil gambar kerja rapi dan tepat waktu.';

    private const MESSAGE = 'Ulasan hanya bisa diberikan setelah Anda menyelesaikan konsultasi berbayar atau pesanan dengan arsitek ini.';

    private function url(ArchitectProfile|int $architect, string $suffix = ''): string
    {
        $id = $architect instanceof ArchitectProfile ? $architect->id : $architect;

        return "/arsitek/{$id}/ulasan{$suffix}";
    }

    public function test_completed_booking_allows_review(): void
    {
        $booking = Booking::factory()->completed()->create();

        $this->assertTrue(app(ReviewEligibility::class)->canWrite($booking->client, $booking->architectProfile));

        $this->actingAs($booking->client)->get($this->url($booking->architect_id, '/tulis'))->assertOk();
        $this->actingAs($booking->client)->put($this->url($booking->architect_id), ['rating' => 5, 'comment' => self::COMMENT])
            ->assertRedirect();

        $review = Review::query()->sole();
        $this->assertSame($booking->client_id, $review->client_id);
        $this->assertSame($booking->architect_id, $review->architect_id);
        $this->assertSame(5, $review->rating);
    }

    public function test_in_progress_or_other_architect_does_not(): void
    {
        $inProgress = Booking::factory()->inProgress()->create();
        $completed = Booking::factory()->completed()->create();
        $other = ArchitectProfile::factory()->verified()->create();

        $this->actingAs($inProgress->client)->get($this->url($inProgress->architect_id, '/tulis'))
            ->assertForbidden()->assertSee('atau pesanan');

        $this->actingAs($completed->client)->get($this->url($other, '/tulis'))
            ->assertForbidden()->assertSee('atau pesanan');

        $this->actingAs($completed->client)->put($this->url($other), ['rating' => 5, 'comment' => self::COMMENT])
            ->assertForbidden();
        $this->assertSame(0, Review::query()->count());
    }

    public function test_other_client_with_completed_booking_does_not(): void
    {
        $completed = Booking::factory()->completed()->create();
        $stranger = Booking::factory()->inProgress()->create();

        $this->assertFalse(app(ReviewEligibility::class)->canWrite($stranger->client, $completed->architectProfile));
    }

    public function test_deny_message_mentions_completed_order(): void
    {
        $this->assertSame(self::MESSAGE, app(ReviewEligibility::class)->denyMessage());
    }
}
