<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('csa_submissions', function (Blueprint $table): void {
            $table->foreignId('sample_loi_document_id')->nullable()
                ->after('review_comments')
                ->constrained('csa_documents')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('csa_submissions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('sample_loi_document_id');
        });
    }
};
