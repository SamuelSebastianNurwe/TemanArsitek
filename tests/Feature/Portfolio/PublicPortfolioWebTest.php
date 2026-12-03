<?php

namespace Tests\Feature\Portfolio;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Models\PortfolioImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPortfolioWebTest extends TestCase
{
    use RefreshDatabase;

    private function approved(ArchitectProfile $profile, array $attributes = []): Portfolio
    {
        return Portfolio::factory()->approved(User::factory()->admin()->create())->withImages(1)
            ->create(array_merge(['architect_id' => $profile->id], $attributes));
    }

    public function test_shows_approved_portfolio_of_visible_architect(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $portfolio = $this->approved($profile, ['title' => 'Rumah Tropis Uji', 'description' => 'Deskripsi lengkap karya.']);
        PortfolioImage::query()->where('portfolio_id', $portfolio->id)->update(['caption' => 'Fasad depan']);
        $this->approved($profile, ['title' => 'Karya Lainnya']);

        $this->get("/portofolio/{$portfolio->id}")
            ->assertOk()
            ->assertSee('Rumah Tropis Uji')
            ->assertSee('Deskripsi lengkap karya.')
            ->assertSee('Fasad depan')
            ->assertSee('Tentang karya ini')
            ->assertSee('Dikerjakan oleh')
            ->assertSee($profile->user->name)
            ->assertSee(route('architect.public.show', $profile->id), false)
            ->assertSee('Karya lain dari')
            ->assertSee('Karya Lainnya');
    }

    public function test_other_works_limited_to_config(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $portfolio = $this->approved($profile, ['title' => 'Karya Utama']);
        foreach (range(1, 6) as $i) {
            $this->approved($profile, ['title' => "Karya Lain {$i}"]);
        }

        $html = $this->get("/portofolio/{$portfolio->id}")->assertOk()->getContent();

        $this->assertSame(4, substr_count($html, 'public-card--portfolio'));
    }

    public function test_404_for_pending_or_rejected(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $pending = Portfolio::factory()->pending()->create(['architect_id' => $profile->id]);
        $rejected = Portfolio::factory()->rejected(reviewer: User::factory()->admin()->create())->create(['architect_id' => $profile->id]);

        $this->get("/portofolio/{$pending->id}")->assertNotFound();
        $this->get("/portofolio/{$rejected->id}")->assertNotFound();
        $this->get('/portofolio/999999')->assertNotFound();
    }

    public function test_404_when_architect_not_visible(): void
    {
        $draft = ArchitectProfile::factory()->draft()->create();
        $inactive = ArchitectProfile::factory()->verified()->create();
        $inactive->user->forceFill(['status' => UserStatus::Inactive])->save();

        $this->get('/portofolio/'.$this->approved($draft)->id)->assertNotFound();
        $this->get('/portofolio/'.$this->approved($inactive)->id)->assertNotFound();
    }
}
