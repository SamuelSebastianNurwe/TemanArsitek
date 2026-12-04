<?php

namespace App\Modules\Consultation\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Enums\ServicePackageType;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Consultation\Enums\ArchitectInboxFilter;
use App\Modules\Consultation\Enums\ConsultationFilter;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\ConsultationType;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Events\ConsultationCompleted;
use App\Modules\Consultation\Events\ConsultationRequested;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsultationService
{
    /**
     * Arsitek yang tidak publik dianggap tidak ada (404).
     */
    public function visibleArchitectOrFail(int $id): ArchitectProfile
    {
        return ArchitectProfile::query()->publiclyVisible()->with(['user', 'location', 'activeServices'])->findOrFail($id);
    }

    /**
     * @throws ModelNotFoundException bila arsitek tidak publik
     * @throws ValidationException bila paket bukan paket konsultasi aktif arsitek ini atau masih ada konsultasi berjalan
     */
    public function request(User $client, ArchitectProfile $architect, ServicePackage $package, string $topic, string $message): Consultation
    {
        if (! $architect->loadMissing('user')->isPubliclyVisible()) {
            throw (new ModelNotFoundException)->setModel(ArchitectProfile::class, [$architect->id]);
        }

        $this->ensureUsablePackage($architect, $package);

        return DB::transaction(function () use ($client, $architect, $package, $topic, $message) {
            User::query()->whereKey($client->id)->lockForUpdate()->first();
            $this->ensureNoOpenConsultation($client, $architect);

            $consultation = $this->createRequested($client, $architect, $package, $topic);
            $first = $consultation->appendMessage(MessageSenderRole::Client, $client->id, $message);
            $consultation->forceFill(['last_message_at' => now(), 'client_last_read_message_id' => $first->id])->save();

            event(new ConsultationRequested($consultation));

            return $consultation;
        });
    }

    /**
     * Untuk API: paket dicari lewat id, arsitek diambil dari paket; apa pun yang tidak bisa dipakai menjadi galat `service_id`.
     *
     * @throws ValidationException
     */
    public function requestByPackage(User $client, int $serviceId, string $topic, string $message): Consultation
    {
        $package = $this->findPackage($serviceId);
        $architect = $package->architectProfile()->with('user')->first();

        if ($architect === null || ! $architect->isPubliclyVisible()) {
            throw $this->invalidPackage();
        }

        return $this->request($client, $architect, $package, $topic, $message);
    }

    /**
     * @throws ValidationException bila paket tidak ada
     */
    public function findPackage(int $id): ServicePackage
    {
        return ServicePackage::query()->find($id) ?? throw $this->invalidPackage();
    }

    public function findOrFail(int $id): Consultation
    {
        return Consultation::query()->findOrFail($id);
    }

    /**
     * Konsultasi beserta pihak-pihaknya untuk halaman percakapan (tanpa N+1).
     */
    public function findWithParties(int $id): Consultation
    {
        return Consultation::query()->with(['client', 'architectProfile.user'])->findOrFail($id);
    }

    /**
     * Arsitek tujuan Tanya Singkat yang bisa diajak ke konsultasi berbayar (publik dan punya paket konsultasi aktif).
     */
    public function invitableArchitect(Consultation $consultation): ?ArchitectProfile
    {
        $architect = $consultation->architectProfile;

        if ($consultation->type !== ConsultationType::Quick || $architect === null || ! $architect->isPubliclyVisible()) {
            return null;
        }

        return $this->consultationPackages($architect)->isEmpty() ? null : $architect;
    }

    /**
     * @throws ValidationException bila bukan lagi berlangsung
     */
    public function complete(Consultation $consultation, User $client): Consultation
    {
        $completed = DB::transaction(function () use ($consultation, $client) {
            $locked = Consultation::query()->lockForUpdate()->findOrFail($consultation->id);
            $this->ensureOwnedBy($locked, $client);

            if ($locked->status !== ConsultationStatus::Active) {
                throw ValidationException::withMessages(['status' => 'Hanya konsultasi yang sedang berlangsung yang bisa diselesaikan.']);
            }

            $locked->forceFill(['status' => ConsultationStatus::Completed, 'completed_at' => now(), 'last_message_at' => now()])->save();
            $locked->appendMessage(MessageSenderRole::System, null, 'Klien menandai konsultasi selesai. Percakapan ditutup.');

            return $locked;
        });

        event(new ConsultationCompleted($completed));

        return $completed;
    }

    /**
     * @throws ValidationException bila status tidak lagi requested/awaiting_payment
     */
    public function cancel(Consultation $consultation, User $client): Consultation
    {
        return DB::transaction(function () use ($consultation, $client) {
            $locked = Consultation::query()->lockForUpdate()->findOrFail($consultation->id);
            $this->ensureOwnedBy($locked, $client);

            if (! $locked->canBeCancelled()) {
                throw ValidationException::withMessages(['status' => 'Konsultasi ini tidak bisa dibatalkan lagi.']);
            }

            $locked->forceFill(['status' => ConsultationStatus::Cancelled, 'cancelled_at' => now(), 'last_message_at' => now()])->save();
            $locked->appendMessage(MessageSenderRole::System, null, 'Konsultasi dibatalkan oleh klien.');

            return $locked;
        });
    }

    private function ensureOwnedBy(Consultation $consultation, User $client): void
    {
        if ($consultation->client_id !== $client->id) {
            throw new AuthorizationException;
        }
    }

    /**
     * @return LengthAwarePaginator<int, Consultation>
     */
    public function paginateForClient(User $client, ?string $filter): LengthAwarePaginator
    {
        $statuses = (ConsultationFilter::tryFrom((string) $filter) ?? ConsultationFilter::Open)->statuses();

        return Consultation::query()
            ->forClient($client)
            ->when($statuses !== null, fn ($query) => $query->whereIn('status', $statuses))
            ->with(['architectProfile.user'])
            ->withUnreadFor($client)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate((int) config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * @return array<string, int> jumlah per nilai ConsultationFilter
     */
    public function countsForClient(User $client): array
    {
        $byStatus = Consultation::query()->forClient($client)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = [];

        foreach (ConsultationFilter::cases() as $filter) {
            $statuses = $filter->statuses();
            $counts[$filter->value] = $statuses === null
                ? (int) $byStatus->sum()
                : (int) collect($statuses)->sum(fn (ConsultationStatus $status) => $byStatus[$status->value] ?? 0);
        }

        return $counts;
    }

    /**
     * @return LengthAwarePaginator<int, Consultation>
     */
    public function paginateForArchitect(ArchitectProfile $architect, ?string $filter): LengthAwarePaginator
    {
        $statuses = (ArchitectInboxFilter::tryFrom((string) $filter) ?? ArchitectInboxFilter::Requested)->statuses();

        return Consultation::query()
            ->forArchitect($architect)
            ->when($statuses !== null, fn ($query) => $query->whereIn('status', $statuses))
            ->with(['client', 'firstMessage'])
            ->withUnreadFor($architect->loadMissing('user')->user)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate((int) config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * @return array<string, int> jumlah per nilai ArchitectInboxFilter
     */
    public function countForArchitect(ArchitectProfile $architect): array
    {
        $byStatus = Consultation::query()->forArchitect($architect)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = [];

        foreach (ArchitectInboxFilter::cases() as $filter) {
            $statuses = $filter->statuses();
            $counts[$filter->value] = $statuses === null
                ? (int) $byStatus->sum()
                : (int) collect($statuses)->sum(fn (ConsultationStatus $status) => $byStatus[$status->value] ?? 0);
        }

        return $counts;
    }

    /**
     * @return Collection<int, ServicePackage>
     */
    public function consultationPackages(ArchitectProfile $architect): Collection
    {
        $packages = $architect->relationLoaded('activeServices')
            ? $architect->activeServices
            : $architect->activeServices()->get();

        return $packages->filter(fn (ServicePackage $package) => $package->type === ServicePackageType::Consultation)->values();
    }

    private function ensureUsablePackage(ArchitectProfile $architect, ServicePackage $package): void
    {
        $usable = $package->architect_id === $architect->id
            && $package->type === ServicePackageType::Consultation
            && $package->is_active;

        if (! $usable) {
            throw $this->invalidPackage();
        }
    }

    private function ensureNoOpenConsultation(User $client, ArchitectProfile $architect): void
    {
        $exists = Consultation::query()
            ->forClient($client)
            ->where('architect_id', $architect->id)
            ->open()
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['service_id' => 'Anda masih punya konsultasi yang berjalan dengan arsitek ini.']);
        }
    }

    private function createRequested(User $client, ArchitectProfile $architect, ServicePackage $package, string $topic): Consultation
    {
        $consultation = new Consultation;
        $consultation->forceFill([
            'type' => ConsultationType::Paid,
            'status' => ConsultationStatus::Requested,
            'client_id' => $client->id,
            'architect_id' => $architect->id,
            'service_id' => $package->id,
            'package_name' => $package->name,
            'price' => $package->price_min,
            'topic' => $topic,
        ])->save();

        return $consultation;
    }

    private function invalidPackage(): ValidationException
    {
        return ValidationException::withMessages(['service_id' => 'Pilih paket konsultasi arsitek ini.']);
    }
}
