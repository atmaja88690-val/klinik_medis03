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
        Schema::create('booking_locks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches');
            $table->enum('service_type', ['booking', 'iv_therapy']);
            $table->unsignedBigInteger('resource_id');       // doctor_id atau chair_id
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->foreignId('patient_id')->nullable()->constrained('patients');
            $table->timestamp('expires_at');                 // TTL 5 menit
            $table->timestamp('created_at')->nullable();

            $table->index(
                ['service_type', 'resource_id', 'date', 'start_time', 'end_time'],
                'idx_lock_resource'
            );
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_locks');
    }
};
