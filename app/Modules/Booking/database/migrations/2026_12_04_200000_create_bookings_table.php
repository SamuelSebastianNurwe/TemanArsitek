<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('architect_id')->constrained('architect_profiles')->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('design_id')->nullable()->constrained('designs')->nullOnDelete();
            $table->string('package_name', 120);
            $table->string('package_price_label', 80);
            $table->string('design_title', 150)->nullable();
            $table->enum('status', [
                'pending',
                'offered',
                'rejected',
                'awaiting_down_payment',
                'in_progress',
                'awaiting_confirmation',
                'awaiting_settlement',
                'completed',
                'cancelled',
                'disputed',
            ])->default('pending');
            $table->string('site_location', 150);
            $table->unsignedInteger('land_area')->nullable();
            $table->unsignedInteger('building_area')->nullable();
            $table->unsignedBigInteger('budget')->nullable();
            $table->text('requirements');
            $table->unsignedBigInteger('offer_amount')->nullable();
            $table->text('offer_scope')->nullable();
            $table->unsignedSmallInteger('offer_duration_days')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->text('revision_note')->nullable();
            $table->text('dispute_reason')->nullable();
            $table->text('dispute_resolution')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('disputed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('dispute_resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status_before_dispute', 30)->nullable();
            $table->string('dispute_outcome', 20)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('offer_accepted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completion_requested_at')->nullable();
            $table->timestamp('settlement_paid_at')->nullable();
            $table->timestamp('completion_confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('disputed_at')->nullable();
            $table->timestamp('dispute_resolved_at')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'status']);
            $table->index(['architect_id', 'status']);
            $table->index(['status', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
