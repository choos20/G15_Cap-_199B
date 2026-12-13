<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('narrative_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('announcement_id')->unique()->constrained('announcements')->cascadeOnDelete();
            $table->foreignId('initiator_id')->constrained('users')->cascadeOnDelete();
            $table->string('academic_year', 9)->index();
            $table->string('term', 20)->nullable();
            $table->string('status', 40)->default('draft')->index();
            $table->text('narrative')->nullable();
            $table->text('outcomes')->nullable();
            $table->unsignedInteger('beneficiaries_count')->nullable();
            $table->text('challenges')->nullable();
            $table->text('recommendations')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_comments')->nullable();
            $table->timestamps();

            $table->index(['initiator_id', 'academic_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('narrative_reports');
    }
};
