<?php

namespace App\Modules\Catalog\Database\Seeders;

use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * @var array<string, list<array{0: LocationType, 1: string}>>
     */
    public const LOCATIONS = [
        'Jawa Barat' => [
            [LocationType::Regency, 'Bandung'],
            [LocationType::Regency, 'Bandung Barat'],
            [LocationType::Regency, 'Bekasi'],
            [LocationType::Regency, 'Bogor'],
            [LocationType::Regency, 'Ciamis'],
            [LocationType::Regency, 'Cianjur'],
            [LocationType::Regency, 'Cirebon'],
            [LocationType::Regency, 'Garut'],
            [LocationType::Regency, 'Indramayu'],
            [LocationType::Regency, 'Karawang'],
            [LocationType::Regency, 'Kuningan'],
            [LocationType::Regency, 'Majalengka'],
            [LocationType::Regency, 'Pangandaran'],
            [LocationType::Regency, 'Purwakarta'],
            [LocationType::Regency, 'Subang'],
            [LocationType::Regency, 'Sukabumi'],
            [LocationType::Regency, 'Sumedang'],
            [LocationType::Regency, 'Tasikmalaya'],
            [LocationType::City, 'Bandung'],
            [LocationType::City, 'Banjar'],
            [LocationType::City, 'Bekasi'],
            [LocationType::City, 'Bogor'],
            [LocationType::City, 'Cimahi'],
            [LocationType::City, 'Cirebon'],
            [LocationType::City, 'Depok'],
            [LocationType::City, 'Sukabumi'],
            [LocationType::City, 'Tasikmalaya'],
        ],
        'DKI Jakarta' => [
            [LocationType::City, 'Jakarta Pusat'],
            [LocationType::City, 'Jakarta Utara'],
            [LocationType::City, 'Jakarta Barat'],
            [LocationType::City, 'Jakarta Selatan'],
            [LocationType::City, 'Jakarta Timur'],
        ],
        'Banten' => [
            [LocationType::City, 'Tangerang'],
            [LocationType::City, 'Tangerang Selatan'],
        ],
        'Jawa Tengah' => [
            [LocationType::City, 'Semarang'],
        ],
        'DI Yogyakarta' => [
            [LocationType::City, 'Yogyakarta'],
            [LocationType::Regency, 'Sleman'],
        ],
        'Jawa Timur' => [
            [LocationType::City, 'Surabaya'],
            [LocationType::City, 'Malang'],
        ],
        'Bali' => [
            [LocationType::City, 'Denpasar'],
        ],
        'Sumatera Utara' => [
            [LocationType::City, 'Medan'],
        ],
        'Sulawesi Selatan' => [
            [LocationType::City, 'Makassar'],
        ],
    ];

    public function run(): void
    {
        foreach (self::LOCATIONS as $province => $places) {
            foreach ($places as [$type, $name]) {
                Location::firstOrCreate(
                    ['type' => $type->value, 'name' => $name],
                    ['province' => $province],
                );
            }
        }
    }
}
