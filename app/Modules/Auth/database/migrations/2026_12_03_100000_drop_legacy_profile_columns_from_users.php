<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus kolom profil lama pada users (K-09); datanya kini ada di architect_profiles.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'address', 'skills', 'portfolio', 'hourly_rate',
                'experience_years', 'certifications', 'bio',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->json('skills')->nullable();
            $table->text('portfolio')->nullable();
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->integer('experience_years')->nullable();
            $table->text('certifications')->nullable();
            $table->text('bio')->nullable();
        });
    }
};
