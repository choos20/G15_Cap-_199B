<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('org_officers', function (Blueprint $table) {
            $table->binary('avatar_data')->nullable();
            $table->string('avatar_mime', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('org_officers', function (Blueprint $table) {
            $table->dropColumn(['avatar_data', 'avatar_mime']);
        });
    }
};
