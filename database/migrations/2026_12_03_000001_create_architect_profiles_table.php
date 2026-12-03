<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('architect_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->text('bio')->nullable();
            $table->string('specialization', 100)->nullable();
            $table->string('city', 80)->nullable();
            $table->unsignedSmallInteger('experience_years')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('photo_url')->nullable(); // path relatif di disk "public"
            $table->enum('verification_status', ['draft', 'pending', 'verified', 'rejected'])->default('draft')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('architect_profiles');
    }
};
