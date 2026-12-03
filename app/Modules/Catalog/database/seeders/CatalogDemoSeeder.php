<?php

namespace App\Modules\Catalog\Database\Seeders;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Enums\ServicePackageType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use App\Modules\Shared\Support\DemoPng;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Desain dan paket layanan demo untuk akun arsitek dari AuthSeeder. Hanya mengisi arsitek
 * yang belum punya desain maupun paket, sehingga data manual tidak ditimpa dan seeder aman diulang.
 */
class CatalogDemoSeeder extends Seeder
{
    private const IMAGE_WIDTH = 800;

    private const IMAGE_HEIGHT = 600;

    private const FIRST_CAPTION = 'Tampak depan';

    private const HIDDEN_REASON = 'Gambar memuat watermark situs lain.';

    private const MIN_IMAGES = 2;

    private const MAX_IMAGES = 3;

    private const DESCRIPTION = 'Desain rumah dengan sirkulasi udara dan pencahayaan alami yang baik, disesuaikan dengan lahan dan kebutuhan keluarga.';

    /**
     * email => daftar [nama, tipe, harga minimal, harga maksimal]
     *
     * @var array<string, list<array{0: string, 1: ServicePackageType, 2: int, 3: int|null}>>
     */
    private const DEMO_PACKAGES = [
        'arsitek@temanarsitek.test' => [
            ['Konsultasi Desain 60 Menit', ServicePackageType::Consultation, 250_000, null],
            ['Desain Denah 2D', ServicePackageType::Project, 3_500_000, null],
            ['Desain 3D Eksterior dan Interior', ServicePackageType::Project, 8_000_000, 25_000_000],
            ['Gambar Kerja Lengkap', ServicePackageType::Project, 15_000_000, null],
        ],
        'arsitek1@temanarsitek.test' => [
            ['Konsultasi Online 45 Menit', ServicePackageType::Consultation, 200_000, null],
            ['Paket Desain Rumah Tumbuh', ServicePackageType::Project, 5_000_000, null],
        ],
    ];

    /**
     * email => daftar [judul, kategori, status, harga min, harga max, luas bangunan, luas lahan, lantai, kamar tidur, kamar mandi]
     *
     * @var array<string, list<array{0: string, 1: string, 2: DesignStatus, 3: int, 4: int, 5: int|null, 6: int|null, 7: int|null, 8: int|null, 9: int|null}>>
     */
    private const DEMO_DESIGNS = [
        'arsitek@temanarsitek.test' => [
            ['Rumah Minimalis Tipe 45 Antapani', 'Minimalis', DesignStatus::Published, 6_000_000, 12_000_000, 45, 72, 1, 2, 1],
            ['Rumah Tropis Dua Lantai Dago', 'Tropis', DesignStatus::Published, 15_000_000, 30_000_000, 120, 150, 2, 4, 3],
            ['Rumah Industrial Buah Batu', 'Industrial', DesignStatus::Published, 12_000_000, 20_000_000, 90, 110, 2, 3, 2],
            ['Rumah Skandinavia Cigadung', 'Skandinavia', DesignStatus::Published, 10_000_000, 18_000_000, 80, 100, 2, 3, 2],
            ['Rumah Klasik Setiabudi', 'Klasik', DesignStatus::Draft, 14_000_000, 24_000_000, 150, 200, 2, 4, 3],
            ['Rumah Modern Arcamanik', 'Modern', DesignStatus::Hidden, 11_000_000, 19_000_000, 100, 130, 2, 3, 2],
        ],
        'arsitek1@temanarsitek.test' => [
            ['Rumah Kontemporer Cimahi', 'Kontemporer', DesignStatus::Published, 9_000_000, 16_000_000, 85, 105, 2, 3, 2],
            ['Rumah Modern Lahan Sempit', 'Modern', DesignStatus::Published, 7_000_000, 13_000_000, 60, 60, 2, 2, 2],
            ['Rumah Tropis Lembang', 'Tropis', DesignStatus::Published, 13_000_000, 22_000_000, 110, 160, 1, 3, 2],
        ],
        'arsitek2@temanarsitek.test' => [
            ['Rumah Minimalis Jatinangor', 'Minimalis', DesignStatus::Published, 5_000_000, 9_000_000, 36, 60, 1, 2, 1],
        ],
        'arsitek.nonaktif@temanarsitek.test' => [
            ['Rumah Klasik Kemang', 'Klasik', DesignStatus::Published, 18_000_000, 32_000_000, 180, 250, 2, 4, 4],
        ],
    ];

    public function run(): void
    {
        $admin = User::where('email', config('teman_arsitek.admin.email'))->first();

        foreach (array_keys(self::DEMO_DESIGNS + self::DEMO_PACKAGES) as $email) {
            $profile = User::where('email', $email)->first()?->architectProfile;

            if ($profile === null || $this->hasCatalog($profile)) {
                continue;
            }

            DB::transaction(function () use ($profile, $email, $admin) {
                $this->seedPackages($profile, $email);
                $this->seedDesigns($profile, $email, $admin);
            });
        }
    }

    private function hasCatalog(ArchitectProfile $profile): bool
    {
        return Design::where('architect_id', $profile->id)->exists()
            || $profile->servicePackages()->exists();
    }

    private function seedPackages(ArchitectProfile $profile, string $email): void
    {
        foreach (self::DEMO_PACKAGES[$email] ?? [] as [$name, $type, $priceMin, $priceMax]) {
            $package = $profile->servicePackages()->make([
                'type' => $type,
                'name' => $name,
                'description' => "Layanan {$name} dari arsitek berpengalaman.",
                'price_min' => $priceMin,
                'price_max' => $priceMax,
                'is_active' => true,
            ]);
            $package->save();
        }
    }

    private function seedDesigns(ArchitectProfile $profile, string $email, ?User $admin): void
    {
        $categories = Category::pluck('id', 'name');

        foreach (self::DEMO_DESIGNS[$email] ?? [] as $index => [$title, $category, $status, $priceMin, $priceMax, $building, $land, $floors, $bedrooms, $bathrooms]) {
            $design = new Design([
                'category_id' => $categories[$category],
                'title' => $title,
                'description' => self::DESCRIPTION,
                'price_min' => $priceMin,
                'price_max' => $priceMax,
                'building_area' => $building,
                'land_area' => $land,
                'floors' => $floors,
                'bedrooms' => $bedrooms,
                'bathrooms' => $bathrooms,
            ]);
            $design->forceFill($this->stateAttributes($profile, $status, $admin))->save();

            $this->seedImages($design, $index);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function stateAttributes(ArchitectProfile $profile, DesignStatus $status, ?User $admin): array
    {
        $hidden = $status === DesignStatus::Hidden;

        return [
            'architect_id' => $profile->id,
            'status' => $status,
            'published_at' => $status === DesignStatus::Draft ? null : now()->subDays(7),
            'hidden_reason' => $hidden ? self::HIDDEN_REASON : null,
            'hidden_at' => $hidden ? now()->subDays(2) : null,
            'hidden_by' => $hidden ? $admin?->id : null,
        ];
    }

    private function seedImages(Design $design, int $index): void
    {
        $count = self::MIN_IMAGES + ($design->id % (self::MAX_IMAGES - self::MIN_IMAGES + 1));

        for ($i = 0; $i < $count; $i++) {
            $path = config('teman_arsitek.uploads.design_image_dir')."/demo-{$design->id}-{$i}.png";
            Storage::disk('public')->put($path, DemoPng::gradient(self::IMAGE_WIDTH, self::IMAGE_HEIGHT, $design->id * 10 + $i + $index));

            $image = $design->images()->make(['caption' => $i === 0 ? self::FIRST_CAPTION : null]);
            $image->forceFill(['image_url' => $path, 'sort_order' => $i])->save();
        }
    }
}
