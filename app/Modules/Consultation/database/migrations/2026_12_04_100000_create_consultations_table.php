<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['quick', 'paid']);
            $table->enum('status', [
                'requested',
                'awaiting_payment',
                'active',
                'completed',
                'rejected',
                'cancelled',
                'answered',
            ]);
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('architect_id')->nullable()->constrained('architect_profiles')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('package_name', 120)->nullable();
            $table->unsignedBigInteger('price')->nullable();
            $table->string('topic', 150);
            $table->string('quick_topic', 30)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->unsignedBigInteger('client_last_read_message_id')->default(0);
            $table->unsignedBigInteger('architect_last_read_message_id')->default(0);
            $table->timestamps();

            $table->index(['client_id', 'type', 'created_at']);
            $table->index(['architect_id', 'status']);
            $table->index(['status', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultations');
    }
};
