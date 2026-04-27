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
        Schema::create('iv_therapy_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 20)->unique();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('chair_id')->constrained('iv_therapy_chairs');
            $table->foreignId('service_id')->constrained('services');
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('lock_duration_hours', 3, 1)->default(1.5);
            $table->enum('status', ['pending', 'confirmed', 'in_progress',   'completed', 'cancelled', 'no_show'])->default('pending');
            $table->foreignId('blood_test_id')->nullable()->constrained('blood_tests');
            $table->boolean('is_cleared')->default(false);
            $table->foreignId('cleared_by')->nullable()->constrained('users');
            $table->timestamp('cleared_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'booking_date', 'start_time', 'end_time'], 'iv_booking_schedule_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('iv_therapy_bookings');
    }
};
