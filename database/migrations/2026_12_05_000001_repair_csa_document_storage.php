<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Repair CSA databases created by an earlier version of the workflow.
     *
     * The CSA screen can still be read when the original proposal tables and
     * the submission tables exist, but uploads fail with a 503 if the binary
     * storage columns were not present in that older schema.
     */
    public function up(): void
    {
        if (! Schema::hasTable('csa_documents')) {
            return;
        }

        Schema::table('csa_documents', function (Blueprint $table): void {
            if (! Schema::hasColumn('csa_documents', 'file_data')) {
                $table->binary('file_data')->nullable();
            }
            if (! Schema::hasColumn('csa_documents', 'file_mime')) {
                $table->string('file_mime', 150)->nullable();
            }
            if (! Schema::hasColumn('csa_documents', 'file_size')) {
                $table->unsignedBigInteger('file_size')->nullable();
            }
            if (! Schema::hasColumn('csa_documents', 'file_sha256')) {
                $table->string('file_sha256', 64)->nullable();
            }
            if (! Schema::hasColumn('csa_documents', 'file_disk')) {
                $table->string('file_disk', 20)->nullable();
            }
        });

        // A normal MySQL BLOB is too small for the advertised 5 MB upload
        // limit. Keep the repair compatible with the original CSA migration.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE csa_documents MODIFY file_data LONGBLOB NULL');
        }
    }

    public function down(): void
    {
        // Keep the repaired columns during rollback. Removing stored documents
        // would make an otherwise recoverable deployment destructive.
    }
};
