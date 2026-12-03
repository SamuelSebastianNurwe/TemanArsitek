<?php

namespace Tests\Feature\Portfolio;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Enums\BuildingType;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Models\PortfolioImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PortfolioSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('portfolios', [
            'id', 'architect_id', 'title', 'description', 'building_type', 'year', 'location',
            'status', 'rejection_reason', 'submitted_at', 'reviewed_at', 'reviewed_by',
            'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumns('portfolio_images', [
            'id', 'portfolio_id', 'image_url', 'caption', 'sort_order', 'created_at', 'updated_at',
        ]));
    }

    public function test_deleting_portfolio_cascades_images(): void
    {
        Portfolio::factory()->withImages(3)->create()->delete();

        $this->assertSame(0, PortfolioImage::count());
    }

    public function test_deleting_architect_profile_cascades_portfolios(): void
    {
        $portfolio = Portfolio::factory()->withImages(2)->create();

        $portfolio->architectProfile->delete();

        $this->assertSame(0, Portfolio::count());
        $this->assertSame(0, PortfolioImage::count());
    }

    public function test_casts_and_defaults(): void
    {
        $portfolio = new Portfolio([
            'title' => 'Rumah Tropis',
            'building_type' => 'residential',
            'year' => '2022',
            'location' => 'Bandung',
        ]);
        $portfolio->architect_id = ArchitectProfile::factory()->verified()->create()->id;
        $portfolio->save();

        $portfolio = $portfolio->fresh();
        $this->assertSame(PortfolioStatus::Pending, $portfolio->status);
        $this->assertInstanceOf(BuildingType::class, $portfolio->building_type);
        $this->assertSame(2022, $portfolio->year);
    }

    public function test_cover_image_is_lowest_sort_order(): void
    {
        $portfolio = Portfolio::factory()->create();
        foreach ([2, 0, 1] as $order) {
            PortfolioImage::factory()->create([
                'portfolio_id' => $portfolio->id,
                'image_url' => "portfolio-images/{$order}.jpg",
                'sort_order' => $order,
            ]);
        }

        $portfolio = $portfolio->fresh();
        $this->assertSame(0, $portfolio->coverImage->sort_order);
        $this->assertStringEndsWith('portfolio-images/0.jpg', $portfolio->coverUrl());
        $this->assertSame([0, 1, 2], $portfolio->images->pluck('sort_order')->all());
    }

    public function test_publicly_visible_requires_approved_and_visible_architect(): void
    {
        $visible = Portfolio::factory()->approved()->create();
        Portfolio::factory()->approved()->create([
            'architect_id' => ArchitectProfile::factory()->pending()->create()->id,
        ]);
        $inactive = ArchitectProfile::factory()->verified()->create();
        $inactive->user->forceFill(['status' => UserStatus::Inactive])->save();
        Portfolio::factory()->approved()->create(['architect_id' => $inactive->id]);
        Portfolio::factory()->pending()->create([
            'architect_id' => ArchitectProfile::factory()->verified()->create()->id,
        ]);

        $this->assertSame([$visible->id], Portfolio::publiclyVisible()->pluck('id')->all());
        $this->assertCount(3, Portfolio::withStatus(PortfolioStatus::Approved)->get());
    }

    public function test_architect_relations(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $old = Portfolio::factory()->approved()->create(['architect_id' => $profile->id, 'reviewed_at' => now()->subDays(5)]);
        $new = Portfolio::factory()->approved()->create(['architect_id' => $profile->id, 'reviewed_at' => now()->subDay()]);
        Portfolio::factory()->pending()->create(['architect_id' => $profile->id]);
        Portfolio::factory()->rejected()->create(['architect_id' => $profile->id]);

        $this->assertCount(4, $profile->portfolios);
        $this->assertSame([$new->id, $old->id], $profile->approvedPortfolios->pluck('id')->all());
        $this->assertSame($new->id, $profile->latestApprovedPortfolio->id);
    }

    public function test_factory_accepts_explicit_architect_and_reviewer_without_extra_users(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $admin = User::factory()->admin()->create();
        $usersBefore = User::count();

        $portfolio = Portfolio::factory()->approved($admin)->create(['architect_id' => $profile->id]);
        Portfolio::factory()->rejected()->create(['architect_id' => $profile->id, 'reviewed_by' => $admin->id]);

        $this->assertSame($usersBefore, User::count());
        $this->assertSame($admin->id, $portfolio->reviewed_by);
        $this->assertSame($admin->id, $portfolio->reviewer->id);
    }
}
