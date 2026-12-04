<?php

namespace Tests\Feature\ProjectProgress;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Booking\Models\Booking;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgressApiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/project-progress';

    private User $architect;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->architect = ArchitectProfile::factory()->verified()->create()->user;
        $this->client = User::factory()->client()->create();
    }

    private function tokenFor(User $user): string
    {
        return app(AuthService::class)->issueApiToken($user);
    }

    private function booking(): Booking
    {
        return Booking::factory()->inProgress()
            ->forArchitect($this->architect->architectProfile)
            ->forClient($this->client)
            ->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(int $percent = 30): array
    {
        return [
            'title' => 'Gambar kerja',
            'description' => 'Gambar kerja struktur sedang digambar.',
            'percent' => $percent,
        ];
    }

    public function test_post_201_and_list_with_latest_percent(): void
    {
        $booking = $this->booking();
        $token = $this->tokenFor($this->architect);

        $created = $this->withToken($token)->post(self::BASE.'/bookings/'.$booking->id.'/updates', $this->payload() + [
            'attachments' => [UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg')],
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Gambar kerja')
            ->assertJsonPath('data.percent', 30)
            ->assertJsonPath('data.attachments.0.index', 0)
            ->assertJsonPath('data.attachments.0.name', 'a.jpg')
            ->assertJsonStructure(['data' => ['id', 'title', 'description', 'percent', 'attachments', 'author', 'created_at']]);

        $progressId = $created->json('data.id');
        $this->assertStringContainsString('/updates/'.$progressId.'/attachments/0', $created->json('data.attachments.0.url'));

        $this->withToken($this->tokenFor($this->client))
            ->getJson(self::BASE.'/bookings/'.$booking->id.'/updates')
            ->assertOk()
            ->assertJsonPath('meta.latest_percent', 30)
            ->assertJsonCount(1, 'data');

        $this->withToken($this->tokenFor($this->client))
            ->get(self::BASE.'/updates/'.$progressId.'/attachments/0')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_422_decrease(): void
    {
        $booking = $this->booking();
        ProjectProgress::factory()->create(['booking_id' => $booking->id, 'percent' => 70]);

        $this->withToken($this->tokenFor($this->architect))
            ->postJson(self::BASE.'/bookings/'.$booking->id.'/updates', $this->payload(20))
            ->assertStatus(422)
            ->assertJsonValidationErrors('percent');
    }

    public function test_401(): void
    {
        $booking = $this->booking();

        $this->postJson(self::BASE.'/bookings/'.$booking->id.'/updates', $this->payload())->assertUnauthorized();
        $this->getJson(self::BASE.'/bookings/'.$booking->id.'/updates')->assertUnauthorized();
    }

    public function test_403_client_post(): void
    {
        $booking = $this->booking();

        $this->withToken($this->tokenFor($this->client))
            ->postJson(self::BASE.'/bookings/'.$booking->id.'/updates', $this->payload())
            ->assertForbidden();
        $this->withToken($this->tokenFor(User::factory()->client()->create()))
            ->getJson(self::BASE.'/bookings/'.$booking->id.'/updates')
            ->assertForbidden();
    }
}
