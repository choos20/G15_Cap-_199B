<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->string('csa_state', 40)->nullable()->index();
            $table->unsignedInteger('csa_review_cycle')->default(0);
        });

        // A null project_id identifies a standard checklist item. Each endorsed
        // activity receives its own copy, so later template changes cannot
        // silently change a checklist already being reviewed.
        Schema::create('csa_requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $table->unsignedInteger('review_cycle')->default(0);
            $table->unsignedBigInteger('source_requirement_id')->nullable();
            $table->string('title', 160);
            $table->text('instructions')->nullable();
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->foreignId('template_id')->nullable()->constrained('templates')->nullOnDelete();
            $table->foreignId('template_version_id')->nullable()->constrained('template_versions')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['project_id', 'review_cycle', 'is_active']);
        });

        Schema::create('csa_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->unsignedInteger('review_cycle')->default(0);
            $table->unsignedInteger('version');
            $table->string('status', 40)->default('draft');
            $table->uuid('edit_token');
            $table->json('endorsement_snapshot')->nullable();
            $table->json('checklist_snapshot')->nullable();
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_comments')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'version']);
            $table->index(['project_id', 'review_cycle', 'status']);
        });

        Schema::create('csa_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained('csa_submissions')->restrictOnDelete();
            // Null for the immutable copies of CELP-endorsed proposal files.
            $table->foreignId('requirement_id')->nullable()->constrained('csa_requirements')->restrictOnDelete();
            $table->string('original_name');
            $table->string('file_path');
            $table->binary('file_data')->nullable();
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('file_sha256', 64)->nullable();
            $table->string('file_disk', 20)->nullable();
            $table->string('review_status', 30)->default('pending');
            $table->text('review_comments')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('replaced_at')->nullable();
            $table->timestamps();
            $table->index(['submission_id', 'requirement_id']);
        });
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE csa_documents MODIFY file_data LONGBLOB NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('csa_documents');
        Schema::dropIfExists('csa_submissions');
        Schema::dropIfExists('csa_requirements');
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropIndex(['csa_state']);
            $table->dropColumn(['csa_state', 'csa_review_cycle']);
        });
    }
};
