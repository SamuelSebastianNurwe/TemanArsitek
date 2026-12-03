<?php

namespace App\Modules\Portfolio\Database\Seeders;

use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Enums\BuildingType;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Shared\Support\DemoPng;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Portofolio demo untuk akun arsitek dari AuthSeeder. Hanya mengisi arsitek yang belum
 * punya portofolio, sehingga data manual tidak pernah ditimpa dan seeder aman diulang.
 */
class PortfolioSeeder extends Seeder
{
    private const IMAGE_WIDTH = 640;

    private const IMAGE_HEIGHT = 480;

    private const FIRST_CAPTION = 'Fasad depan';

    private const REJECTION_REASON = 'Foto kurang jelas dan beberapa gambar buram. Mohon unggah ulang dengan resolusi lebih tinggi.';

    /**
     * email => daftar [judul, tipe, tahun, lokasi, status, jumlah gambar, deskripsi]
     *
     * @var array<string, list<array{0: string, 1: BuildingType, 2: int, 3: string, 4: PortfolioStatus, 5: int, 6: string}>>
     */
    private const DEMO_PORTFOLIOS = [
        'arsitek@temanarsitek.test' => [
            ['Rumah Tropis Antapani', BuildingType::Residential, 2025, 'Antapani, Bandung', PortfolioStatus::Approved, 4, 'Rumah tinggal dua lantai dengan bukaan lebar, ventilasi silang, dan taman kecil di tengah massa bangunan.'],
            ['Renovasi Rumah Cigadung', BuildingType::Renovation, 2023, 'Cigadung, Bandung', PortfolioStatus::Approved, 3, 'Renovasi rumah lama menjadi lebih terang dengan penataan ulang ruang keluarga dan dapur.'],
            ['Kafe Teras Kopi', BuildingType::Commercial, 2022, 'Buah Batu, Bandung', PortfolioStatus::Approved, 3, 'Kafe dengan teras luas, material kayu, dan pencahayaan alami untuk suasana santai.'],
            ['Rumah Dua Lantai Cicaheum', BuildingType::Residential, 2026, 'Cicaheum, Bandung', PortfolioStatus::Pending, 2, 'Rumah dua lantai di lahan sempit dengan void dan skylight.'],
            ['Rumah Kos Sukapura', BuildingType::Rental, 2021, 'Sukapura, Bandung', PortfolioStatus::Rejected, 2, 'Hunian sewa delapan kamar dengan area jemur bersama.'],
        ],
        'arsitek1@temanarsitek.test' => [
            ['Rumah Modern Tropis Dago', BuildingType::Residential, 2024, 'Dago, Bandung', PortfolioStatus::Approved, 3, 'Rumah modern tropis dengan atap miring dan teras berkanopi.'],
            ['Interior Ruang Keluarga Setiabudi', BuildingType::Interior, 2023, 'Setiabudi, Bandung', PortfolioStatus::Approved, 2, 'Penataan interior ruang keluarga bernuansa hangat dengan furnitur tertanam.'],
        ],
        'arsitek2@temanarsitek.test' => [
            ['Rumah Kos Jatinangor', BuildingType::Rental, 2025, 'Jatinangor, Sumedang', PortfolioStatus::Pending, 2, 'Rumah kos dua belas kamar dengan sirkulasi udara baik dan area parkir motor.'],
        ],
    ];

    public function run(): void
    {
        $admin = User::where('email', config('teman_arsitek.admin.email'))->first();

        foreach (self::DEMO_PORTFOLIOS as $email => $items) {
            $profile = User::where('email', $email)->first()?->architectProfile;

            if ($profile === null || $profile->portfolios()->exists()) {
                continue;
            }

            DB::transaction(function () use ($profile, $admin, $items) {
                foreach ($items as $item) {
                    $this->seedPortfolio($profile->id, $admin, ...$item);
                }
            });
        }
    }

    private function seedPortfolio(int $architectId, ?User $admin, string $title, BuildingType $type, int $year, string $location, PortfolioStatus $status, int $imageCount, string $description): void
    {
        $portfolio = new Portfolio(['title' => $title, 'description' => $description, 'building_type' => $type, 'year' => $year, 'location' => $location]);
        $portfolio->forceFill([
            'architect_id' => $architectId,
            'status' => $status,
            'rejection_reason' => $status === PortfolioStatus::Rejected ? self::REJECTION_REASON : null,
            'submitted_at' => now()->subDays(5),
            'reviewed_at' => $status === PortfolioStatus::Pending ? null : now()->subDays(3),
            'reviewed_by' => $status === PortfolioStatus::Pending ? null : $admin?->id,
        ])->save();

        for ($i = 0; $i < $imageCount; $i++) {
            $this->storeImage($portfolio, $i);
        }
    }

    private function storeImage(Portfolio $portfolio, int $index): void
    {
        $path = config('teman_arsitek.uploads.portfolio_image_dir')."/demo-{$portfolio->id}-{$index}.png";
        Storage::disk('public')->put($path, DemoPng::gradient(self::IMAGE_WIDTH, self::IMAGE_HEIGHT, $portfolio->id + $index));

        $image = $portfolio->images()->make(['caption' => $index === 0 ? self::FIRST_CAPTION : null]);
        $image->forceFill(['image_url' => $path, 'sort_order' => $index])->save();
    }
}
