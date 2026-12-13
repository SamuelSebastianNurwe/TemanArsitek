<?php

namespace App\Modules\Consultation\Support;

use App\Modules\Consultation\Enums\AttachmentType;
use App\Modules\Consultation\Models\ConsultationMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Lampiran chat disimpan di disk privat per konsultasi dan hanya dilayani lewat rute berotorisasi.
 */
class MessageAttachmentStorage
{
    private const NAME_LENGTH = 40;

    private const ORIGINAL_NAME_MAX = 255;

    /**
     * @return array{attachment_path: string, attachment_type: AttachmentType, attachment_name: string, attachment_mime: string, attachment_size: int}
     */
    public function store(int $consultationId, UploadedFile $file): array
    {
        $mime = (string) $file->getMimeType();
        $extension = $file->guessExtension() ?? $file->getClientOriginalExtension();
        $path = Storage::disk($this->disk())->putFileAs(
            $this->directory($consultationId),
            $file,
            Str::random(self::NAME_LENGTH).'.'.strtolower($extension),
        );

        if ($path === false) {
            throw ValidationException::withMessages(['attachment' => 'Lampiran gagal disimpan. Coba lagi.']);
        }

        return [
            'attachment_path' => $path,
            'attachment_type' => AttachmentType::fromMime($mime),
            'attachment_name' => Str::limit($file->getClientOriginalName(), self::ORIGINAL_NAME_MAX, ''),
            'attachment_mime' => $mime,
            'attachment_size' => (int) $file->getSize(),
        ];
    }

    public function delete(?string $path): void
    {
        if ($path !== null) {
            Storage::disk($this->disk())->delete($path);
        }
    }

    public function deleteForConsultation(int $consultationId): void
    {
        Storage::disk($this->disk())->deleteDirectory($this->directory($consultationId));
    }

    /**
     * BinaryFileResponse mendukung permintaan Range sehingga video bisa diputar dan digeser.
     * Dokumen Word dikirim sebagai unduhan dengan nama aslinya; PDF dibuka di tab peramban.
     */
    public function response(ConsultationMessage $message): BinaryFileResponse
    {
        $disk = Storage::disk($this->disk());

        if (! $message->hasAttachment() || ! $disk->exists($message->attachment_path)) {
            throw new NotFoundHttpException;
        }

        $response = response()->file($disk->path($message->attachment_path), [
            'Content-Type' => $message->attachment_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
        $disposition = $message->attachment_type->opensInline($message->attachment_mime)
            ? ResponseHeaderBag::DISPOSITION_INLINE
            : ResponseHeaderBag::DISPOSITION_ATTACHMENT;

        return $response->setContentDisposition($disposition, $this->downloadName($message), $this->asciiName($message));
    }

    private function downloadName(ConsultationMessage $message): string
    {
        return str_replace(['/', '\\'], '-', (string) $message->attachment_name) ?: 'lampiran';
    }

    private function asciiName(ConsultationMessage $message): string
    {
        return str_replace('%', '', Str::ascii($this->downloadName($message))) ?: 'lampiran';
    }

    private function directory(int $consultationId): string
    {
        return config('teman_arsitek.consultation.attachment_dir').'/'.$consultationId;
    }

    private function disk(): string
    {
        return config('teman_arsitek.consultation.attachment_disk');
    }
}
