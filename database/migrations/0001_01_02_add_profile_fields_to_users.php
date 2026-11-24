<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('pelanggan')->after('email');
            $table->string('phone')->nullable()->after('role');
            $table->text('address')->nullable()->after('phone');
            // arsitek specific
            $table->json('skills')->nullable()->after('address');
            $table->text('portfolio')->nullable()->after('skills');
            $table->decimal('hourly_rate', 10, 2)->nullable()->after('portfolio');
            $table->integer('experience_years')->nullable()->after('hourly_rate');
            $table->text('certifications')->nullable()->after('experience_years');
            $table->text('bio')->nullable()->after('certifications');
            // simple api token for authentication with Postman
            $table->string('api_token', 80)->nullable()->unique()->after('bio');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role', 'phone', 'address', 'skills', 'portfolio', 'hourly_rate',
                'experience_years', 'certifications', 'bio', 'api_token'
            ]);
        });
    }
};
