<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('architect_id')->constrained('architect_profiles')->cascadeOnDelete();
            $table->enum('type', ['consultation', 'project']);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_min');
            $table->unsignedBigInteger('price_max')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['architect_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
