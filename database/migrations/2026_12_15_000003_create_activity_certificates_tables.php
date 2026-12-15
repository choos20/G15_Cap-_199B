<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('certificate_number', 80)->unique();
            $table->string('status', 30)->default('issued')->index();
            $table->unsignedSmallInteger('current_version')->default(1);
            $table->string('participant_name');
            $table->string('activity_title');
            $table->string('organizer_name');
            $table->date('event_date')->nullable();
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->unique(['announcement_id', 'participant_id']);
            $table->index(['participant_id', 'status']);
        });

        Schema::create('activity_certificate_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('certificate_id')->constrained('activity_certificates')->cascadeOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('participant_name');
            $table->string('original_name');
            $table->binary('file_data')->nullable();
            $table->string('file_mime', 150)->default('application/pdf');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('file_sha256', 64)->nullable();
            $table->string('file_disk', 20)->nullable();
            $table->string('change_reason')->nullable();
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->unique(['certificate_id', 'version']);
        });

        Schema::create('activity_certificate_correction_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('certificate_id')->constrained('activity_certificates')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('users')->cascadeOnDelete();
            $table->string('requested_name');
            $table->string('reason', 40);
            $table->text('note')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['participant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_certificate_correction_requests');
        Schema::dropIfExists('activity_certificate_versions');
        Schema::dropIfExists('activity_certificates');
    }
};
