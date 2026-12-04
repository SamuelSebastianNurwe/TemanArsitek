<?php

namespace App\Modules\Payment\Support;

use App\Modules\Payment\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Bukti transfer disimpan di disk privat dan hanya dilayani lewat rute berotorisasi.
 */
class ProofStorage
{
    private const NAME_LENGTH = 40;

    private const DEFAULT_EXTENSION = 'jpg';

    public function store(UploadedFile $file): string
    {
        $extension = $file->guessExtension() ?? self::DEFAULT_EXTENSION;
        $name = Str::random(self::NAME_LENGTH).'.'.$extension;
        $path = Storage::disk($this->disk())->putFileAs(config('teman_arsitek.payment.proof_dir'), $file, $name);

        if ($path === false) {
            throw ValidationException::withMessages(['proof' => 'Bukti gagal disimpan. Coba lagi.']);
        }

        return $path;
    }

    /**
     * Hanya untuk membatalkan berkas yang baru disimpan saat transaksi gagal.
     */
    public function delete(string $path): void
    {
        Storage::disk($this->disk())->delete($path);
    }

    public function response(Payment $payment): StreamedResponse
    {
        $disk = Storage::disk($this->disk());

        if (! $disk->exists($payment->proof_path)) {
            throw new NotFoundHttpException;
        }

        $extension = pathinfo($payment->proof_path, PATHINFO_EXTENSION);
        $name = "bukti-{$payment->reference()}-{$payment->stage->value}.{$extension}";

        return $disk->response($payment->proof_path, $name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    private function disk(): string
    {
        return config('teman_arsitek.payment.proof_disk');
    }
}
