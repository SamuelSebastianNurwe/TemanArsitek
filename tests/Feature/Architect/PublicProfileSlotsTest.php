<?php

namespace Tests\Feature\Architect;

use App\Modules\Architect\Contracts\PublicProfileSlots;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\PublicArchitectService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class PublicProfileSlotsTest extends TestCase
{
    use RefreshDatabase;

    private const PROBE_VIEW = 'slot-test::slot-probe';

    protected function setUp(): void
    {
        parent::setUp();
        View::addNamespace('slot-test', base_path('tests/Feature/Architect/fixtures'));
    }

    private function slots(): PublicProfileSlots
    {
        return app(PublicProfileSlots::class);
    }

    public function test_registered_view_renders_on_profile_with_profile_variable(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $this->slots()->register(PublicProfileSlots::LAYANAN_HARGA, self::PROBE_VIEW);

        $this->get("/arsitek/{$profile->id}")->assertOk()->assertSee('SLOT-PROBE '.$profile->id);
    }

    public function test_card_slot_renders_on_index(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $this->slots()->register(PublicProfileSlots::KARTU_HARGA, self::PROBE_VIEW);

        $this->get('/arsitek')->assertOk()->assertSee('SLOT-PROBE '.$profile->id);
    }

    public function test_action_slot_replaces_coming_soon_button(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $this->slots()->register(PublicProfileSlots::PROFIL_AKSI, self::PROBE_VIEW);

        $this->get("/arsitek/{$profile->id}")
            ->assertOk()
            ->assertSee('SLOT-PROBE '.$profile->id)
            ->assertDontSee('Segera hadir');
    }

    public function test_unknown_slot_has_no_views(): void
    {
        $this->assertSame([], $this->slots()->viewsFor('tidak-ada'));
    }

    public function test_same_view_is_registered_once(): void
    {
        $this->slots()->register(PublicProfileSlots::ULASAN, self::PROBE_VIEW);
        $this->slots()->register(PublicProfileSlots::ULASAN, self::PROBE_VIEW);

        $views = $this->slots()->viewsFor(PublicProfileSlots::ULASAN);

        $this->assertSame(1, array_count_values($views)[self::PROBE_VIEW]);
    }

    public function test_card_query_extensions_are_applied(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $before = count($this->slots()->cardQueryExtensions());
        $this->slots()->extendCardQuery(fn ($query) => $query->withCount('verificationLogs as fake_logs_count'));

        $card = app(PublicArchitectService::class)->cardQuery()->find($profile->id);

        $this->assertSame(0, $card->fake_logs_count);
        $this->assertCount($before + 1, $this->slots()->cardQueryExtensions());
    }

    public function test_eager_loads_are_applied_to_index_and_show(): void
    {
        $profile = ArchitectProfile::factory()->verified()->create();
        $this->slots()->eagerLoad('location');
        $this->slots()->eagerLoad('location');
        $this->assertSame(1, array_count_values($this->slots()->eagerLoads())['location']);

        Model::preventLazyLoading();

        try {
            $this->get('/arsitek')->assertOk();
            $this->get("/arsitek/{$profile->id}")->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
