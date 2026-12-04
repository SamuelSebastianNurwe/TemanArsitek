<?php

namespace Tests\Feature\Engagement;

use App\Modules\Architect\Database\Seeders\ArchitectProfileSeeder;
use App\Modules\Auth\Database\Seeders\AuthSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogDemoSeeder;
use App\Modules\Catalog\Database\Seeders\CategorySeeder;
use App\Modules\Catalog\Database\Seeders\LocationSeeder;
use App\Modules\Consultation\Database\Seeders\ConsultationDemoSeeder;
use App\Modules\Engagement\Database\Seeders\EngagementDemoSeeder;
use App\Modules\Engagement\Enums\ReviewStatus;
use App\Modules\Engagement\Models\Favorite;
use App\Modules\Engagement\Models\Review;
use App\Modules\Engagement\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EngagementDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function seedDemo(): void
    {
        $this->seed([
            AuthSeeder::class,
            ArchitectProfileSeeder::class,
            LocationSeeder::class,
            CategorySeeder::class,
            CatalogDemoSeeder::class,
            ConsultationDemoSeeder::class,
            EngagementDemoSeeder::class,
        ]);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_seeds_favorites_and_reviews(): void
    {
        $this->seedDemo();

        $this->assertSame(4, Favorite::count());
        $this->assertSame(3, Review::count());
        $this->assertSame(2, Review::published()->count());

        $hidden = Review::withStatus(ReviewStatus::Hidden)->firstOrFail();
        $this->assertSame('Memuat nomor telepon pribadi.', $hidden->hidden_reason);
        $this->assertSame(config('teman_arsitek.admin.email'), $hidden->hider->email);

        $profile = $this->user('arsitek@temanarsitek.test')->architectProfile;
        $summary = app(ReviewService::class)->summaryFor($profile);
        $this->assertSame(2, $summary->count);
        $this->assertSame('4,5', $summary->averageLabel());
    }

    public function test_is_idempotent(): void
    {
        $this->seedDemo();

        $this->seed(EngagementDemoSeeder::class);

        $this->assertSame(4, Favorite::count());
        $this->assertSame(3, Review::count());
    }

    public function test_demo_client_can_log_in_and_see_data(): void
    {
        $this->seedDemo();

        $this->actingAs($this->user('klien@temanarsitek.test'));

        $this->get('/konsultasi')
            ->assertOk()
            ->assertSee('Rumah tumbuh di lahan 6 x 15 m')
            ->assertSee('1 baru');
        $this->get('/favorit')
            ->assertOk()
            ->assertSee('Rumah Tropis Dua Lantai Dago');
    }
}
