<?php

namespace Tests\Feature\Catalog;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicePackageApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/catalog/me/packages';

    private function asUser(User $user): static
    {
        return $this->withToken(app(AuthService::class)->issueApiToken($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function validData(array $override = []): array
    {
        return array_merge([
            'type' => 'project',
            'name' => 'Paket Rumah Tinggal',
            'description' => 'Desain lengkap.',
            'price_min' => 'Rp 3.500.000',
            'price_max' => '8.000.000',
            'is_active' => true,
        ], $override);
    }

    public function test_crud_flow(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();
        ServicePackage::factory()->create();

        $id = $this->asUser($owner->user)->postJson(self::URL, $this->validData())
            ->assertCreated()
            ->assertJsonPath('message', 'Paket disimpan.')
            ->assertJsonPath('data.price_min', 3_500_000)
            ->assertJsonPath('data.price_max', 8_000_000)
            ->assertJsonPath('data.type', 'project')
            ->assertJsonPath('data.type_label', 'Paket proyek')
            ->assertJsonStructure(['data' => ['id', 'name', 'description', 'price_label', 'is_active']])
            ->json('data.id');

        $this->asUser($owner->user)->getJson(self::URL)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('meta');

        $this->asUser($owner->user)->getJson(self::URL.'/'.$id)->assertOk()->assertJsonPath('data.id', $id);

        $this->asUser($owner->user)->putJson(self::URL.'/'.$id, $this->validData(['type' => 'consultation', 'price_min' => '300.000', 'price_max' => null]))
            ->assertOk()
            ->assertJsonPath('message', 'Paket diperbarui.')
            ->assertJsonPath('data.price_max', null)
            ->assertJsonPath('data.price_label', 'Rp 300.000');

        $this->asUser($owner->user)->deleteJson(self::URL.'/'.$id)->assertOk()->assertJsonPath('message', 'Paket dihapus.');
        $this->assertSame(1, ServicePackage::count());
    }

    public function test_422(): void
    {
        $owner = ArchitectProfile::factory()->draft()->create();

        $this->asUser($owner->user)->postJson(self::URL, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'name', 'price_min']);

        $this->asUser($owner->user)->postJson(self::URL, $this->validData(['price_min' => '20.000.000', 'price_max' => '10.000.000']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price_max']);

        $this->asUser($owner->user)->postJson(self::URL, $this->validData(['type' => 'consultation']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.price_max.0', 'Konsultasi berbayar memakai harga tetap; kosongkan harga maksimum.');

        $this->assertSame(0, ServicePackage::count());
    }

    public function test_401_without_token(): void
    {
        $package = ServicePackage::factory()->create();

        $this->getJson(self::URL)->assertUnauthorized();
        $this->postJson(self::URL, [])->assertUnauthorized();
        $this->deleteJson(self::URL.'/'.$package->id)->assertUnauthorized();
    }

    public function test_403_for_other_architect_and_client(): void
    {
        $package = ServicePackage::factory()->create();
        $other = ArchitectProfile::factory()->verified()->create();

        $this->asUser($other->user)->getJson(self::URL.'/'.$package->id)->assertForbidden();
        $this->asUser($other->user)->putJson(self::URL.'/'.$package->id, $this->validData())->assertForbidden();
        $this->asUser($other->user)->deleteJson(self::URL.'/'.$package->id)->assertForbidden();
        $this->asUser(User::factory()->client()->create())->getJson(self::URL)->assertForbidden();
        $this->asUser(User::factory()->admin()->create())->getJson(self::URL)->assertForbidden();

        $this->assertModelExists($package);
    }
}
