<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_certificate_versions', function (Blueprint $table): void {
            $table->string('file_path')->nullable()->after('file_data');
        });

        Schema::table('narrative_certificates', function (Blueprint $table): void {
            $table->string('file_path')->nullable()->after('file_data');
        });
    }

    public function down(): void
    {
        Schema::table('narrative_certificates', function (Blueprint $table): void {
            $table->dropColumn('file_path');
        });

        Schema::table('activity_certificate_versions', function (Blueprint $table): void {
            $table->dropColumn('file_path');
        });
    }
};
