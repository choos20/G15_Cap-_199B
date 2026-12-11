<?php

use App\Services\DocumentPreviewService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('volunteer_application_attachments', function (Blueprint $table): void {
            if (! Schema::hasColumn('volunteer_application_attachments', 'file_data')) {
                $table->binary('file_data')->nullable();
            }
            if (! Schema::hasColumn('volunteer_application_attachments', 'file_mime')) {
                $table->string('file_mime', 150)->nullable();
            }
            if (! Schema::hasColumn('volunteer_application_attachments', 'file_sha256')) {
                $table->string('file_sha256', 64)->nullable();
            }
            if (! Schema::hasColumn('volunteer_application_attachments', 'file_disk')) {
                $table->string('file_disk', 20)->nullable();
            }
        });

        // Preserve existing private files in the database when they are still available.
        DB::table('volunteer_application_attachments')
            ->whereNull('file_data')
            ->orderBy('id')
            ->get()
            ->each(function (object $attachment): void {
                if (! $attachment->file_path || ! Storage::disk('local')->exists($attachment->file_path)) {
                    return;
                }

                $bytes = Storage::disk('local')->get($attachment->file_path);

                DB::table('volunteer_application_attachments')
                    ->where('id', $attachment->id)
                    ->update([
                        'file_data' => DocumentPreviewService::databaseValue(
                            $bytes,
                            DB::connection()->getDriverName()
                        ),
                        'file_mime' => $attachment->mime_type,
                        'file_sha256' => hash('sha256', $bytes),
                        'file_disk' => 'local',
                        'updated_at' => now(),
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('volunteer_application_attachments', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('volunteer_application_attachments', 'file_data') ? 'file_data' : null,
                Schema::hasColumn('volunteer_application_attachments', 'file_mime') ? 'file_mime' : null,
                Schema::hasColumn('volunteer_application_attachments', 'file_sha256') ? 'file_sha256' : null,
                Schema::hasColumn('volunteer_application_attachments', 'file_disk') ? 'file_disk' : null,
            ]));

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
