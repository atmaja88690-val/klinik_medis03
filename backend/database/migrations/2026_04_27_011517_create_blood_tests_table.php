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
        Schema::create('blood_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('ordered_by')->constrained('users');
            $table->foreignId('booking_id')->nullable()->constrained('bookings');
            $table->enum('panel_type', ['cbc', 'metabolic', 'renal', 'liver', 'vitamin', 'inflammation', 'full']);
            $table->enum('status', ['ordered', 'sample_taken', 'processing', 'completed'])->default('ordered');
            $table->decimal('lock_duration_hours', 3, 1)->default(2.0);
            $table->date('scheduled_date');
            $table->time('scheduled_time');
            $table->time('end_time');
            $table->timestamp('sample_taken_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blood_tests');
    }
};
