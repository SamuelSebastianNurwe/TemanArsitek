<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->restrictOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained('consultations')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('architect_id')->constrained('architect_profiles')->restrictOnDelete();
            $table->enum('stage', ['down_payment', 'settlement']);
            $table->unsignedBigInteger('amount');
            $table->enum('status', ['submitted', 'verified', 'rejected'])->default('submitted');
            $table->string('sender_bank', 60);
            $table->string('sender_account_name', 100);
            $table->date('transferred_on');
            $table->string('proof_path', 255);
            $table->string('proof_original_name', 255);
            $table->string('proof_mime', 100);
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['booking_id', 'stage', 'status']);
            $table->index(['consultation_id', 'stage', 'status']);
            $table->index(['client_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
