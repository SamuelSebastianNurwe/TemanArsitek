<?php

namespace Tests\Feature\Engagement;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Engagement\Contracts\ReviewEligibilityCheck;
use App\Modules\Engagement\Models\Review;
use App\Modules\Engagement\Services\ReviewEligibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewEligibilityTest extends TestCase
{
    use RefreshDatabase;

    private function can(User $user, ArchitectProfile $architect): bool
    {
        return app(ReviewEligibility::class)->canWrite($user, $architect);
    }

    public function test_completed_paid_consultation_makes_client_eligible(): void
    {
        $consultation = Consultation::factory()->completed()->create();

        $this->assertTrue($this->can($consultation->client, $consultation->architectProfile));
    }

    public function test_active_rejected_or_quick_consultation_does_not(): void
    {
        $client = User::factory()->client()->create();
        $architect = ArchitectProfile::factory()->verified()->create();
        Consultation::factory()->active()->forClient($client)->forArchitect($architect)->create();
        Consultation::factory()->rejected()->forClient($client)->forArchitect($architect)->create();
        Consultation::factory()->quick()->forClient($client)->forArchitect($architect)->create();

        $this->assertFalse($this->can($client, $architect));
    }

    public function test_other_architect_consultation_does_not(): void
    {
        $consultation = Consultation::factory()->completed()->create();
        $other = ArchitectProfile::factory()->verified()->create();

        $this->assertFalse($this->can($consultation->client, $other));
    }

    public function test_additional_tagged_check_is_honored(): void
    {
        $this->app->bind('test.always-allow', fn () => new class implements ReviewEligibilityCheck
        {
            public function allows(User $client, ArchitectProfile $architect): bool
            {
                return true;
            }
        });
        $this->app->tag(['test.always-allow'], ReviewEligibilityCheck::TAG);
        $client = User::factory()->client()->create();
        $architect = ArchitectProfile::factory()->verified()->create();

        $this->assertTrue($this->can($client, $architect));
    }

    public function test_non_client_never_eligible(): void
    {
        $consultation = Consultation::factory()->completed()->create();

        $this->assertFalse($this->can(User::factory()->admin()->create(), $consultation->architectProfile));
        $this->assertFalse($this->can($consultation->architectProfile->user, $consultation->architectProfile));
    }

    public function test_existing_review_keeps_client_eligible_and_non_visible_architect_is_not(): void
    {
        $review = Review::factory()->create();

        $this->assertTrue($this->can($review->client, $review->architectProfile));

        $pending = ArchitectProfile::factory()->pending()->create();
        $consultation = Consultation::factory()->completed()->forArchitect($pending)->create();
        $this->assertFalse($this->can($consultation->client, $pending));
    }
}
