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
        Schema::create('emr_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emr_id')->constrained('emrs')->cascadeOnDelete();
            $table->enum('file_type', ['lab_result', 'radiology', 'photo', 'document', 'other']);
            $table->string('file_path', 255);
            $table->string('file_name', 255)->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emr_attachments');
    }
};
