<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('design_id')->nullable()->constrained('designs')->cascadeOnDelete();
            $table->foreignId('architect_id')->nullable()->constrained('architect_profiles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'design_id']);
            $table->unique(['user_id', 'architect_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
