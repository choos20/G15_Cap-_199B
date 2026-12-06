<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::table('calendar_theme_preferences', function (Blueprint $table): void { $table->decimal('crop_x', 5, 2)->default(50); $table->decimal('crop_y', 5, 2)->default(50); $table->decimal('crop_zoom', 4, 2)->default(1); }); }
    public function down(): void { Schema::table('calendar_theme_preferences', fn (Blueprint $table) => $table->dropColumn(['crop_x', 'crop_y', 'crop_zoom'])); }
};
