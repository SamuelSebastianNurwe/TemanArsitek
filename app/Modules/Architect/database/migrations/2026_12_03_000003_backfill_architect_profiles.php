<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Setiap akun arsitek wajib punya baris architect_profiles (kontrak tim).
 * Migration ini membuat profil "draft" untuk akun arsitek lama yang belum punya.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('users')
            ->where('role', 'architect')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('architect_profiles')
                    ->whereColumn('architect_profiles.user_id', 'users.id');
            })
            ->orderBy('id')
            ->pluck('id')
            ->chunk(500)
            ->each(fn ($ids) => DB::table('architect_profiles')->insert(
                $ids->map(fn ($id) => [
                    'user_id' => $id,
                    'verification_status' => 'draft',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all()
            ));
    }

    public function down(): void
    {
        // Sengaja kosong: baris hasil backfill tidak bisa dibedakan dari profil yang dibuat
        // lewat registrasi, jadi tidak ada yang dihapus. Tabelnya dihapus oleh migration pembuatnya.
    }
};
