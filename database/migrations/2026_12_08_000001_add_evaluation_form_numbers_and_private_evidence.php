<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluation_responses', function (Blueprint $table): void {
            $table->unsignedInteger('form_number')->nullable()->after('respondent_type');
            $table->unique(['evaluation_id', 'respondent_type', 'form_number'], 'evaluation_response_form_number_unique');
        });

        $nextNumbers = [];
        DB::table('evaluation_responses')
            ->orderBy('id')
            ->get(['id', 'evaluation_id', 'respondent_type'])
            ->each(function (object $response) use (&$nextNumbers): void {
                $key = $response->evaluation_id.'|'.$response->respondent_type;
                $nextNumbers[$key] = ($nextNumbers[$key] ?? 0) + 1;
                DB::table('evaluation_responses')
                    ->where('id', $response->id)
                    ->update(['form_number' => $nextNumbers[$key]]);
            });

        Schema::create('evaluation_response_evidence', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('evaluation_response_id')
                ->unique()
                ->constrained('evaluation_responses')
                ->cascadeOnDelete();
            $table->string('original_name', 255);
            $table->string('file_mime', 150);
            $table->unsignedBigInteger('file_size');
            $table->string('file_sha256', 64);
            $table->binary('file_data');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // SQLite and PostgreSQL use their binary type as-is. MySQL's BLOB is
        // too small for a scanned PDF/photo, so promote it to LONGBLOB.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE evaluation_response_evidence MODIFY file_data LONGBLOB NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_response_evidence');

        Schema::table('evaluation_responses', function (Blueprint $table): void {
            $table->dropUnique('evaluation_response_form_number_unique');
            $table->dropColumn('form_number');
        });
    }
};
