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
        Schema::create('blood_test_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blood_test_id')->constrained('blood_tests');
            $table->string('parameter_name', 100);
            $table->decimal('value', 10, 3)->nullable();
            $table->string('unit', 30)->nullable();
            $table->decimal('reference_min', 10, 3)->nullable();
            $table->decimal('reference_max', 10, 3)->nullable();
            $table->enum('flag', ['normal', 'low', 'high', 'critical_low', 'critical_high'])->default('normal');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blood_test_results');
    }
};
