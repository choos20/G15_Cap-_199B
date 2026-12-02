<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('templates', function (Blueprint $table): void {
            $table->timestamp('archived_at')->nullable()->index();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('archived_by_name')->nullable();
            $table->text('archive_reason')->nullable();
            $table->unsignedInteger('current_version')->default(1);
            $table->foreignId('last_replaced_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('last_replaced_by_name')->nullable();
            $table->timestamp('last_replaced_at')->nullable();
        });

        Schema::create('template_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_id')->constrained('templates')->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('original_name');
            $table->string('file_path');
            $table->binary('file_data')->nullable();
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('file_sha256', 64)->nullable();
            $table->string('file_disk', 20)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('uploader_name');
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
            $table->unique(['template_id', 'version_number']);
        });

        Schema::create('template_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_id')->constrained('templates')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('actor_role');
            $table->string('action', 20);
            $table->unsignedInteger('version_number');
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Keep archived documents and version history if application code is rolled back.
    }
};
