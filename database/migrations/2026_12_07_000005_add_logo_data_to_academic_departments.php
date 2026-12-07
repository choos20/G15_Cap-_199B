<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_departments', function (Blueprint $table) {
            // Base64 text is used instead of a local file so logos survive
            // DigitalOcean deployments and work with MySQL, PostgreSQL, SQLite.
            $table->longText('logo_data')->nullable();
            $table->string('logo_mime', 100)->nullable();
            $table->boolean('logo_removed')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('academic_departments', function (Blueprint $table) {
            $table->dropColumn(['logo_data', 'logo_mime', 'logo_removed']);
        });
    }
};
