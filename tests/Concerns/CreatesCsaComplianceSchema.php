<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

trait CreatesCsaComplianceSchema
{
    protected function createCsaComplianceSchema(): void
    {
        if (! Schema::hasTable('templates')) {
            Schema::create('templates', function (Blueprint $table): void {
                $table->id();
                $table->string('original_name');
                $table->string('file_path');
                $table->binary('file_data')->nullable();
                $table->string('file_mime')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('file_sha256', 64)->nullable();
                $table->string('file_disk', 20)->nullable();
                $table->string('source')->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->unsignedInteger('current_version')->default(1);
                $table->softDeletes('archived_at');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('template_versions')) {
            Schema::create('template_versions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('template_id');
                $table->unsignedInteger('version_number');
                $table->string('original_name');
                $table->string('file_path');
                $table->binary('file_data')->nullable();
                $table->string('file_mime')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('file_sha256', 64)->nullable();
                $table->string('file_disk', 20)->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->string('uploader_name')->nullable();
                $table->timestamp('uploaded_at')->nullable();
                $table->timestamps();
            });
        }
        (require database_path('migrations/2026_12_04_000002_add_csa_compliance_workflow.php'))->up();
    }
}
