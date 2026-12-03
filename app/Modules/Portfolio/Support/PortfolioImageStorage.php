<?php

namespace App\Modules\Portfolio\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PortfolioImageStorage
{
    private const DISK = 'public';

    /**
     * @throws ValidationException berkas gagal ditulis ke disk (store() mengembalikan false)
     */
    public function store(UploadedFile $file): string
    {
        $path = $file->store(config('teman_arsitek.uploads.portfolio_image_dir'), self::DISK);

        if ($path === false) {
            throw ValidationException::withMessages(['images' => 'Foto gagal disimpan. Coba lagi.']);
        }

        return $path;
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function deleteMany(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(self::DISK)->delete($paths);
        }
    }
}
