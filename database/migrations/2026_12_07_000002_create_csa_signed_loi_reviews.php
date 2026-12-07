<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('csa_signed_loi_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignId('submission_id')->constrained('csa_submissions')->restrictOnDelete();
            $table->foreignId('reviewed_document_id')->constrained('csa_documents')->restrictOnDelete();
            $table->foreignId('signed_document_id')->nullable()->constrained('csa_documents')->restrictOnDelete();
            $table->string('signatory', 200);
            $table->text('print_instructions');
            $table->text('correction_reason')->nullable();
            $table->unsignedBigInteger('authorized_by');
            $table->timestamp('authorized_at');
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('printed_copies_received_at')->nullable();
            $table->timestamps();
            $table->unique('submission_id');
        });
    }

    public function down(): void { Schema::dropIfExists('csa_signed_loi_reviews'); }
};
