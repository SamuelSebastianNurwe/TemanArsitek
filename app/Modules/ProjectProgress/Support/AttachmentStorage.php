<?php

namespace App\Modules\ProjectProgress\Support;

use App\Modules\ProjectProgress\Models\ProjectProgress;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Lampiran progres disimpan di disk privat dan hanya dilayani lewat rute berotorisasi.
 */
class AttachmentStorage
{
    private const NAME_LENGTH = 40;

    private const DEFAULT_EXTENSION = 'jpg';

    private const ORIGINAL_NAME_MAX = 255;

    /**
     * @param  list<UploadedFile>  $files
     * @return list<array{path: string, name: string, mime: string, size: int}>
     */
    public function storeAll(array $files): array
    {
        $stored = [];

        try {
            foreach ($files as $file) {
                $stored[] = $this->store($file);
            }
        } catch (\Throwable $failure) {
            $this->deleteAll($stored);

            throw $failure;
        }

        return $stored;
    }

    /**
     * Hanya untuk membatalkan berkas yang baru disimpan saat transaksi gagal.
     *
     * @param  list<array{path: string, name: string, mime: string, size: int}>  $attachments
     */
    public function deleteAll(array $attachments): void
    {
        foreach ($attachments as $attachment) {
            Storage::disk($this->disk())->delete($attachment['path']);
        }
    }

    public function response(ProjectProgress $progress, int $index): StreamedResponse
    {
        $attachment = $progress->attachment($index);
        $disk = Storage::disk($this->disk());

        if ($attachment === null || ! $disk->exists($attachment['path'])) {
            throw new NotFoundHttpException;
        }

        $extension = pathinfo($attachment['path'], PATHINFO_EXTENSION);
        $name = 'progres-'.$progress->id.'-'.($index + 1).'.'.$extension;

        return $disk->response($attachment['path'], $name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    /**
     * @return array{path: string, name: string, mime: string, size: int}
     */
    private function store(UploadedFile $file): array
    {
        $extension = $file->guessExtension() ?? self::DEFAULT_EXTENSION;
        $path = Storage::disk($this->disk())->putFileAs(
            config('teman_arsitek.project_progress.attachment_dir'),
            $file,
            Str::random(self::NAME_LENGTH).'.'.$extension,
        );

        if ($path === false) {
            throw ValidationException::withMessages(['attachments' => 'Lampiran gagal disimpan. Coba lagi.']);
        }

        return [
            'path' => $path,
            'name' => Str::limit($file->getClientOriginalName(), self::ORIGINAL_NAME_MAX, ''),
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
        ];
    }

    private function disk(): string
    {
        return config('teman_arsitek.project_progress.attachment_disk');
    }
}
