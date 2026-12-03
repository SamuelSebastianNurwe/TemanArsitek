<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Enums\ServicePackageType;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Catalog\Services\ServicePackageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ServicePackageServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): ServicePackageService
    {
        return app(ServicePackageService::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(array $override = []): array
    {
        return array_merge([
            'type' => ServicePackageType::Project,
            'name' => 'Paket Rumah Tinggal',
            'description' => 'Desain lengkap.',
            'price_min' => 5_000_000,
            'price_max' => 9_000_000,
            'is_active' => true,
        ], $override);
    }

    public function test_consultation_price_max_is_forced_null(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();

        $package = $this->service()->create($owner, $this->data([
            'type' => ServicePackageType::Consultation,
            'price_min' => 250_000,
            'price_max' => 900_000,
        ]));

        $this->assertNull($package->price_max);
        $this->assertSame($owner->id, $package->architect_id);

        $project = $this->service()->create($owner, $this->data());
        $updated = $this->service()->update($project, $this->data(['type' => ServicePackageType::Consultation, 'price_min' => 100_000]));
        $this->assertNull($updated->price_max);
    }

    public function test_limit_per_architect(): void
    {
        config(['teman_arsitek.catalog.max_packages_per_architect' => 2]);
        $owner = ArchitectProfile::factory()->verified()->create();
        ServicePackage::factory()->count(2)->create(['architect_id' => $owner->id]);

        try {
            $this->service()->create($owner, $this->data());
            $this->fail('ValidationException diharapkan.');
        } catch (ValidationException $e) {
            $this->assertSame('Maksimal 2 paket per arsitek.', $e->errors()['name'][0]);
        }

        $this->assertSame(2, ServicePackage::count());
    }

    public function test_list_for_owner_orders_and_scopes(): void
    {
        $owner = ArchitectProfile::factory()->verified()->create();
        $project = ServicePackage::factory()->create(['architect_id' => $owner->id, 'price_min' => 9_000_000]);
        $cheapProject = ServicePackage::factory()->create(['architect_id' => $owner->id, 'price_min' => 3_000_000]);
        $consultation = ServicePackage::factory()->consultation()->create(['architect_id' => $owner->id]);
        ServicePackage::factory()->create();

        $ids = $this->service()->listForOwner($owner)->pluck('id')->all();

        $this->assertSame([$consultation->id, $cheapProject->id, $project->id], $ids);
    }

    public function test_delete_removes_package(): void
    {
        $package = ServicePackage::factory()->create();

        $this->service()->delete($package);

        $this->assertModelMissing($package);
    }
}
