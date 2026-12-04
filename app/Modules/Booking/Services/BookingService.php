<?php

namespace App\Modules\Booking\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\ArchitectBookingFilter;
use App\Modules\Booking\Enums\BookingFilter;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Booking\Models\Booking;
use App\Modules\Catalog\Enums\ServicePackageType;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /**
     * Arsitek yang tidak publik dianggap tidak ada (404).
     */
    public function visibleArchitectOrFail(int $id): ArchitectProfile
    {
        return ArchitectProfile::query()->publiclyVisible()->with(['user', 'location', 'activeServices'])->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $brief  site_location, land_area, building_area, budget, requirements
     *
     * @throws ModelNotFoundException bila arsitek tidak publik
     * @throws ValidationException bila paket/desain tidak bisa dipesan atau masih ada pesanan menunggu tanggapan
     */
    public function create(User $client, ArchitectProfile $architect, ServicePackage $package, ?Design $design, array $brief): Booking
    {
        if (! $architect->loadMissing('user')->isPubliclyVisible()) {
            throw (new ModelNotFoundException)->setModel(ArchitectProfile::class, [$architect->id]);
        }

        $this->ensureUsablePackage($architect, $package);
        $this->ensureUsableDesign($architect, $design);

        return DB::transaction(function () use ($client, $architect, $package, $design, $brief) {
            User::query()->whereKey($client->id)->lockForUpdate()->first();
            $this->ensureNoPreDownPaymentBooking($client, $architect);

            $booking = new Booking;
            $booking->forceFill([
                'client_id' => $client->id,
                'architect_id' => $architect->id,
                'service_id' => $package->id,
                'design_id' => $design?->id,
                'package_name' => $package->name,
                'package_price_label' => $package->priceLabel(),
                'design_title' => $design?->title,
                'status' => BookingStatus::Pending,
                'site_location' => $brief['site_location'],
                'land_area' => $brief['land_area'] ?? null,
                'building_area' => $brief['building_area'] ?? null,
                'budget' => $brief['budget'] ?? null,
                'requirements' => $brief['requirements'],
            ])->save();

            event(new BookingCreated($booking));

            return $booking;
        });
    }

    /**
     * Untuk API: arsitek diambil dari paket; apa pun yang tidak bisa dipakai menjadi galat `service_id`.
     *
     * @param  array<string, mixed>  $brief
     *
     * @throws ValidationException
     */
    public function createByPackage(User $client, int $serviceId, ?int $designId, array $brief): Booking
    {
        $package = $this->findPackage($serviceId);
        $architect = $package->architectProfile()->with('user')->first();

        if ($architect === null || ! $architect->isPubliclyVisible()) {
            throw $this->invalidPackage();
        }

        return $this->create($client, $architect, $package, $this->findDesign($designId), $brief);
    }

    /**
     * @throws ValidationException bila paket tidak ada
     */
    public function findPackage(int $id): ServicePackage
    {
        return ServicePackage::query()->find($id) ?? throw $this->invalidPackage();
    }

    /**
     * @throws ValidationException bila desain tidak ada
     */
    public function findDesign(?int $id): ?Design
    {
        if ($id === null) {
            return null;
        }

        return Design::query()->find($id) ?? throw $this->invalidDesign();
    }

    /**
     * Desain pilihan pada formulir: hanya desain publik milik arsitek ini, selain itu diabaikan.
     */
    public function selectableDesign(ArchitectProfile $architect, ?int $id): ?Design
    {
        $design = $id === null ? null : Design::query()->with('coverImage')->find($id);

        return $design !== null && $design->architect_id === $architect->id && $design->isPubliclyVisible() ? $design : null;
    }

    /**
     * @return Collection<int, ServicePackage>
     */
    public function projectPackages(ArchitectProfile $architect): Collection
    {
        $packages = $architect->relationLoaded('activeServices')
            ? $architect->activeServices
            : $architect->activeServices()->get();

        return $packages->filter(fn (ServicePackage $package) => $package->type === ServicePackageType::Project)->values();
    }

    public function findWithParties(int $id): Booking
    {
        return Booking::query()->with(['client', 'architectProfile.user', 'disputer'])->findOrFail($id);
    }

    /**
     * @return LengthAwarePaginator<int, Booking>
     */
    public function paginateForClient(User $client, string $filter): LengthAwarePaginator
    {
        $statuses = (BookingFilter::tryFrom($filter) ?? BookingFilter::Open)->statuses();

        return Booking::query()
            ->forClient($client)
            ->when($statuses !== null, fn ($query) => $query->withStatus(...$statuses))
            ->with('architectProfile.user')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate((int) config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * @return array<string, int> jumlah per nilai BookingFilter
     */
    public function countForClient(User $client): array
    {
        $byStatus = Booking::query()->forClient($client)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = [];

        foreach (BookingFilter::cases() as $filter) {
            $statuses = $filter->statuses();
            $counts[$filter->value] = $statuses === null
                ? (int) $byStatus->sum()
                : (int) collect($statuses)->sum(fn (BookingStatus $status) => $byStatus[$status->value] ?? 0);
        }

        return $counts;
    }

    /**
     * @return LengthAwarePaginator<int, Booking>
     */
    public function paginateForArchitect(ArchitectProfile $architect, string $filter): LengthAwarePaginator
    {
        $statuses = (ArchitectBookingFilter::tryFrom($filter) ?? ArchitectBookingFilter::Pending)->statuses();

        return Booking::query()
            ->forArchitect($architect)
            ->when($statuses !== null, fn ($query) => $query->withStatus(...$statuses))
            ->with('client')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate((int) config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * @return array<string, int> jumlah per nilai ArchitectBookingFilter
     */
    public function countForArchitect(ArchitectProfile $architect): array
    {
        $byStatus = Booking::query()->forArchitect($architect)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = [];

        foreach (ArchitectBookingFilter::cases() as $filter) {
            $statuses = $filter->statuses();
            $counts[$filter->value] = $statuses === null
                ? (int) $byStatus->sum()
                : (int) collect($statuses)->sum(fn (BookingStatus $status) => $byStatus[$status->value] ?? 0);
        }

        return $counts;
    }

    private function ensureUsablePackage(ArchitectProfile $architect, ServicePackage $package): void
    {
        $usable = $package->architect_id === $architect->id
            && $package->type === ServicePackageType::Project
            && $package->is_active;

        if (! $usable) {
            throw $this->invalidPackage();
        }
    }

    private function ensureUsableDesign(ArchitectProfile $architect, ?Design $design): void
    {
        if ($design !== null && ($design->architect_id !== $architect->id || ! $design->isPubliclyVisible())) {
            throw $this->invalidDesign();
        }
    }

    private function ensureNoPreDownPaymentBooking(User $client, ArchitectProfile $architect): void
    {
        $exists = Booking::query()
            ->forClient($client)
            ->where('architect_id', $architect->id)
            ->withStatus(...BookingStatus::preDownPayment())
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['service_id' => 'Anda masih punya pesanan yang menunggu tanggapan arsitek ini.']);
        }
    }

    private function invalidPackage(): ValidationException
    {
        return ValidationException::withMessages(['service_id' => 'Pilih paket proyek arsitek ini.']);
    }

    private function invalidDesign(): ValidationException
    {
        return ValidationException::withMessages(['design_id' => 'Desain tidak tersedia untuk dipesan.']);
    }
}
