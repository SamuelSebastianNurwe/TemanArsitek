<?php

namespace App\Modules\ProjectProgress\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use App\Modules\ProjectProgress\Support\AttachmentStorage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Arsitek memperbarui progres proyek. Berkas disimpan sebelum transaksi dan dihapus bila transaksi gagal.
 */
class ProgressService
{
    public function __construct(private readonly AttachmentStorage $attachments) {}

    /**
     * @param  array{title: string, description: string, percent: int}  $data
     * @param  list<UploadedFile>  $files
     *
     * @throws ValidationException key `status`, `percent`, atau `attachments`
     */
    public function post(Booking $booking, User $architect, array $data, array $files): ProjectProgress
    {
        $this->assertFileCount($files);
        $stored = $this->attachments->storeAll($files);

        try {
            return DB::transaction(fn () => $this->record($booking, $architect, $data, $stored));
        } catch (Throwable $failure) {
            $this->attachments->deleteAll($stored);

            throw $failure;
        }
    }

    public function latestPercent(Booking $booking): int
    {
        return (int) ProjectProgress::query()
            ->where('booking_id', $booking->id)
            ->orderByDesc('id')
            ->value('percent');
    }

    /**
     * @return Collection<int, ProjectProgress>
     */
    public function timeline(Booking $booking): Collection
    {
        return ProjectProgress::query()
            ->with('author')
            ->where('booking_id', $booking->id)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array{title: string, description: string, percent: int}  $data
     * @param  list<array{path: string, name: string, mime: string, size: int}>  $stored
     */
    private function record(Booking $booking, User $architect, array $data, array $stored): ProjectProgress
    {
        $current = Booking::query()->lockForUpdate()->findOrFail($booking->id);

        if ($current->status !== BookingStatus::InProgress) {
            throw ValidationException::withMessages(['status' => 'Progres hanya bisa diperbarui saat proyek sedang dikerjakan.']);
        }

        $latest = $this->latestPercent($current);

        if ($data['percent'] < $latest) {
            throw ValidationException::withMessages(['percent' => "Progres tidak boleh lebih kecil dari pembaruan sebelumnya ({$latest}%)."]);
        }

        $progress = new ProjectProgress;
        $progress->forceFill([
            'booking_id' => $current->id,
            'author_id' => $architect->id,
            'title' => $data['title'],
            'description' => $data['description'],
            'percent' => $data['percent'],
            'attachments' => $stored === [] ? null : $stored,
        ])->save();

        return $progress;
    }

    /**
     * @param  list<UploadedFile>  $files
     *
     * @throws ValidationException key `attachments`
     */
    private function assertFileCount(array $files): void
    {
        $max = (int) config('teman_arsitek.project_progress.max_attachments');

        if (count($files) > $max) {
            throw ValidationException::withMessages(['attachments' => "Maksimal {$max} lampiran per pembaruan."]);
        }
    }
}
