<?php

namespace App\Modules\Booking\Http\Requests;

use App\Modules\Catalog\Http\Requests\Concerns\NormalizesRupiah;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    use NormalizesRupiah;

    private const SITE_LOCATION_MAX_LENGTH = 150;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeRupiah('budget');
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $area = ['nullable', 'integer', 'min:1', 'max:'.config('teman_arsitek.catalog.max_area_m2')];

        return [
            'service_id' => ['required', 'integer', 'digits_between:1,18'],
            'design_id' => ['nullable', 'integer', 'digits_between:1,18'],
            'site_location' => ['required', 'string', 'max:'.self::SITE_LOCATION_MAX_LENGTH],
            'land_area' => $area,
            'building_area' => $area,
            'budget' => ['nullable', 'integer', 'min:1', 'max:'.config('teman_arsitek.catalog.max_price')],
            'requirements' => [
                'required',
                'string',
                'min:'.config('teman_arsitek.booking.requirements_min_length'),
                'max:'.config('teman_arsitek.booking.text_max_length'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'service_id.*' => 'Pilih paket proyek.',
            'design_id.*' => 'Desain tidak tersedia untuk dipesan.',
            'site_location.required' => 'Lokasi lahan wajib diisi.',
            'site_location.max' => 'Lokasi lahan maksimal :max karakter.',
            'land_area.*' => 'Luas lahan harus berupa angka antara :min dan :max meter persegi.',
            'building_area.*' => 'Luas bangunan harus berupa angka antara :min dan :max meter persegi.',
            'budget.*' => 'Anggaran harus berupa angka rupiah.',
            'requirements.required' => 'Jelaskan kebutuhan proyek minimal :min karakter.',
            'requirements.min' => 'Jelaskan kebutuhan proyek minimal :min karakter.',
            'requirements.max' => 'Kebutuhan proyek maksimal :max karakter.',
        ];
    }

    public function serviceId(): int
    {
        return (int) $this->validated('service_id');
    }

    public function designId(): ?int
    {
        $id = $this->validated('design_id');

        return $id === null ? null : (int) $id;
    }

    /**
     * @return array<string, mixed>
     */
    public function brief(): array
    {
        $data = $this->validated();

        return [
            'site_location' => (string) $data['site_location'],
            'land_area' => isset($data['land_area']) ? (int) $data['land_area'] : null,
            'building_area' => isset($data['building_area']) ? (int) $data['building_area'] : null,
            'budget' => isset($data['budget']) ? (int) $data['budget'] : null,
            'requirements' => (string) $data['requirements'],
        ];
    }
}
