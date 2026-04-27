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
        Schema::create('emr_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emr_id')->constrained('emrs')->cascadeOnDelete();
            $table->string('icd10_code', 10)->nullable();
            $table->string('description', 255);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emr_diagnoses');
    }
};
