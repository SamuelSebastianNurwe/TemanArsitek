<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * K-03: lokasi domisili arsitek mengacu ke tabel locations (milik Catalog).
 * Kolom city dipertahankan sebagai salinan label lokasi (P-09).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('architect_profiles', function (Blueprint $table) {
            $table->foreignId('location_id')->nullable()->after('city')
                ->constrained('locations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('architect_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
        });
    }
};
