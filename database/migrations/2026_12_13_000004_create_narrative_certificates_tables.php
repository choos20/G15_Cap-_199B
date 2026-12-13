<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('narrative_certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('initiator_id')->constrained('users')->cascadeOnDelete();
            $table->string('academic_year', 9)->index();
            $table->string('certificate_number', 80)->unique();
            $table->string('status', 30)->default('issued')->index();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('issued_at');
            $table->string('original_name');
            $table->binary('file_data')->nullable();
            $table->string('file_mime', 150)->default('application/pdf');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('file_sha256', 64)->nullable();
            $table->string('file_disk', 20)->nullable();
            $table->timestamps();

            $table->unique(['initiator_id', 'academic_year']);
        });

        Schema::create('narrative_certificate_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('certificate_id')->constrained('narrative_certificates')->cascadeOnDelete();
            $table->foreignId('announcement_id')->constrained('announcements')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['certificate_id', 'announcement_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('narrative_certificate_activities');
        Schema::dropIfExists('narrative_certificates');
    }
};
