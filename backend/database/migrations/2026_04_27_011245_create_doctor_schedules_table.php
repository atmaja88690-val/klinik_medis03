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
        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors');
            $table->foreignId('branch_id')->constrained('branches');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->unsignedTinyInteger('slot_duration_minutes')->default(30);
            $table->unsignedTinyInteger('buffer_minutes')->default(10);
            $table->boolean('is_off')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['doctor_id', 'branch_id', 'date'], 'uq_doctor_branch_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('doctor_schedules');
    }
};
