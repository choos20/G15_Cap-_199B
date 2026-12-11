<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('csa_signed_loi_reviews', function (Blueprint $table): void {
            $table->string('signatory', 200)->nullable()->change();
            $table->text('print_instructions')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('csa_signed_loi_reviews', function (Blueprint $table): void {
            $table->string('signatory', 200)->nullable(false)->change();
            $table->text('print_instructions')->nullable(false)->change();
        });
    }
};
