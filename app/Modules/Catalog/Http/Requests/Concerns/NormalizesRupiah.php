<?php

namespace App\Modules\Catalog\Http\Requests\Concerns;

/**
 * Helper publik Catalog: menerima input rupiah seperti "Rp 150.000.000" atau "150.000.000".
 * Panggil dari prepareForValidation() sebelum aturan integer dijalankan.
 */
trait NormalizesRupiah
{
    protected function normalizeRupiah(string ...$fields): void
    {
        $normalized = [];

        foreach ($fields as $field) {
            $value = $this->input($field);

            if (is_string($value) && $value !== '') {
                $normalized[$field] = preg_replace('/\D+/', '', $value);
            }
        }

        $this->merge($normalized);
    }
}
