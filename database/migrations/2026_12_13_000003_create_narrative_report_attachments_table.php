<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('narrative_report_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('narrative_report_id')->constrained('narrative_reports')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('size')->default(0);
            $table->binary('file_data')->nullable();
            $table->string('file_mime', 150)->nullable();
            $table->string('file_sha256', 64)->nullable();
            $table->string('file_disk', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('narrative_report_attachments');
    }
};
